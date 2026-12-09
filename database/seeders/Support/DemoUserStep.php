<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Core\Auth\Domain\Models\User;
use Illuminate\Support\Collection;

final class DemoUserStep
{
    private const REGULAR_COUNT = 42;

    private const MODERATOR_COUNT = 2;

    /**
     * @return Collection<int, User>
     */
    public function run(): Collection
    {
        $demo = User::factory()->create([
            'name' => 'Demo User',
            'email' => config('demo.user.email'),
            'password' => config('demo.user.password'),
        ]);
        $moderators = User::factory()->count(self::MODERATOR_COUNT)->moderator()->create();
        $regulars = User::factory()->count(self::REGULAR_COUNT)->create();

        return collect([$demo])->merge($moderators)->merge($regulars)->values();
    }
}
