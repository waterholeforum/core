<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Waterhole\Licensing\Outpost;
use Waterhole\Models\User;

abstract class TestCase extends BaseTestCase
{
    protected $enablesPackageDiscoveries = true;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake([Outpost::ENDPOINT => Http::response(['waterhole' => ['valid' => true]])]);
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.providers.users.model', User::class);

        // A file database lets RefreshDatabase migrate once per process and
        // roll back transactions, instead of migrating before every test.
        touch($database = __DIR__ . '/testing' . getenv('TEST_TOKEN') . '.sqlite');
        $app['config']->set('database.connections.testing.database', $database);
        $app['config']->set('database.connections.testing.journal_mode', 'memory');
    }
}
