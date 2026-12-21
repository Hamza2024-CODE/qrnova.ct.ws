<?php

declare(strict_types=1);

use App\Core\Database;
use App\Exceptions\StorageCapabilityException;
use App\Services\Storage\DisabledInfinityFreeStorage;
use App\Services\Storage\StorageManager;
use Tests\TestRunner;

return static function (TestRunner $t, callable $bootstrap, string $basePath): void {
    $t->test('Database executes prepared statements and rolls back failed transactions', static function (TestRunner $t): void {
        $db = new Database(['driver' => 'sqlite', 'sqlite_path' => ':memory:']);
        $t->assertTrue($db->ping());

        $db->execute('CREATE TABLE items (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
        $db->execute('INSERT INTO items (name) VALUES (?)', ['QRNova']);
        $row = $db->fetchOne('SELECT name FROM items WHERE id = ?', [1]);
        $t->assertSame('QRNova', $row['name'] ?? null);

        // Verify rollback leaves count unchanged
        try {
            $db->transaction(static function (Database $tx): void {
                $tx->execute('INSERT INTO items (name) VALUES (?)', ['ShouldRollback']);
                throw new \RuntimeException('Force rollback');
            });
        } catch (\RuntimeException $ignored) {
        }

        $countRow = $db->fetchOne('SELECT COUNT(*) AS cnt FROM items');
        $t->assertSame(1, (int) ($countRow['cnt'] ?? 0));
    });

    $t->test('StorageManager defaults to disabled adapter and honors explicit storage flags', static function (TestRunner $t) use ($basePath): void {
        $manager = new StorageManager([
            'deployment_profile' => 'infinityfree',
            'driver' => 'infinityfree_disabled',
            'capabilities' => [
                'allow_user_uploads' => false,
                'allow_public_distribution' => false,
                'cron_supported' => true,
            ],
        ]);

        $t->assertTrue($manager->isInfinityFree());
        $t->assertFalse($manager->canUploadUserFiles());
        $t->assertFalse($manager->canDistributePublicly());
        $t->assertFalse($manager->isCronSupported());
        $t->assertTrue($manager->adapter() instanceof DisabledInfinityFreeStorage);

        $t->assertThrows(StorageCapabilityException::class, static function () use ($manager): void {
            $manager->adapter()->put('test.txt', 'hello', 'text/plain');
        });

        // When explicitly enabled via .env driver & capability flags, ApprovedProductionStorage activates
        $tmpRoot = $basePath . '/storage/temporary/test_override_' . bin2hex(random_bytes(4));
        $enabled = new StorageManager([
            'deployment_profile' => 'infinityfree',
            'driver' => 'approved_production',
            'capabilities' => [
                'allow_user_uploads' => true,
                'allow_public_distribution' => true,
                'cron_supported' => false,
            ],
            'drivers' => [
                'approved_production' => ['root' => $tmpRoot],
            ],
        ]);
        $t->assertTrue($enabled->canUploadUserFiles());
        $t->assertTrue($enabled->canDistributePublicly());
        $t->assertFalse($enabled->isCronSupported());
        @rmdir($tmpRoot);
    });

    $t->test('LocalDevelopmentStorage works privately only when explicitly enabled', static function (TestRunner $t) use ($basePath): void {
        $tmpRoot = $basePath . '/storage/temporary/test_storage_' . bin2hex(random_bytes(4));
        $manager = new StorageManager([
            'deployment_profile' => 'local',
            'driver' => 'local_development',
            'capabilities' => [
                'allow_user_uploads' => true,
                'allow_public_distribution' => false,
                'cron_supported' => false,
            ],
            'drivers' => [
                'local_development' => ['root' => $tmpRoot],
            ],
        ]);

        $t->assertTrue($manager->canUploadUserFiles());
        $t->assertFalse($manager->canDistributePublicly());

        $adapter = $manager->adapter();
        $adapter->put('sample/hello.txt', 'QRNova-Private', 'text/plain');
        $t->assertTrue($adapter->exists('sample/hello.txt'));
        $t->assertSame('QRNova-Private', $adapter->get('sample/hello.txt'));
        $t->assertTrue($adapter->delete('sample/hello.txt'));

        // Clean up temporary directory
        @rmdir($tmpRoot . '/sample');
        @rmdir($tmpRoot);
    });
};
