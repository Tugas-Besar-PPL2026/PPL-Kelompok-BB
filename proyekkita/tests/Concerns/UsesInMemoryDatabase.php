<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabaseState;

/**
 * Memaksa test memakai SQLite in-memory.
 *
 * phpunit.xml proyek ini tidak menetapkan koneksi database untuk test, sehingga RefreshDatabase akan memakai
 * database dari .env dan MENGHAPUS isinya. Trait ini mencegah hal itu tanpa mengubah phpunit.xml.
 * Pakai bersama RefreshDatabase pada test yang membutuhkan database.
 */
trait UsesInMemoryDatabase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        // Penanda migrasi RefreshDatabase dipakai bersama semua koneksi. Kalau test MySQL jalan duluan,
        // SQLite in-memory dianggap sudah dimigrasi padahal tabelnya belum ada (error "no such table").
        // Penanda direset sebelum dan sesudah test ini supaya SQLite dan MySQL selalu dimigrasi sendiri.
        RefreshDatabaseState::$migrated = false;
        $this->beforeApplicationDestroyed(fn () => RefreshDatabaseState::$migrated = false);

        return $app;
    }
}