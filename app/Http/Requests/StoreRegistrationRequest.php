<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_names' => ['required', 'string', 'max:120'],
            'paternal_surname' => ['required', 'string', 'max:65', 'regex:/\A[^\s]+\z/u'],
            'maternal_surname' => ['nullable', 'string', 'max:65', 'regex:/\A[^\s]+\z/u'],
            'username' => [
                'required',
                'string',
                'size:8',
                'regex:/\A[a-z]{8}\z/',
                Rule::unique('users', 'username'),
            ],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $username = $this->input('username');

        if (is_string($username)) {
            $this->merge(['username' => Str::lower(trim($username))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'first_names.required' => 'Ingresa tus nombres completos.',
            'paternal_surname.required' => 'Ingresa tu apellido paterno.',
            'paternal_surname.regex' => 'El apellido paterno debe escribirse sin espacios.',
            'maternal_surname.regex' => 'El apellido materno debe escribirse sin espacios.',
            'username.size' => 'El usuario debe tener exactamente 8 letras.',
            'username.regex' => 'El usuario debe tener exactamente 8 letras minúsculas, sin espacios ni números.',
            'username.unique' => 'Ese usuario ya está ocupado. Prueba con otro usuario.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ];
    }
}
