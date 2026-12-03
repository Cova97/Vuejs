<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase borra las tablas. Si la config está cacheada se ignoraría
     * phpunit.xml y se usaría la BD real, así que abortamos si no es SQLite en memoria.
     */
    protected function setUpTraits()
    {
        $default = config('database.default');
        $database = config("database.connections.{$default}.database");

        if ($default !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Los tests se detuvieron para proteger tus datos: la base de datos es [{$default}: {$database}] ".
                'y debería ser [sqlite: :memory:]. Corre `php artisan config:clear` y vuelve a intentarlo.'
            );
        }

        return parent::setUpTraits();
    }
}
