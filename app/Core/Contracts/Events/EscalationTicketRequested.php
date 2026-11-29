<?php

namespace App\Core\Contracts\Events;

use DateTimeInterface;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Eskalasi kasus Advisor menjadi tiket helpdesk Portal (ADV-F-07 -> POR-F-18).
 *
 * Pengirim: Advisor, hanya setelah mahasiswa menekan konfirmasi.
 * Pendengar: Portal, yang membuat tiket di portal.tickets atas nama mahasiswa.
 *
 * Field opsional sesuai SRS bagian 2.4 (antarmuka tiket eskalasi administratif):
 * - category: kategori tujuan tiket (nama kategori Portal), dipakai untuk routing.
 * - case_id: ID kasus di advisor.escalations, agar tiket dapat ditelusuri balik.
 * - consented_at: waktu mahasiswa menekan konfirmasi, sebagai bukti persetujuan.
 */
final class EscalationTicketRequested
{
    use Dispatchable;

    public function __construct(
        public readonly int $student_id, // mahasiswa pemilik tiket (core.users.id)
        public readonly string $topic,
        public readonly string $description,
        public readonly ?string $category = null,
        public readonly ?int $case_id = null,
        public readonly ?DateTimeInterface $consented_at = null,
    ) {}
}
