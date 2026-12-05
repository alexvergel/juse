<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        $user = Auth::guard('web')->user();

        if ($user instanceof User) {
            $destination = $this->destinationRoute($user);

            abort_if($destination === null, 403);

            return redirect()->route($destination);
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identity' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identity = Str::lower(trim($validated['identity']));
        $identityField = str_contains($identity, '@') ? 'email' : 'username';
        $guard = Auth::guard('web');

        if (! $guard->validate([
            $identityField => $identity,
            'password' => $validated['password'],
        ])) {
            return back()
                ->withErrors(['identity' => 'El usuario o la contraseña no son correctos.'])
                ->withInput(['identity' => $identity]);
        }

        $user = User::query()->where($identityField, $identity)->first();

        if (! $user instanceof User) {
            return back()
                ->withErrors(['identity' => 'El usuario o la contraseña no son correctos.'])
                ->withInput(['identity' => $identity]);
        }

        if (! $user->is_approved) {
            return back()
                ->withErrors(['identity' => 'Tu solicitud está pendiente. Espera a que un administrador active tu usuario.'])
                ->withInput(['identity' => $identity]);
        }

        $destination = $this->destinationRoute($user);

        if ($destination === null) {
            return back()
                ->withErrors(['identity' => 'Tu usuario no tiene un rol con acceso asignado. Solicita permisos a un administrador.'])
                ->withInput(['identity' => $identity]);
        }

        $guard->login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route($destination);
    }

    private function destinationRoute(User $user): ?string
    {
        foreach ([
            'administracion' => 'filament.administracion.home',
            'cotizacion' => 'filament.cotizacion.home',
        ] as $panelId => $routeName) {
            $panel = Filament::getPanel($panelId, isStrict: false);

            if ($panel instanceof Panel && $user->canAccessPanel($panel)) {
                return $routeName;
            }
        }

        return null;
    }
}
