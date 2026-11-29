<?php

namespace App\Core\Contracts;

use RuntimeException;

/**
 * Dilempar SsoProvider bila layanan SSO UB tidak dapat dihubungi (FAC-AC-11.4).
 * Controller menampilkan pesan yang jelas tanpa memengaruhi data tersimpan.
 */
class SsoUnavailable extends RuntimeException {}
