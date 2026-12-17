<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tes tidak perlu hasil build Vite (public/build), jadi tetap jalan walau npm run build belum dijalankan
        $this->withoutVite();
    }
}
