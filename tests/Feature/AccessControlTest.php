<?php

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

test('guests are sent to the login page', function (string $method, string $uri) {
    Product::factory()->create();

    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    ['GET', '/dashboard'],
    ['GET', '/products'],
    ['GET', '/products/create'],
    ['POST', '/products'],
    ['GET', '/products/1'],
    ['PUT', '/products/1'],
    ['DELETE', '/products/1'],
    ['PATCH', '/products/1/restore'],
    ['GET', '/inventory'],
    ['POST', '/inventory'],
    ['GET', '/inventory/transactions'],
    ['GET', '/profile'],
]);

test('public registration and password reset are not exposed', function (string $uri) {
    $this->get($uri)->assertNotFound();
})->with(['/register', '/forgot-password']);

test('staff can view products and stock but not change the catalogue', function () {
    $product = Product::factory()->stock(5)->create(['price' => 100]);
    $this->actingAs(staff());

    $this->get('/products')->assertOk()->assertDontSee('Add product')->assertDontSee('Edit '.$product->name);
    $this->get("/products/{$product->id}")->assertOk();
    $this->get('/inventory')->assertOk();

    $this->get('/products/create')->assertForbidden();
    $this->post('/products', ['name' => 'X', 'price' => 1, 'quantity' => 1])->assertForbidden();
    $this->get("/products/{$product->id}/edit")->assertForbidden();
    $this->put("/products/{$product->id}", ['name' => 'X', 'price' => 1])->assertForbidden();
    $this->delete("/products/{$product->id}")->assertForbidden();
    $this->get('/products?archived=1')->assertForbidden();

    $product->delete();
    $this->patch("/products/{$product->id}/restore")->assertForbidden();

    expect(Product::count())->toBe(0)->and(Product::withTrashed()->count())->toBe(1);
});

test('a role cannot be set through the profile form', function () {
    $user = staff();

    // Strict mode turns the silently ignored attribute into an exception, so
    // relax it here to exercise what production does.
    Model::shouldBeStrict(false);

    $this->actingAs($user)->patch('/profile', ['name' => 'New name', 'email' => $user->email, 'role' => 'admin']);

    expect($user->fresh())->name->toBe('New name')->role->toBe(UserRole::Staff);
});

test('the last administrator cannot delete their account', function () {
    $admin = admin();

    $this->actingAs($admin)->delete('/profile', ['password' => 'password'])
        ->assertSessionHasErrorsIn('userDeletion', 'password');
    expect($admin->fresh())->not->toBeNull();

    admin();
    $this->actingAs($admin)->delete('/profile', ['password' => 'password'])->assertRedirect('/');
    expect($admin->fresh())->toBeNull();
});

test('repeated failed logins are rate limited', function () {
    $user = staff();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('responses carry security headers', function () {
    $this->get('/login')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('user:create makes accounts with the requested role', function () {
    $this->artisan('user:create', ['name' => 'Ann', 'email' => 'Ann@Example.com', '--admin' => true])
        ->expectsQuestion('Password', 'a-long-password')
        ->assertSuccessful();

    $this->artisan('user:create', ['name' => 'Bo', 'email' => 'bo@example.com'])
        ->expectsQuestion('Password', 'short')
        ->assertFailed();

    expect(User::sole())->email->toBe('ann@example.com')->role->toBe(UserRole::Admin);
    $this->post('/login', ['email' => 'ann@example.com', 'password' => 'a-long-password']);
    $this->assertAuthenticated();
});
