<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\User;
use App\Services\AdminNotificationService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    private const EMAIL_DOMAIN = 'juseci.com';

    public function create(): View
    {
        return view('auth.register', ['emailDomain' => self::EMAIL_DOMAIN]);
    }

    public function store(
        StoreRegistrationRequest $request,
        AdminNotificationService $adminNotifications,
    ): RedirectResponse {
        $administrators = User::query()->role('super_admin')->get();

        abort_if(
            $administrators->isEmpty(),
            503,
            'El registro no está disponible porque no hay administradores configurados.',
        );

        $validated = $request->validated();
        $firstNames = Str::squish($validated['first_names']);
        $paternalSurname = Str::squish($validated['paternal_surname']);
        $maternalSurname = filled($validated['maternal_surname'] ?? null)
            ? Str::squish($validated['maternal_surname'])
            : null;

        $user = DB::transaction(function () use (
            $administrators,
            $adminNotifications,
            $firstNames,
            $maternalSurname,
            $paternalSurname,
            $validated,
        ): User {
            $user = new User([
                'first_names' => $firstNames,
                'paternal_surname' => $paternalSurname,
                'maternal_surname' => $maternalSurname,
                'username' => $validated['username'],
                'email' => $validated['username'].'@'.self::EMAIL_DOMAIN,
                'password' => $validated['password'],
            ]);
            $user->is_approved = false;
            $user->save();

            $adminNotifications->sendToDatabaseImmediately(
                $administrators,
                Notification::make()
                    ->title('Nueva solicitud de acceso')
                    ->body("{$user->name} ({$user->email}) espera aprobación.")
                    ->actions([
                        Action::make('review')
                            ->label('Revisar solicitudes')
                            ->url(route('filament.administracion.resources.empleados.aprobaciones')),
                    ]),
            );

            return $user;
        });

        return redirect()
            ->route('registration.pending')
            ->with('registration_email', $user->email);
    }

    public function pending(): View
    {
        return view('auth.registration-pending');
    }
}
