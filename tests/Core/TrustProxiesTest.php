<?php

namespace Tests\Core;

use Tests\TestCase;

/**
 * Prasyarat deployment P1 (docs/deployment.md): di balik reverse proxy HTTPS, URL yang dibuat aplikasi
 * memakai skema dan domain publik dari header X-Forwarded-*, sehingga tidak ada mixed content.
 */
class TrustProxiesTest extends TestCase
{
    public function test_url_mengikuti_skema_dan_host_dari_proxy(): void
    {
        $this->get('/login', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'filkomhub.example.test',
            'X-Forwarded-Port' => '443',
        ])->assertOk()->assertSee('https://filkomhub.example.test/sso/redirect', false);
    }

    public function test_tanpa_proxy_url_tetap_seperti_biasa(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('https://filkomhub.example.test', false);
    }
}
