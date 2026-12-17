<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeederGuard;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DemoSeederSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_user_credentials_and_attributes_are_preserved_on_reseed(): void
    {
        $this->seed(UserSeeder::class);
        $before = User::query()->orderBy('id')->get(['id', 'name', 'email', 'password', 'role', 'is_active'])->toArray();
        config(['demo.seeder_password' => bin2hex(random_bytes(20))]);
        $this->seed(UserSeeder::class);
        $this->assertSame($before, User::query()->orderBy('id')->get(['id', 'name', 'email', 'password', 'role', 'is_active'])->toArray());
    }

    public function test_missing_password_is_rejected(): void
    {
        config(['demo.seeder_password' => null]);
        $this->expectException(RuntimeException::class);
        $this->seed(UserSeeder::class);
    }

    public function test_production_is_rejected_even_with_a_password(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(RuntimeException::class);
        DemoSeederGuard::password();
    }
}
