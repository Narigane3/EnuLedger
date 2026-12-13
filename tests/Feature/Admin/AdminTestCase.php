<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesSeeder::class, ReferenceDataSeeder::class]);
    }

    protected function admin(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole('admin');

        return $user;
    }

    protected function player(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole('player');

        return $user;
    }
}
