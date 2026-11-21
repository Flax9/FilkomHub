<?php

namespace App\Shared\Akademik;

use RuntimeException;

/** Sistem akademik tidak tersedia; pemanggil menampilkan data sinkron terakhir (ADV-NF-04). */
final class AkademikUnavailable extends RuntimeException {}
