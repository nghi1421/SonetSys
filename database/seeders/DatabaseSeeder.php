<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Feed\Application\Services\ReactionTypeService;
use App\Modules\Menu\Application\Services\MenuService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(PermissionSeeder::class);
        $this->call(RoleSeeder::class);

        $this->call(AdminUserSeeder::class);

        app(MenuService::class)->seedDefaults();
        app(ReactionTypeService::class)->seedDefaults();

        $this->call(DemoDataSeeder::class);
    }
}
