<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Seguro anti-accidentes.
     *
     * Los tests usan RefreshDatabase, que BORRA y vuelve a crear las tablas.
     * phpunit.xml le dice a Laravel que en los tests use SQLite en memoria
     * (una base de datos temporal que vive solo en la RAM y desaparece al terminar).
     *
     * Pero si alguna vez corres `php artisan config:cache`, Laravel ignora
     * phpunit.xml y usaría tu MySQL de verdad (minilab). Para que eso nunca
     * pase, revisamos la conexión ANTES de tocar la base y, si no es la de
     * pruebas, detenemos todo con un error claro.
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
