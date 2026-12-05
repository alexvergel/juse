<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\User;
use App\Services\UsernameSuggestionService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    private const EMAIL_DOMAIN = 'juseci.com';

    public function __construct(private UsernameSuggestionService $usernameSuggestions) {}

    public function create(): View
    {
        return view('auth.register', ['emailDomain' => self::EMAIL_DOMAIN]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_names' => ['required', 'string', 'max:120'],
            'paternal_surname' => ['required', 'string', 'max:65'],
            'maternal_surname' => ['nullable', 'string', 'max:65'],
        ]);

        return response()->json([
            'usernames' => $this->usernameSuggestions->suggest(
                $validated['first_names'],
                $validated['paternal_surname'],
                $validated['maternal_surname'] ?? null,
            ),
        ]);
    }

    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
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
        $fullName = implode(' ', array_filter([
            $firstNames,
            $paternalSurname,
            $maternalSurname,
        ]));

        $user = DB::transaction(function () use (
            $administrators,
            $firstNames,
            $fullName,
            $maternalSurname,
            $paternalSurname,
            $validated,
        ): User {
            $user = new User([
                'name' => $fullName,
                'first_names' => $firstNames,
                'paternal_surname' => $paternalSurname,
                'maternal_surname' => $maternalSurname,
                'username' => $validated['username'],
                'email' => $validated['username'].'@'.self::EMAIL_DOMAIN,
                'password' => $validated['password'],
            ]);
            $user->is_approved = false;
            $user->save();

            Notification::make()
                ->title('Nueva solicitud de acceso')
                ->body("{$user->name} ({$user->email}) espera aprobación.")
                ->actions([
                    Action::make('review')
                        ->label('Revisar solicitudes')
                        ->url(route('filament.administracion.resources.usuarios.index')),
                ])
                ->sendToDatabase($administrators);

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
