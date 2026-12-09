<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Auth\Domain\Enums\RoleSlug;
use App\Core\Auth\Domain\Enums\UserStatus;
use App\Core\Auth\Domain\Models\Role;
use App\Core\Auth\Domain\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

final class AdminUserSeeder extends Seeder
{
    public const EMAIL = 'admin@sonetsys.test';

    private const LOCAL_PASSWORD = 'password';

    public function run(): void
    {
        if (User::query()->where('email', self::EMAIL)->exists()) {
            return;
        }

        User::query()->create([
            'role_id' => Role::query()->where('slug', RoleSlug::Admin->value)->firstOrFail()->id,
            'name' => 'Admin',
            'email' => self::EMAIL,
            'password' => $this->password(),
            'status' => UserStatus::Active,
        ]);
    }

    private function password(): string
    {
        $configured = config('demo.admin_password');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        return app()->environment(['local', 'testing']) ? self::LOCAL_PASSWORD : Str::random(40);
    }
}
