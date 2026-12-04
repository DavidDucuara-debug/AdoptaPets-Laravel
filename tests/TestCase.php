<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Cada prueba corre dentro de una transacción que se revierte al terminar. */
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Protección: jamás se prueba contra la base real.
        $base = (string) DB::connection()->getDatabaseName();

        if (! str_ends_with($base, '_test')) {
            throw new RuntimeException(
                "Las pruebas solo se ejecutan contra una base cuyo nombre termine en \"_test\" (conectada a \"{$base}\")."
            );
        }
    }
}
