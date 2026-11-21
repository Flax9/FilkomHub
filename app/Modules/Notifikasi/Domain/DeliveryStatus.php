<?php

namespace App\Modules\Notifikasi\Domain;

enum DeliveryStatus: string
{
    case Antre = 'antre';
    case Terkirim = 'terkirim';
    case Gagal = 'gagal';
}
