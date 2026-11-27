<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create([
        'username' => 'admin',
        'password' => 'rahasia-123',
    ]);
});

it('shows the login page', function () {
    $this->get('/login')->assertOk()->assertSee('ArahPay');
});

it('logs in with a valid username and password', function () {
    $this->post('/login', ['username' => 'admin', 'password' => 'rahasia-123'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($this->user);
});

it('rejects a wrong password', function () {
    $this->post('/login', ['username' => 'admin', 'password' => 'salah'])
        ->assertSessionHasErrors(['username' => 'Username atau sandi salah!']);

    $this->assertGuest();
});

it('limits login attempts', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/login', ['username' => 'admin', 'password' => 'salah']);
    }

    $this->post('/login', ['username' => 'admin', 'password' => 'rahasia-123'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

it('logs out', function () {
    $this->actingAs($this->user)->post('/logout')->assertRedirect(route('login'));

    $this->assertGuest();
});
