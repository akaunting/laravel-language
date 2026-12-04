<?php

namespace Akaunting\Language\Tests\Feature;

use Akaunting\Language\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MigrationTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
    }

    public function test_it_adds_the_locale_column()
    {
        $this->createUsersTable(false);

        $this->migration()->up();

        $this->assertTrue(Schema::hasColumn('users', 'locale'));
    }

    public function test_it_skips_when_the_locale_column_exists()
    {
        $this->createUsersTable(true);

        $this->migration()->up();

        $this->assertTrue(Schema::hasColumn('users', 'locale'));
    }

    public function test_it_drops_the_locale_column()
    {
        // Dropping SQLite columns needs doctrine/dbal before Laravel 11
        if (version_compare($this->app->version(), '11.0', '<') && !class_exists('Doctrine\DBAL\Driver')) {
            $this->markTestSkipped('doctrine/dbal is required to drop SQLite columns before Laravel 11.');
        }

        $this->createUsersTable(true);

        $this->migration()->down();
        $this->migration()->down();

        $this->assertFalse(Schema::hasColumn('users', 'locale'));
    }

    protected function createUsersTable(bool $withLocale): void
    {
        Schema::create('users', function (Blueprint $table) use ($withLocale) {
            $table->increments('id');

            if ($withLocale) {
                $table->string('locale')->default('en');
            }
        });
    }

    protected function migration()
    {
        if (!class_exists('AddLocaleColumn')) {
            require __DIR__ . '/../../src/Migrations/2020_01_01_000000_add_locale_column.php';
        }

        return new \AddLocaleColumn();
    }
}
