<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;

trait CreatesApplication
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
