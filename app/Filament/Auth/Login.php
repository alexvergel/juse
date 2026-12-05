<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Login extends FilamentLogin
{
    protected bool $isPendingApproval = false;

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Usuario o correo')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[\SensitiveParameter] array $data): array
    {
        $identity = Str::lower(trim((string) $data['email']));
        $identityField = str_contains($identity, '@') ? 'email' : 'username';

        return [
            $identityField => $identity,
            'password' => $data['password'],
        ];
    }

    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        if ($user instanceof User && ! $user->is_approved) {
            $this->isPendingApproval = true;

            return false;
        }

        return parent::isUserAllowedToAccessPanel($user);
    }

    protected function throwFailureValidationException(): never
    {
        if ($this->isPendingApproval) {
            throw ValidationException::withMessages([
                'data.email' => 'Un administrador debe activar tu cuenta antes de que puedas ingresar.',
            ]);
        }

        parent::throwFailureValidationException();
    }
}
