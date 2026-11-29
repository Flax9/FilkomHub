<?php

namespace App\Core\Contracts\Exceptions;

use RuntimeException;

/**
 * Sistem akademik tidak dapat dihubungi. Pemakai harus menampilkan data sinkron terakhir
 * beserta waktunya, bukan halaman galat (ADV-NF-04, ADV-AC-02.3).
 */
class AcademicSystemUnavailable extends RuntimeException {}
