<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;

class Login extends BaseLogin
{
    protected string $view = 'filament.pages.auth.login';

    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();

        if ($response === null) {
            return null;
        }

        $redirectUrl = session()->pull('url.intended', Filament::getUrl());

        $this->dispatch('login-success-transition', url: $redirectUrl);

        return null;
    }
}
