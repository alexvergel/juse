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
            $destination = $this->destinationUrl($user);

            abort_if($destination === null, 403);

            return redirect()->to($destination);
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
                ->withErrors(['auth' => 'El usuario o la contraseña no son correctos.'])
                ->withInput(['identity' => $identity]);
        }

        $user = User::query()->where($identityField, $identity)->first();

        if (! $user instanceof User) {
            return back()
                ->withErrors(['auth' => 'El usuario o la contraseña no son correctos.'])
                ->withInput(['identity' => $identity]);
        }

        if (! $user->is_approved) {
            return back()
                ->withErrors(['auth' => 'Tu solicitud está pendiente. Espera a que un administrador active tu usuario.'])
                ->withInput(['identity' => $identity]);
        }

        $destination = $this->destinationUrl($user);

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

        $guard->login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->to($destination);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function destinationUrl(User $user): ?string
    {
        $panels = Filament::getPanels();
        $panelIds = array_unique([
            'administracion',
            'cotizacion',
            ...array_keys($panels),
        ]);

        foreach ($panelIds as $panelId) {
            $panel = $panels[$panelId] ?? null;

            if (! $panel instanceof Panel || ! $user->canAccessPanel($panel)) {
                continue;
            }

            $routeName = match ($panelId) {
                'administracion' => 'filament.administracion.pages.administration-dashboard',
                'cotizacion' => $this->quotationDestinationRoute($user),
                default => null,
            };

            if ($panelId === 'cotizacion' && $routeName === null) {
                continue;
            }

            $destination = \is_string($routeName)
                ? route($routeName)
                : $panel->getUrl();

            if (\is_string($destination) && $destination !== '') {
                return $destination;
            }
        }

        return null;
    }

    private function quotationDestinationRoute(User $user): ?string
    {
        if ($user->hasAnyCompanyPermission('valuations.view')) {
            return 'filament.cotizacion.resources.valorizaciones.index';
        }

        if ($user->hasAnyCompanyPermission('clients.view')) {
            return 'filament.cotizacion.resources.clientes.index';
        }

        if ($user->hasAnyCompanyPermission('company_catalog.view')) {
            return 'filament.cotizacion.resources.productos.index';
        }

        if ($user->hasAnyCompanyPermission('valuations.create')) {
            return 'filament.cotizacion.resources.valorizaciones.create';
        }

        return null;
    }
}
