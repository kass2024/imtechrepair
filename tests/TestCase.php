<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $database = $app['config']->get('database.default');
        $name = $app['config']->get("database.connections.{$database}.database");

        if (($database !== 'sqlite' || $name !== ':memory:')
            && ($database !== 'mysql' || ! str_ends_with((string) $name, '_qa') || getenv('RUN_MYSQL_RACE') !== '1')) {
            throw new LogicException('Tests require in-memory SQLite or an explicitly enabled disposable MariaDB database ending in _qa.');
        }

        return $app;
    }
}
