<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $this->authenticatedUser($request);

        return view('profile.show', [
            'user' => $user,
            'avatars' => config('employee_avatars', []),
            'selectedAvatarSlug' => $user->getAvatarOption()['slug'] ?? null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nickname' => ['nullable', 'string', 'max:40'],
            'avatar' => ['bail', 'nullable', 'string', Rule::in(array_keys(config('employee_avatars', [])))],
            'remove_avatar' => ['prohibited'],
            'avatar_path' => ['prohibited'],
            'first_names' => ['prohibited'],
            'paternal_surname' => ['prohibited'],
            'maternal_surname' => ['prohibited'],
            'username' => ['prohibited'],
            'email' => ['prohibited'],
        ], [
            'nickname.max' => 'El apodo no puede superar los 40 caracteres.',
            'avatar.string' => 'Elige un avatar de la galería.',
            'avatar.in' => 'El avatar seleccionado no está disponible. Elige otro de la galería.',
            'remove_avatar.prohibited' => 'Elige otro avatar de la galería para reemplazar el actual.',
            'avatar_path.prohibited' => 'No puedes modificar la ubicación del avatar.',
            'first_names.prohibited' => 'Los datos oficiales no se pueden modificar desde esta vista.',
            'paternal_surname.prohibited' => 'Los datos oficiales no se pueden modificar desde esta vista.',
            'maternal_surname.prohibited' => 'Los datos oficiales no se pueden modificar desde esta vista.',
            'username.prohibited' => 'Los datos oficiales no se pueden modificar desde esta vista.',
            'email.prohibited' => 'Los datos oficiales no se pueden modificar desde esta vista.',
        ]);

        $user = $this->authenticatedUser($request);
        $previousAvatarPath = $user->avatar_path;
        $nextAvatarPath = is_string($previousAvatarPath) ? $previousAvatarPath : null;
        $avatarSlug = $validated['avatar'] ?? null;
        $nickname = $validated['nickname'] ?? null;

        $nickname = is_string($nickname) && filled($nickname)
            ? Str::squish($nickname)
            : null;

        if (is_string($avatarSlug)) {
            $nextAvatarPath = "images/avatars/{$avatarSlug}.svg";
        }

        $user->fill([
            'nickname' => $nickname,
            'avatar_path' => $nextAvatarPath,
        ]);
        $user->saveOrFail();

        if (
            is_string($previousAvatarPath)
            && $previousAvatarPath !== $nextAvatarPath
            && $this->isOwnedAvatarPath($previousAvatarPath, $user)
        ) {
            $disk = Storage::disk('public');

            if ($disk->exists($previousAvatarPath) && ! $disk->delete($previousAvatarPath)) {
                Log::warning('Could not remove a replaced employee avatar.', [
                    'user_id' => $user->getKey(),
                    'path' => $previousAvatarPath,
                ]);
            }
        }

        return redirect()
            ->route('profile.show')
            ->with('status', 'Perfil actualizado.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    private function isOwnedAvatarPath(string $file, User $user): bool
    {
        $directory = 'employee-avatars/'.$user->getKey().'/';

        return Str::startsWith($file, $directory)
            && preg_match('/\A[a-f0-9-]{36}\.webp\z/i', Str::after($file, $directory)) === 1;
    }
}
