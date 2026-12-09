<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use Tests\TestCase;

final class BroadcastingConfigTest extends TestCase
{
    private const KEYS = ['BROADCAST_CONNECTION', 'PUSHER_APP_KEY'];

    private array $original = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::KEYS as $key) {
            $this->original[$key] = $_SERVER[$key] ?? null;
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->original as $key => $value) {
            $this->setEnv($key, $value);
        }

        parent::tearDown();
    }

    public function test_pusher_without_an_app_key_falls_back_to_the_log_broadcaster(): void
    {
        $this->setEnv('BROADCAST_CONNECTION', 'pusher');
        $this->setEnv('PUSHER_APP_KEY', null);

        $this->assertSame('log', $this->defaultConnection());
    }

    public function test_pusher_with_an_app_key_is_kept(): void
    {
        $this->setEnv('BROADCAST_CONNECTION', 'pusher');
        $this->setEnv('PUSHER_APP_KEY', 'app-key');

        $this->assertSame('pusher', $this->defaultConnection());
    }

    public function test_other_connections_are_left_untouched(): void
    {
        $this->setEnv('BROADCAST_CONNECTION', 'log');
        $this->setEnv('PUSHER_APP_KEY', null);

        $this->assertSame('log', $this->defaultConnection());
    }

    private function defaultConnection(): string
    {
        return (require config_path('broadcasting.php'))['default'];
    }

    private function setEnv(string $key, ?string $value): void
    {
        if ($value === null) {
            unset($_SERVER[$key], $_ENV[$key]);
            putenv($key);

            return;
        }

        $_SERVER[$key] = $_ENV[$key] = $value;
        putenv("{$key}={$value}");
    }
}
