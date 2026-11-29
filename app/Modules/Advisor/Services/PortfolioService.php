<?php

namespace App\Modules\Advisor\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\PortfolioDocument;
use DomainException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Portofolio mahasiswa dan verifikasinya oleh Staf ULT (ADV-F-08).
 *
 * - Mahasiswa mengunggah dokumen; status awal Menunggu dan belum dihitung SKM.
 * - Staf ULT menyetujui (boleh mengoreksi poin) atau menolak dengan alasan wajib.
 * - Mahasiswa diberi notifikasi; penolakan berlevel penting.
 * - Berkas disimpan terenkripsi di disk privat (PLT-NF-05).
 * - Setiap unggah, keputusan, dan akses berkas oleh selain pemilik dicatat di audit (ADV-F-09).
 */
class PortfolioService
{
    /**
     * @param  array{category: string, title: string, cluster: ?string, level: ?string, points: int}  $data
     */
    public function submit(AcademicProfile $profile, array $data, UploadedFile $file): PortfolioDocument
    {
        // Pertahanan berlapis selain aturan validasi form: tipe dibaca dari isi berkas (magic bytes).
        $contents = $this->contentsOf($file);
        if (strlen($contents) > PortfolioDocument::MAX_FILE_KB * 1024) {
            throw new DomainException(PortfolioDocument::FILE_RULE_MESSAGE);
        }

        $mime = self::detectMime($contents);
        $extension = PortfolioDocument::ALLOWED_MIME_TYPES[$mime] ?? null;
        if ($extension === null) {
            throw new DomainException(PortfolioDocument::FILE_RULE_MESSAGE);
        }

        // Terenkripsi saat disimpan (PLT-NF-05): AES-256 + MAC dengan APP_KEY.
        $disk = Storage::disk(PortfolioDocument::DISK);
        $path = "advisor/portofolio/{$profile->id}/".Str::uuid()->toString().".{$extension}".PortfolioDocument::ENCRYPTED_SUFFIX;
        if (! $disk->put($path, Crypt::encryptString($contents))) {
            throw new DomainException('Berkas gagal disimpan. Coba unggah lagi.');
        }

        try {
            $document = PortfolioDocument::query()->create([
                'profile_id' => $profile->id,
                'category' => $data['category'],
                'title' => $data['title'],
                'cluster' => $data['cluster'] ?: null,
                'level' => $data['level'] ?: null,
                'skm_points' => $data['points'],
                'proposed_points' => $data['points'],
                'file_path' => $path,
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'mime_type' => $mime,
                'file_size' => strlen($contents),
                'status' => PortfolioDocument::STATUS_MENUNGGU,
            ]);
        } catch (\Throwable $e) {
            $disk->delete($path);

            throw $e;
        }

        AuditLog::record($profile->student_id, 'portofolio.diunggah', 'portfolio_document', $document->id, null, [
            'judul' => $document->title, 'kategori' => $document->category, 'poin_usulan' => $document->proposed_points,
        ]);

        return $document;
    }

    /** MIME sebenarnya dari isi berkas, tidak memakai nama/ekstensi atau MIME kiriman klien. */
    public static function detectMime(string $contents): string
    {
        return (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'application/octet-stream';
    }

    /**
     * Isi berkas yang sudah didekripsi, atau null bila berkas tidak ada / tidak bisa dibaca.
     * Berkas tanpa akhiran .enc (sebelum enkripsi diterapkan) dikirim apa adanya.
     */
    public function readFile(PortfolioDocument $document): ?string
    {
        $disk = Storage::disk(PortfolioDocument::DISK);
        if ($document->file_path === null || ! $disk->exists($document->file_path)) {
            return null;
        }

        $raw = $disk->get($document->file_path);
        if (! str_ends_with($document->file_path, PortfolioDocument::ENCRYPTED_SUFFIX)) {
            return $raw;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (DecryptException $e) {
            // Biasanya karena APP_KEY berubah sejak berkas disimpan (lihat HANDOFF.md).
            report($e);

            return null;
        }
    }

    /** Setujui dokumen; $points mengoreksi poin usulan bila diisi. */
    public function approve(int $documentId, int $verifierId, ?int $points = null): PortfolioDocument
    {
        $document = $this->decide($documentId, function (PortfolioDocument $doc) use ($verifierId, $points) {
            $doc->update([
                'status' => PortfolioDocument::STATUS_TERVERIFIKASI,
                'skm_points' => $points ?? $doc->requestedPoints(),
                'rejection_reason' => null,
                'verified_by' => $verifierId,
                'verified_at' => now(),
            ]);
        }, $verifierId, 'portofolio.diverifikasi');

        $corrected = $document->skm_points !== $document->requestedPoints()
            ? " Poin disesuaikan dari {$document->requestedPoints()} menjadi {$document->skm_points}."
            : '';

        NotificationRequested::dispatch(
            $document->profile->student_id,
            'advisor',
            'Dokumen portofolio terverifikasi',
            "\"{$document->title}\" terverifikasi dan dihitung {$document->skm_points} poin SKM.{$corrected}",
            route('advisor.portfolio'),
            NotificationRequested::LEVEL_INFO,
            "advisor:portofolio-diputuskan:{$document->id}",
        );

        return $document;
    }

    /** Tolak dokumen dengan alasan wajib; notifikasi berlevel penting. */
    public function reject(int $documentId, int $verifierId, ?string $reason): PortfolioDocument
    {
        $reason = trim((string) $reason);
        if ($reason === '') {
            throw new DomainException('Alasan penolakan wajib diisi.');
        }

        $document = $this->decide($documentId, function (PortfolioDocument $doc) use ($verifierId, $reason) {
            $doc->update([
                'status' => PortfolioDocument::STATUS_DITOLAK,
                'rejection_reason' => $reason,
                'verified_by' => $verifierId,
                'verified_at' => now(),
            ]);
        }, $verifierId, 'portofolio.ditolak');

        NotificationRequested::dispatch(
            $document->profile->student_id,
            'advisor',
            'Dokumen portofolio ditolak',
            "\"{$document->title}\" ditolak Staf ULT. Alasan: {$reason}",
            route('advisor.portfolio'),
            NotificationRequested::LEVEL_PENTING,
            "advisor:portofolio-diputuskan:{$document->id}",
        );

        return $document;
    }

    /** Catat akses berkas oleh Dosen PA atau Staf ULT (bukan pemilik) sebelum berkas dikirim. */
    public function recordFileAccess(PortfolioDocument $document, int $actorId): void
    {
        AuditLog::record($actorId, 'portofolio.berkas_dibuka', 'portfolio_document', $document->id);
    }

    private function contentsOf(UploadedFile $file): string
    {
        $path = $file->getRealPath();
        $contents = $path !== false ? @file_get_contents($path) : false;
        if ($contents === false) {
            $contents = $file->get();
        }
        if (! is_string($contents) || $contents === '') {
            throw new DomainException(PortfolioDocument::FILE_RULE_MESSAGE);
        }

        return $contents;
    }

    /**
     * Kunci baris agar dua Staf ULT tidak memutus dokumen yang sama bersamaan.
     *
     * @param  callable(PortfolioDocument): void  $apply
     */
    private function decide(int $documentId, callable $apply, int $verifierId, string $action): PortfolioDocument
    {
        return DB::transaction(function () use ($documentId, $apply, $verifierId, $action) {
            $document = PortfolioDocument::query()->lockForUpdate()->findOrFail($documentId);

            if (! $document->isPending()) {
                throw new DomainException("Dokumen ini sudah diputuskan ({$document->status}).");
            }

            $old = ['status' => $document->status, 'poin' => $document->skm_points];
            $apply($document);

            AuditLog::record($verifierId, $action, 'portfolio_document', $document->id, $old, array_filter([
                'status' => $document->status,
                'poin' => $document->skm_points,
                'alasan' => $document->rejection_reason,
            ], fn ($v) => $v !== null));

            return $document->load('profile');
        });
    }
}
