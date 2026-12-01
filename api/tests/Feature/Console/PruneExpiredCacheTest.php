<?php

namespace Tests\Feature\Console;

use Illuminate\Cache\FileStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PruneExpiredCacheTest extends TestCase
{
    use DatabaseTransactions;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        // Vlastný priečinok, nech test nesiaha na cache vývojového prostredia.
        $this->path = storage_path('framework/testing/cache-prune-'.uniqid());
        File::ensureDirectoryExists($this->path);
        config(['cache.stores.file.path' => $this->path]);
        Cache::forgetDriver('file');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->path);

        parent::tearDown();
    }

    public function test_it_deletes_only_expired_files(): void
    {
        $store = Cache::store('file');
        $store->put('expired', 'x', 60);
        $this->travel(2)->minutes();
        $store->put('live', 'y', 60);
        $store->forever('forever', 'z');
        File::put($this->path.'/.gitignore', "*\n");

        $this->artisan('app:cache-prune-expired')->assertSuccessful();

        $this->assertFileDoesNotExist($this->file('expired'));
        $this->assertSame('y', $store->get('live'));
        $this->assertSame('z', $store->get('forever'));
        $this->assertFileExists($this->path.'/.gitignore');
    }

    public function test_it_removes_old_empty_directories_but_keeps_fresh_ones(): void
    {
        File::ensureDirectoryExists($this->path.'/aa/bb');
        touch($this->path.'/aa/bb', time() - 7200);
        File::ensureDirectoryExists($this->path.'/cc');

        $this->artisan('app:cache-prune-expired')->assertSuccessful();

        $this->assertDirectoryDoesNotExist($this->path.'/aa/bb');
        $this->assertDirectoryExists($this->path.'/cc');
        $this->assertDirectoryExists($this->path);
    }

    public function test_it_deletes_expired_database_rows(): void
    {
        DB::table('cache')->insert([
            ['key' => 'prune-test-expired', 'value' => 'x', 'expiration' => now()->subMinute()->getTimestamp()],
            ['key' => 'prune-test-live', 'value' => 'y', 'expiration' => now()->addMinute()->getTimestamp()],
        ]);

        $this->artisan('app:cache-prune-expired')->assertSuccessful();

        $this->assertDatabaseMissing('cache', ['key' => 'prune-test-expired']);
        $this->assertDatabaseHas('cache', ['key' => 'prune-test-live']);
    }

    private function file(string $key): string
    {
        /** @var FileStore $store */
        $store = Cache::store('file')->getStore();

        return $store->path($key);
    }
}
