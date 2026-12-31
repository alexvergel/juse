<?php

namespace App\Http\Controllers;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use LogicException;

class EmployeeProfileController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        return filled($user->username)
            ? redirect()->to($user->profileUrl())->with('profile_return', $this->profileReturnUrl($request))
            : $this->ownProfile($user, $request);
    }

    public function show(Request $request, string $username): View
    {
        $viewer = $this->authenticatedUser($request);
        if ($viewer->username === $username) {
            return $this->ownProfile($viewer, $request);
        }

        $employee = User::query()
            ->select(['id', 'username', 'first_names', 'paternal_surname', 'nickname', 'avatar_path'])
            ->where('username', $username)
            ->where('is_approved', true)
            ->whereNull('suspended_at')
            ->with('roles.area')
            ->firstOrFail();

        if ($employee->is($viewer)) {
            return $this->ownProfile($viewer, $request);
        }

        return view('profile.show', [
            'user' => $employee,
            'isOwner' => false,
            'returnUrl' => $this->profileReturnUrl($request),
        ]);
    }

    private function ownProfile(User $user, Request $request): View
    {
        $avatars = config('employee_avatar_catalog.avatars', []);
        $avatarPalettes = config('employee_avatar_catalog.palettes', []);
        $avatarOption = $user->getAvatarOption();
        $selectedAvatarSlug = $avatarOption['slug'] ?? null;
        $selectedAvatarSlug = is_string($selectedAvatarSlug) && array_key_exists($selectedAvatarSlug, $avatars)
            ? $selectedAvatarSlug
            : null;
        $selectedAvatarPaletteId = $avatarOption['palette_id'] ?? null;

        if (! is_string($selectedAvatarPaletteId) || ! array_key_exists($selectedAvatarPaletteId, $avatarPalettes)) {
            $selectedAvatarPaletteId = $selectedAvatarSlug !== null
                ? $avatars[$selectedAvatarSlug]['default_palette']
                : array_key_first($avatarPalettes);
        }

        return view('profile.show', [
            'user' => $user,
            'isOwner' => true,
            'returnUrl' => $this->profileReturnUrl($request),
            'avatars' => $avatars,
            'avatarPalettes' => $avatarPalettes,
            'selectedAvatarSlug' => $selectedAvatarSlug,
            'selectedAvatarPaletteId' => $selectedAvatarPaletteId,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $avatars = config('employee_avatar_catalog.avatars', []);
        $avatarPalettes = config('employee_avatar_catalog.palettes', []);

        $validated = $request->validate([
            'nickname' => ['nullable', 'string', 'max:40'],
            'avatar' => ['bail', 'nullable', 'string', Rule::in(array_keys($avatars))],
            'avatar_palette' => ['bail', 'nullable', 'string', Rule::in(array_keys($avatarPalettes))],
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
            'avatar_palette.string' => 'Elige una paleta disponible.',
            'avatar_palette.in' => 'La paleta seleccionada no está disponible. Elige otra.',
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
            $paletteId = $validated['avatar_palette'] ?? $avatars[$avatarSlug]['default_palette'];

            if (! array_key_exists($paletteId, $avatarPalettes)) {
                throw new LogicException('The configured default avatar palette is unavailable.');
            }

            $nextAvatarPath = "images/avatars/aesthetic/{$avatarSlug}/{$paletteId}.svg";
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
            ->to($user->profileUrl())
            ->with('profile_return', $request->input('profile_return'))
            ->with('status', 'Perfil actualizado.');
    }

    private function profileReturnUrl(Request $request): string
    {
        $url = $request->old('profile_return')
            ?? $request->session()->get('profile_return')
            ?? $request->headers->get('referer');

        if (is_string($url) && str_starts_with($url, $request->root().'/')) {
            $path = parse_url($url, PHP_URL_PATH);
            foreach (Filament::getPanels() as $panel) {
                $prefix = $request->getBaseUrl().'/'.trim($panel->getPath(), '/');
                if ($path === $prefix || str_starts_with((string) $path, $prefix.'/')) {
                    return $url;
                }
            }
        }

        return route('home');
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
