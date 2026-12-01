<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\CoordinatorAuthorizationCode;
use App\Models\Etec;
use App\Models\User;
use App\Services\EmailVerificationService;
use App\Services\UserIdentifierService;
use App\Support\EmailDomainValidator;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'etecs' => Etec::orderBy('name')->get(),
        ]);
    }

    public function store(
        Request $request,
        EmailVerificationService $verifications,
        UserIdentifierService $identifierService,
    ): RedirectResponse {
        // O campo é o e-mail completo (como no login). Só normaliza: o domínio é
        // validado abaixo, não concatenado.
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'coordinator_code' => Str::upper(trim((string) $request->input('coordinator_code'))),
        ]);

        $usesCoordinatorCode =
            $request->input('role') === Role::Coordenador->value ||
            $request->filled('coordinator_code');

        if ($usesCoordinatorCode) {
            $throttleKey = 'coordinator-register:'.$request->ip();

            if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
                $seconds = RateLimiter::availableIn($throttleKey);

                throw ValidationException::withMessages([
                    'coordinator_code' => "Muitas tentativas de cadastro com código de coordenador. Tente novamente em {$seconds} segundos.",
                ]);
            }

            RateLimiter::hit($throttleKey, 900);
        }

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:'.User::class,
                function ($attribute, $value, $fail) use ($request) {
                    $role = Role::tryFrom((string) $request->input('role'));

                    // Sem cargo válido, o erro já é reportado no campo "role".
                    if (! $role) {
                        return;
                    }

                    if (! EmailDomainValidator::isValid($value, $role)) {
                        $fail(
                            'O domínio do e-mail não corresponde ao tipo de usuário selecionado.',
                        );
                    }
                },
            ],
            'role' => ['required', 'in:professor,coordenador'],
            'coordinator_code' => [
                Rule::requiredIf($request->input('role') === Role::Coordenador->value),
                'nullable',
                'string',
                'size:6',
                'regex:/^[A-Z0-9]{6}$/',
            ],
            'etecs' => array_filter([
                'nullable',
                'array',
                $request->input('role') === 'coordenador' ? 'min:1' : null,
            ]),
            'etecs.*' => ['exists:etecs,id'],
            'password' => ['required', Rules\Password::defaults()],
        ], [
            'coordinator_code.required' => 'O código de autorização é obrigatório para cadastro de coordenadores.',
            'coordinator_code.size' => 'O código de autorização deve conter exatamente 6 caracteres.',
            'coordinator_code.regex' => 'O código de autorização deve conter apenas letras maiúsculas (A-Z) e números (0-9).',
        ]);

        $role = Role::from($validated['role']);

        $name = $identifierService->generateName($validated['email']);
        $firstName = $identifierService->extractFirstName($name);
        $identifier = $identifierService->generateIdentifier($firstName);

        $user = DB::transaction(function () use ($validated, $role, $name, $identifier) {
            $authCode = null;

            if ($role === Role::Coordenador) {
                $authCode = CoordinatorAuthorizationCode::where('code', $validated['coordinator_code'])
                    ->lockForUpdate()
                    ->first();

                if (! $authCode || $authCode->isUsed() || $authCode->isExpired()) {
                    throw ValidationException::withMessages([
                        'coordinator_code' => 'Código de autorização inválido, expirado ou já utilizado.',
                    ]);
                }
            }

            $user = User::create([
                'name' => $name,
                'identifier' => $identifier,
                'email' => $validated['email'],
                'role' => $role,
                'password' => $validated['password'],
            ]);

            $user
                ->etecs()
                ->sync(
                    collect($validated['etecs'] ?? [])->mapWithKeys(
                        fn ($etecId) => [$etecId => ['role' => $role->value]],
                    ),
                );

            if ($role === Role::Coordenador) {
                $user->coordinator()->create();
                $authCode->update([
                    'used_at' => now(),
                    'used_by' => $user->id,
                ]);
            } elseif ($role === Role::Professor) {
                $user->teacher()->create();
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        try {
            $verifications->send($user, $user->email, 'register');
        } catch (ValidationException) {
        }

        return redirect()->route('verification.notice');
    }
}
