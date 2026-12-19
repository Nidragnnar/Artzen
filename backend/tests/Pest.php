<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Testes de Feature usam o banco artzen_test (phpunit.xml), recriado a cada execução
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
