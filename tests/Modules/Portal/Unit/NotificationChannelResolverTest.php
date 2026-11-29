<?php

namespace Tests\Modules\Portal\Unit;

use App\Modules\Portal\Domain\NotificationChannelResolver;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class NotificationChannelResolverTest extends TestCase
{
    public function test_notifikasi_penting_dan_wajib_selalu_kirim_in_app_dan_email(): void
    {
        $resolver = new NotificationChannelResolver;

        $this->assertSame(['in_app', 'email'], $resolver->resolveChannels('Penting', 'Booking ruang', false));
        $this->assertSame(['in_app', 'email'], $resolver->resolveChannels('Info', 'Pengumuman Wajib', false));
    }

    public function test_notifikasi_info_mematuhi_preferensi_email_pengguna(): void
    {
        $resolver = new NotificationChannelResolver;

        $this->assertSame(['in_app'], $resolver->resolveChannels('Info', 'Kegiatan LO/LSO', false));
        $this->assertSame(['in_app', 'email'], $resolver->resolveChannels('Info', 'Kegiatan LO/LSO', true));
        $this->assertSame(['in_app'], $resolver->resolveChannels('Info', 'Kegiatan LO/LSO', null)); // default false
        $this->assertSame(['in_app', 'email'], $resolver->resolveChannels('Info', 'Booking ruang', null)); // default true
    }

    public function test_kategori_terkunci_tidak_bisa_diubah(): void
    {
        $resolver = new NotificationChannelResolver;

        $this->expectException(InvalidArgumentException::class);
        $resolver->assertConfigurableCategory('Pengumuman Wajib');
    }
}
