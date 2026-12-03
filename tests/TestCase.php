<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Login sebagai user dengan role tertentu (admin | operator | user). */
    protected function actingAsRole(string $role = 'admin', array $override = []): User
    {
        $user = User::factory()->create(array_merge(['role' => $role], $override));

        $this->actingAs($user);

        return $user;
    }
}
