<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Requisições simulam o SPA na mesma origem (Sanctum ativa a sessão)
        $this->withHeaders(['Origin' => 'http://localhost:8080', 'Referer' => 'http://localhost:8080/']);
    }
}
