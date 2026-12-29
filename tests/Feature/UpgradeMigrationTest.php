<?php

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

test('upgrading a populated database keeps its data and existing access', function () {
    Artisan::call('migrate:rollback', ['--step' => 3]);

    $now = now();
    DB::table('users')->insert(['name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'x', 'created_at' => $now]);
    $id = DB::table('products')->insertGetId(['name' => 'Old', 'quantity' => 4, 'price' => 2.5, 'net_total' => 10, 'created_at' => $now]);
    DB::table('product_transactions')->insert(['product_id' => $id, 'type' => 'add', 'quantity' => 4, 'created_at' => $now]);

    Artisan::call('migrate');

    expect(User::sole()->role)->toBe(UserRole::Admin);
    expect(Product::sole())->quantity->toBe(4)->net_total->toBe('10.00');

    $this->actingAs(User::sole())->get("/products/{$id}")->assertOk()->assertSee('Stock in');
});
