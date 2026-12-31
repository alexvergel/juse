<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Workspaces;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $user = Auth::guard('web')->user();

        if ($user instanceof User) {
            $destination = Workspaces::destination($user, (string) $request->string('espacio'));

            abort_if($destination === null, 403);

            return redirect()->to($destination);
        }

        $id = (string) $request->string('espacio');

        return view('auth.login', ['workspace' => Workspaces::LABELS[$id] ?? null]);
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
                ->withErrors(['auth' => 'El usuario o la contraseña no son correctos.'])
                ->withInput(['identity' => $identity]);
        }

        $user = User::query()->where($identityField, $identity)->first();

        if (! $user instanceof User) {
            return back()
                ->withErrors(['auth' => 'El usuario o la contraseña no son correctos.'])
                ->withInput(['identity' => $identity]);
        }

        if ($user->suspended_at) {
            return back()->withErrors(['auth' => 'Acceso suspendido. Contacta con Administración.'])->withInput(['identity' => $identity]);
        }

        if (! $user->is_approved) {
            return back()
                ->withErrors(['auth' => 'Tu solicitud está pendiente. Espera a que un administrador active tu usuario.'])
                ->withInput(['identity' => $identity]);
        }

        $destination = Workspaces::destination($user, (string) $request->string('espacio'));

        if ($destination === null) {
            $quotationPanel = Filament::getPanel('cotizacion');

            if (
                $quotationPanel instanceof Panel
                && $user->canAccessPanel($quotationPanel)
            ) {
                return back()
                    ->withErrors([
                        'auth' => 'Tu rol tiene acceso al panel Cotización, pero no hay una función habilitada en una empresa asignada a tu área. Solicita al administrador que revise los permisos del rol y la asignación de empresas del área.',
                    ])
                    ->withInput(['identity' => $identity]);
            }

            return back()
                ->withErrors(['auth' => 'Tu usuario no tiene un rol con acceso asignado. Solicita permisos a un administrador.'])
                ->withInput(['identity' => $identity]);
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $guard->login($user);
        $request->session()->regenerate();
        $intended = $request->session()->pull('url.intended');
        if (is_string($intended) && $request->isNotFilled('espacio')) {
            $path = parse_url($intended, PHP_URL_PATH);
            if (is_string($path) && preg_match('~^/@([a-zA-Z0-9_.-]+)$~D', $path, $matches)) {
                return redirect()->route('profile.employee', ['username' => $matches[1]]);
            }
        }

        return redirect()->to($destination);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
