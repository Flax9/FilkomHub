<?php

namespace App\Modules\Auth\Application\Ports;

/** Identitas yang dikirim penyedia SSO setelah autentikasi berhasil. */
final readonly class SsoIdentity
{
    public function __construct(
        public string $nimNip,
        public string $nama,
        public string $email,
    ) {}
}
