<?php

declare(strict_types=1);

namespace Tests\Feature\Core\Auth;

use App\Core\Auth\Domain\Enums\RoleSlug;
use App\Core\Auth\Domain\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Follow\Application\Services\FollowService;
use Database\Seeders\Support\DemoChatStep;
use Database\Seeders\Support\DemoSocialGraphStep;
use Database\Seeders\Support\DemoUserStep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class DemoSeedingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);
    }

    public function test_admin_uses_the_configured_password(): void
    {
        config(['demo.admin_password' => 'configured-secret']);

        $this->seed(AdminUserSeeder::class);

        $this->assertTrue(Hash::check('configured-secret', $this->admin()->password));
    }

    public function test_admin_falls_back_to_the_default_password_outside_production(): void
    {
        config(['demo.admin_password' => null]);

        $this->seed(AdminUserSeeder::class);

        $this->assertTrue(Hash::check('password', $this->admin()->password));
    }

    public function test_admin_never_gets_the_default_password_in_production(): void
    {
        config(['demo.admin_password' => null]);
        $this->app['env'] = 'production';

        $this->app->make(AdminUserSeeder::class)->run();

        $this->assertFalse(Hash::check('password', $this->admin()->password));
    }

    public function test_admin_seeder_is_idempotent(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::query()->where('email', AdminUserSeeder::EMAIL)->count());
    }

    public function test_demo_user_step_creates_a_regular_user_with_the_configured_credentials(): void
    {
        config(['demo.user.email' => 'visitor@example.test', 'demo.user.password' => 'visitor-pass']);

        $users = (new DemoUserStep)->run();

        $demo = User::query()->where('email', 'visitor@example.test')->firstOrFail();
        $this->assertTrue($users->contains('id', $demo->id));
        $this->assertSame(RoleSlug::User->value, $demo->role->slug);
        $this->assertTrue(Hash::check('visitor-pass', $demo->password));
    }

    public function test_demo_data_is_skipped_in_production_unless_enabled(): void
    {
        config(['demo.seed' => false]);
        $this->app['env'] = 'production';
        $before = User::query()->count();

        $this->app->make(DemoDataSeeder::class)->run();

        $this->assertSame($before, User::query()->count());
    }

    public function test_the_demo_user_has_mutual_friends_and_unread_conversations(): void
    {
        $users = (new DemoUserStep)->run();
        $pairs = $this->app->make(DemoSocialGraphStep::class)->run($users);
        $this->app->make(DemoChatStep::class)->run($pairs);

        $demoId = User::query()->where('email', config('demo.user.email'))->value('id');
        $follows = $this->app->make(FollowService::class);
        $mutualFriends = $users->pluck('id')->filter(
            fn (int $id) => $id !== $demoId && $follows->isMutual($demoId, $id),
        );
        $chat = $this->app->make(ChatService::class);

        $this->assertGreaterThanOrEqual(DemoSocialGraphStep::DEMO_FRIEND_COUNT, $mutualFriends->count());
        $this->assertGreaterThanOrEqual(DemoChatStep::DEMO_CONVERSATIONS, $chat->listConversations($demoId)->count());
        $this->assertGreaterThan(0, $chat->unreadCount($demoId));
    }

    private function admin(): User
    {
        return User::query()->where('email', AdminUserSeeder::EMAIL)->firstOrFail();
    }
}
