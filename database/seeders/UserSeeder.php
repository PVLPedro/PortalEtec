<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Etec;
use App\Models\User;
use App\Services\UserIdentifierService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $etec = Etec::where('code', 6)->firstOrFail();
        $identifiers = app(UserIdentifierService::class);

        $students = [
            [
                'name' => 'Yuji',
                'rm' => 1234567,
                'email' => null,
                'email_verified_at' => null,
                'first_access_status' => 'email_pendente',
            ],
            [
                'name' => 'SAMUELGATO',
                'rm' => 1234568,
                'email' => 'samuelgato@aluno.cps.sp.gov.br',
                'email_verified_at' => now(),
                'first_access_status' => 'concluido',
            ],
        ];

        foreach ($students as $data) {
            $existingStudent = \App\Models\UserStudent::where('rm', $data['rm'])->first();

            if ($existingStudent) {
                continue;
            }

            // Tudo ou nada: evita um usuário "órfão" (sem student) caso algo falhe no meio,
            // o que duplicaria o usuário na próxima execução.
            DB::transaction(function () use ($data, $identifiers, $etec) {
                $identifier = $data['email']
                    ? $identifiers->generateIdentifier(
                        $identifiers->extractFirstName($data['name']),
                    )
                    : null;

                $user = User::unguarded(
                    fn() => User::create([
                        'name' => $data['name'],
                        'identifier' => $identifier,
                        'email' => $data['email'],
                        'email_verified_at' => $data['email_verified_at'],
                        'password' => 'password',
                        'initial_password' => 'password',
                        'role' => Role::Aluno,
                        'first_access_status' => $data['first_access_status'],
                    ]),
                );

                $user->etecs()->syncWithoutDetaching([
                    $etec->id => [
                        'rm' => $data['rm'],
                        'role' => Role::Aluno->value,
                    ],
                ]);

                $user->student()->firstOrCreate(['rm' => $data['rm']]);
            });
        }

        $siles = $this->verifiedUser(
            $identifiers,
            'siles@cps.sp.gov.br',
            'password4',
            Role::Professor,
        );
        $siles->etecs()->syncWithoutDetaching([$etec->id => ['role' => Role::Professor->value]]);
        $siles->teacher()->firstOrCreate([]);

        if (!User::where('email', 'eliana@cps.sp.gov.br')->exists()) {
            DB::transaction(function () use ($identifiers, $etec) {
                $eliana = User::unguarded(
                    fn() => User::create([
                        'name' => 'ELIANA',
                        'identifier' => $identifiers->generateIdentifier(
                            $identifiers->extractFirstName('ELIANA'),
                        ),
                        'email' => 'eliana@cps.sp.gov.br',
                        'email_verified_at' => null,
                        'password' => 'password',
                        'initial_password' => 'password',
                        'role' => Role::Professor,
                        'first_access_status' => 'concluido',
                    ]),
                );

                $eliana->etecs()->syncWithoutDetaching([
                    $etec->id => ['role' => Role::Professor->value],
                ]);
                $eliana->teacher()->firstOrCreate([]);
            });
        }

        $coordinators = [
            ['email' => 'portaletec.sp@gmail.com', 'password' => 'PortalEtec@2026#Admin'],
            ['email' => 'davi@cps.sp.gov.br', 'password' => 'password3'],
            ['email' => 'afonso@cps.sp.gov.br', 'password' => 'password3'],
            ['email' => 'furigo@cps.sp.gov.br', 'password' => 'password67'],
        ];

        foreach ($coordinators as $data) {
            $user = $this->verifiedUser(
                $identifiers,
                $data['email'],
                $data['password'],
                Role::Coordenador,
                $data['first_access_status'] ?? 'concluido', // Repassa o status ou usa 'concluido'
            );

            $user
                ->etecs()
                ->syncWithoutDetaching([$etec->id => ['role' => Role::Coordenador->value]]);
            $user->coordinator()->firstOrCreate([]);
        }
    }

    private function verifiedUser(
        UserIdentifierService $identifiers,
        string $email,
        string $password,
        Role $role,
        string $firstAccessStatus = 'concluido', // Novo parâmetro com valor padrão
    ): User {
        // PostgreSQL diferencia maiúsculas de minúsculas: normaliza antes de buscar/gravar.
        $email = Str::lower(trim($email));

        $existing = User::where('email', $email)->first();

        if ($existing) {
            return $existing;
        }

        $name = $identifiers->generateName($email);
        $firstName = $identifiers->extractFirstName($name);
        $identifier = $identifiers->generateIdentifier($firstName);

        return User::unguarded(
            fn() => User::create([
                'name' => $name,
                'identifier' => $identifier,
                'email' => $email,
                // Se o e-mail está pendente, mantém null; caso contrário, preenche com now()
                'email_verified_at' => $firstAccessStatus === 'email_pendente' ? null : now(),
                'password' => $password,
                'role' => $role,
                'first_access_status' => $firstAccessStatus, // Salva no banco
            ]),
        );
    }
}
