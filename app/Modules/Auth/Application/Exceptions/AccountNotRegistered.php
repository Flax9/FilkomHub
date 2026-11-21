<?php

namespace App\Modules\Auth\Application\Exceptions;

use RuntimeException;

/** Identitas SSO valid, tetapi belum terdaftar atau tidak aktif di FilkomHub. */
final class AccountNotRegistered extends RuntimeException {}
