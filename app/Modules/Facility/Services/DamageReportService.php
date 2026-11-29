<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Models\DamageReport;
use App\Modules\Facility\Models\DamageReportHistory;
use App\Modules\Facility\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Laporan kerusakan fasilitas dan penanganannya oleh petugas pemeliharaan (FAC-F-13; FAC-AC-08.1 s.d. 08.4).
 *
 * - Pengguna melapor dengan deskripsi dan foto opsional (maks 5 MB, divalidasi di komponen).
 * - Petugas pemeliharaan menangani laporan semua unit: Baru -> Diproses -> Selesai, lalu menutupnya.
 * - Setiap perubahan status dicatat (riwayat + audit) dan diberitahukan ke pelapor lewat Portal (Info, SRS 2.4).
 */
class DamageReportService
{
    public const PHOTO_DISK = 'public';

    public function __construct(private readonly AuditLogger $audit) {}

    /** @throws BookingRejected */
    public function report(User $reporter, Room $room, string $description, ?UploadedFile $photo = null): DamageReport
    {
        $description = trim($description);
        if (mb_strlen($description) < 10) {
            throw new BookingRejected(['description' => 'Jelaskan kerusakannya minimal 10 karakter, mis. "Proyektor tidak menyala, kabel HDMI putus".']);
        }

        $path = $photo?->storeAs('damage-reports', Str::uuid().'.'.$photo->extension(), self::PHOTO_DISK);

        [$report, $history] = DB::transaction(function () use ($reporter, $room, $description, $path) {
            $report = DamageReport::query()->create([
                'room_id' => $room->id, 'reporter_user_id' => $reporter->id, 'description' => $description,
                'photo_path' => $path ?: null, 'status' => DamageReport::STATUS_BARU,
            ]);
            $history = $this->recordStatus($report, DamageReport::STATUS_BARU, $reporter->id);
            $this->audit->log($reporter->id, 'damage.create', 'damage_report', $report->id, null, $this->snapshot($report));

            return [$report->setRelation('room', $room), $history];
        });

        $this->notify($report, $history, 'Laporan kerusakan diterima',
            "{$report->code()} {$room->code} {$room->name}: status Baru. Petugas pemeliharaan akan menindaklanjuti.");

        return $report;
    }

    /**
     * Ubah status oleh petugas pemeliharaan (maju saja: Baru -> Diproses -> Selesai).
     *
     * @throws BookingRejected|AuthorizationException
     */
    public function updateStatus(User $officer, DamageReport $report, string $status, ?string $note = null): DamageReport
    {
        $this->assertOfficer($officer);

        [$report, $history] = DB::transaction(function () use ($officer, $report, $status, $note) {
            $report = DamageReport::query()->with('room')->lockForUpdate()->findOrFail($report->id);
            if ($report->isClosed() || ! in_array($status, DamageReport::NEXT[$report->status] ?? [], true)) {
                throw new BookingRejected(['status' => "Laporan {$report->code()} berstatus {$report->status} dan tidak bisa diubah menjadi {$status}. Muat ulang daftar."]);
            }

            $old = $this->snapshot($report);
            $report->update(['status' => $status]);
            $history = $this->recordStatus($report, $status, $officer->id, $note ? trim($note) : null);
            $this->audit->log($officer->id, 'damage.status', 'damage_report', $report->id, $old, $this->snapshot($report));

            return [$report, $history];
        });

        $this->notify($report, $history, "Laporan kerusakan {$report->code()}: {$status}",
            "{$report->room->code} {$report->room->name}: ".match ($status) {
                DamageReport::STATUS_DIPROSES => 'sedang ditangani petugas pemeliharaan.',
                default => 'perbaikan selesai. Terima kasih sudah melapor.',
            });

        return $report;
    }

    /**
     * Tutup laporan yang sudah Selesai: keluar dari daftar aktif, riwayat tetap ada (FAC-AC-08.4).
     *
     * @throws BookingRejected|AuthorizationException
     */
    public function close(User $officer, DamageReport $report): DamageReport
    {
        $this->assertOfficer($officer);

        return DB::transaction(function () use ($officer, $report) {
            $report = DamageReport::query()->lockForUpdate()->findOrFail($report->id);
            if ($report->status !== DamageReport::STATUS_SELESAI || $report->isClosed()) {
                throw new BookingRejected(['status' => "Hanya laporan berstatus Selesai yang bisa ditutup ({$report->code()} berstatus {$report->status})."]);
            }

            $old = $this->snapshot($report);
            $report->update(['closed_at' => CarbonImmutable::now()]);
            $this->audit->log($officer->id, 'damage.close', 'damage_report', $report->id, $old, $this->snapshot($report));

            return $report;
        });
    }

    /**
     * Daftar untuk petugas: aktif (belum ditutup) atau riwayat (sudah ditutup), terbaru dulu (FAC-AC-08.2).
     *
     * @return Collection<int, DamageReport>
     */
    public function forOfficer(bool $closed = false, int $limit = 100): Collection
    {
        return DamageReport::query()
            ->with('room')
            ->when($closed, fn ($q) => $q->whereNotNull('closed_at'), fn ($q) => $q->whereNull('closed_at'))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, DamageReport> laporan milik pelapor, terbaru dulu */
    public function forReporter(User $reporter): Collection
    {
        return DamageReport::query()->with('room')->where('reporter_user_id', $reporter->id)
            ->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    // ---------- internal ----------

    /** @throws AuthorizationException */
    private function assertOfficer(User $officer): void
    {
        if (! $officer->hasRole(Role::PETUGAS_PEMELIHARAAN)) {
            throw new AuthorizationException('Hanya petugas pemeliharaan yang bisa menangani laporan kerusakan.');
        }
    }

    private function recordStatus(DamageReport $report, string $status, int $actorId, ?string $note = null): DamageReportHistory
    {
        return DamageReportHistory::query()->create([
            'damage_report_id' => $report->id, 'status' => $status, 'actor_user_id' => $actorId, 'note' => $note,
        ]);
    }

    private function notify(DamageReport $report, DamageReportHistory $history, string $title, string $message): void
    {
        NotificationRequested::dispatch(
            $report->reporter_user_id,
            'facility',
            $title,
            $message,
            route('facility.damage.index', ['laporan' => $report->id]),
            NotificationRequested::LEVEL_INFO,
            "facility:damage-{$history->status}:{$report->id}:{$history->id}",
        );
    }

    /** @return array<string, mixed> */
    private function snapshot(DamageReport $report): array
    {
        return [
            'room_id' => $report->room_id, 'status' => $report->status,
            'photo' => $report->photo_path !== null, 'closed_at' => $report->closed_at?->toDateTimeString(),
        ];
    }
}
