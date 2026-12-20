<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Valeurs imposées pendant les tests. Dans Docker, les variables du conteneur
     * (DB_CONNECTION=pgsql, APP_ENV=local…) sont dans $_SERVER, que Laravel lit
     * en priorité : les <env> de phpunit.xml ne suffisent pas à les remplacer.
     */
    private const TEST_ENV = [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => ':memory:',
        'DB_URL' => '',
        'CACHE_STORE' => 'array',
        'SESSION_DRIVER' => 'array',
        'QUEUE_CONNECTION' => 'sync',
        'MAIL_MAILER' => 'array',
        'BROADCAST_CONNECTION' => 'null',
    ];

    public function createApplication()
    {
        foreach (self::TEST_ENV as $key => $value) {
            $_SERVER[$key] = $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }

        $app = parent::createApplication();

        // Garde-fou : RefreshDatabase vide la base. Jamais ailleurs qu'en SQLite mémoire.
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");
        if ($connection !== 'sqlite' || $database !== ':memory:') {
            fwrite(STDERR, "Tests interrompus : la base de test doit être SQLite en mémoire (actuelle : {$connection}/{$database}).\n");
            exit(1);
        }

        return $app;
    }
}
