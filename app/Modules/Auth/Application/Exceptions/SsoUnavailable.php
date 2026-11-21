<?php

namespace App\Modules\Auth\Application\Exceptions;

use RuntimeException;

/** SSO UB tidak merespons atau menolak callback (FAC-AC-11.4). */
final class SsoUnavailable extends RuntimeException {}
