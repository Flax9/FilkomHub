<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dokumen portofolio mahasiswa. Hanya yang Terverifikasi dipakai dasbor dan rekomendasi (ADV-F-08).
 * Status: Menunggu -> Terverifikasi | Ditolak. Dokumen yang sudah diputuskan tidak diubah lagi;
 * mahasiswa mengunggah dokumen baru bila ditolak.
 */
class PortfolioDocument extends Model
{
    public const STATUS_MENUNGGU = 'Menunggu';

    public const STATUS_TERVERIFIKASI = 'Terverifikasi';

    public const STATUS_DITOLAK = 'Ditolak';

    public const STATUSES = [self::STATUS_MENUNGGU, self::STATUS_TERVERIFIKASI, self::STATUS_DITOLAK];

    public const CATEGORIES = ['sertifikat', 'prestasi', 'workshop_seminar', 'organisasi'];

    public const CATEGORY_LABELS = [
        'sertifikat' => 'Sertifikat kompetensi',
        'prestasi' => 'Prestasi / lomba',
        'workshop_seminar' => 'Workshop / seminar',
        'organisasi' => 'Organisasi / kepanitiaan',
    ];

    /** Tingkat kegiatan; dipakai sebagai skor prestasi (lokal 1, nasional 2, internasional 3). */
    public const LEVELS = ['lokal' => 'Lokal', 'nasional' => 'Nasional', 'internasional' => 'Internasional'];

    /** Berkas yang diterima (ADV-F-08): PDF, JPG, PNG, maksimal 5 MB. */
    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    /** MIME hasil deteksi isi berkas (bukan dari nama berkas) => ekstensi simpan. */
    public const ALLOWED_MIME_TYPES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    public const MAX_FILE_KB = 5120;

    /** Satu pesan untuk format dan ukuran (ADV-AC-06.2, sesuai prototipe). */
    public const FILE_RULE_MESSAGE = 'Berkas harus PDF, JPG, atau PNG dan maksimal 5 MB.';

    /** Akhiran berkas yang disimpan terenkripsi (PLT-NF-05). */
    public const ENCRYPTED_SUFFIX = '.enc';

    public const STATUS_LABELS = [
        self::STATUS_MENUNGGU => 'Menunggu verifikasi',
        self::STATUS_TERVERIFIKASI => 'Terverifikasi',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    /** Disk privat: berkas tidak dapat diakses langsung lewat URL publik. */
    public const DISK = 'local';

    protected $table = 'advisor.portfolio_documents';

    protected $fillable = [
        'profile_id', 'category', 'title', 'cluster', 'level', 'skm_points', 'proposed_points',
        'file_path', 'original_name', 'mime_type', 'file_size',
        'status', 'rejection_reason', 'verified_by', 'verified_at',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(AcademicProfile::class, 'profile_id');
    }

    public function scopeVerified(Builder $query): void
    {
        $query->where('status', self::STATUS_TERVERIFIKASI);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function categoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? $this->category;
    }

    public function levelLabel(): ?string
    {
        return $this->level === null ? null : (self::LEVELS[$this->level] ?? $this->level);
    }

    /** Label badge sesuai prototipe (Menunggu ditampilkan "Menunggu verifikasi"). */
    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_TERVERIFIKASI => 'ok',
            self::STATUS_DITOLAK => 'bad',
            default => 'warn',
        };
    }

    /** Poin yang diusulkan mahasiswa; dokumen lama (seeder) belum memisahkan usulan. */
    public function requestedPoints(): int
    {
        return $this->proposed_points ?? $this->skm_points;
    }
}
