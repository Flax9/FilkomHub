<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Setiap modul memakai koneksi database sendiri (role fh_<modul>), jadi
     * RefreshDatabase harus membungkus semuanya dalam transaksi.
     *
     * @var list<string>
     */
    protected $connectionsToTransact = ['pgsql', 'auth', 'notifikasi', 'portal', 'facility', 'advisor'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
