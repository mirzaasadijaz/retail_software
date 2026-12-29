<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

function admin(): User
{
    return User::factory()->admin()->create();
}

function staff(): User
{
    return User::factory()->create();
}
