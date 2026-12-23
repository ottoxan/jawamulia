<?php

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('app.env', 'local');
});

it('renders the custom animated login page', function (): void {
    $this->get('/admin/login')
        ->assertSuccessful()
        ->assertSee('auth-morph-loader', false)
        ->assertSee('auth-transfer-overlay', false);
});

it('authenticates valid credentials and dispatches login-success-transition event with destination url', function (): void {
    $user = User::factory()->create([
        'email' => 'login.transition@example.com',
        'password' => Hash::make('secret123'),
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'login.transition@example.com',
            'password' => 'secret123',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertDispatched('login-success-transition', url: Filament::getUrl());

    $this->assertAuthenticatedAs($user);
});

it('does not dispatch login-success-transition when credentials are invalid', function (): void {
    User::factory()->create([
        'email' => 'wrong.pass@example.com',
        'password' => Hash::make('secret123'),
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'wrong.pass@example.com',
            'password' => 'incorrect-password',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['email'])
        ->assertNotDispatched('login-success-transition');

    $this->assertGuest();
});
