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

    protected bool $isAccessDenied = false;

    public function mount(): void
    {
        $this->redirectRoute('login');
    }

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

        $isAllowed = parent::isUserAllowedToAccessPanel($user);

        if ($user instanceof User && ! $isAllowed) {
            $this->isAccessDenied = true;
        }

        return $isAllowed;
    }

    protected function throwFailureValidationException(): never
    {
        if ($this->isPendingApproval) {
            throw ValidationException::withMessages([
                'data.email' => 'Un administrador debe activar tu cuenta antes de que puedas ingresar.',
            ]);
        }

        if ($this->isAccessDenied) {
            throw ValidationException::withMessages([
                'data.email' => 'Acceso denegado: tu usuario no tiene permisos para este módulo. Solicita el rol adecuado a un administrador.',
            ]);
        }

        parent::throwFailureValidationException();
    }
}
