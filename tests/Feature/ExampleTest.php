<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_utama_adalah_dashboard_mes(): void
    {
        $this->withoutVite();

        $this->get('/')->assertOk();
    }
}
