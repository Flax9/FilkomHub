<?php

use App\Modules\Notifikasi\Infrastructure\Jobs\SendEmailDelivery;
use App\Modules\Portal\Contracts\NotificationIntakeContract;
use App\Modules\Portal\Contracts\NotificationLevel;
use App\Modules\Portal\Contracts\NotificationMessage;
use App\Modules\Portal\Contracts\NotificationSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    seedAuth();
    Queue::fake();
});

function bookingApproved(int $userId, string $key = 'facility:booking.disetujui:BK-2611-0152:2', NotificationLevel $level = NotificationLevel::Penting): NotificationMessage
{
    return new NotificationMessage(
        recipientUserId: $userId,
        source: NotificationSource::Facility,
        title: 'Booking disetujui',
        body: 'Ruang Seminar A2.5, Rabu 25 Nov 2026 13.00-15.30.',
        level: $level,
        link: '/ruang',
        idempotencyKey: $key,
    );
}

it('menyimpan event dengan kunci idempotensi yang sama hanya sekali (PLT-NF-10)', function () {
    $arif = demoUser(ARIF);
    $intake = app(NotificationIntakeContract::class);

    expect($intake->submit(bookingApproved($arif->id)))->toBeTrue()
        ->and($intake->submit(bookingApproved($arif->id)))->toBeFalse();

    expect(DB::connection('portal')->table('notifications')->where('recipient_user_id', $arif->id)->count())->toBe(1)
        ->and(DB::connection('notifikasi')->table('deliveries')->where('recipient_user_id', $arif->id)->count())->toBe(1);
    Queue::assertPushed(SendEmailDelivery::class, 1);
});

it('tingkat Penting selalu dikirim ke email walau email dimatikan', function () {
    $arif = demoUser(ARIF);
    DB::connection('portal')->table('notification_preferences')->insert(
        ['user_id' => $arif->id, 'kategori' => 'Facility', 'kanal' => 'email', 'aktif' => false],
    );

    app(NotificationIntakeContract::class)->submit(bookingApproved($arif->id, 'k-penting'));
    app(NotificationIntakeContract::class)->submit(bookingApproved($arif->id, 'k-info', NotificationLevel::Info));

    Queue::assertPushed(SendEmailDelivery::class, 1);
    Queue::assertPushed(SendEmailDelivery::class, fn (SendEmailDelivery $job) => $job->request->recipientEmail === $arif->email);
});

it('menampilkan notifikasi di pusat notifikasi dan menandainya dibaca saat dibuka', function () {
    $arif = loginAs(ARIF);
    app(NotificationIntakeContract::class)->submit(bookingApproved($arif->id));
    $id = DB::connection('portal')->table('notifications')->where('recipient_user_id', $arif->id)->value('id');

    $this->get(route('portal.notifikasi'))
        ->assertOk()
        ->assertSee('Booking disetujui')
        ->assertSee('Notifikasi, 1 belum dibaca');

    $this->get(route('portal.notifikasi.buka', $id))->assertRedirect('/ruang');
    expect(DB::connection('portal')->table('notifications')->where('id', $id)->value('read_at'))->not->toBeNull();
});

it('tidak membuka notifikasi milik pengguna lain', function () {
    $arif = demoUser(ARIF);
    app(NotificationIntakeContract::class)->submit(bookingApproved($arif->id));
    $id = DB::connection('portal')->table('notifications')->where('recipient_user_id', $arif->id)->value('id');

    loginAs(RANI);
    $this->get(route('portal.notifikasi.buka', $id))->assertNotFound();
});
