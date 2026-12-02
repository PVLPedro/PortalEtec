<?php

namespace Database\Seeders;

use App\Models\CoordinatorAuthorizationCode;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder de teste: cria 5 códigos de autorização de coordenador em estados
 * variados (disponível, usado, expirado). Depende do UserSeeder.
 *
 * Rodar isolado: php artisan db:seed --class=CoordinatorAuthorizationCodeSeeder
 */
class CoordinatorAuthorizationCodeSeeder extends Seeder
{
    public function run(): void
    {
        $davi = User::where('email', 'davi@cps.sp.gov.br')->firstOrFail();
        $afonso = User::where('email', 'afonso@cps.sp.gov.br')->firstOrFail();
        $furigo = User::where('email', 'furigo@cps.sp.gov.br')->firstOrFail();

        $ttl = CoordinatorAuthorizationCode::EXPIRATION_HOURS;

        // A chave é o próprio código (único), então rodar de novo não duplica nada.
        // Os demais campos só valem na primeira criação.
        $codes = [
            // Disponível, recém-criado.
            'AB12CD' => [
                'created_by' => $davi->id,
                'expires_at' => now()->addHours($ttl),
            ],
            // Disponível, criado por outro coordenador.
            'XY98ZT' => [
                'created_by' => $afonso->id,
                'expires_at' => now()->addHours($ttl),
            ],
            // Disponível, mas prestes a expirar.
            'Q1W2E3' => [
                'created_by' => $furigo->id,
                'created_at' => now()->subHours($ttl - 1),
                'expires_at' => now()->addHour(),
            ],
            // Já utilizado.
            'K7M2PQ' => [
                'created_by' => $davi->id,
                'used_by' => $afonso->id,
                'used_at' => now()->subHours(5),
                'created_at' => now()->subDay(),
                'expires_at' => now()->addHours($ttl - 24),
            ],
            // Expirado e nunca usado.
            'ZZ00AA' => [
                'created_by' => $furigo->id,
                'created_at' => now()->subDays(3),
                'expires_at' => now()->subDay(),
            ],
        ];

        // unguarded: created_at não está no #[Fillable] e precisamos simular códigos antigos.
        CoordinatorAuthorizationCode::unguarded(function () use ($codes) {
            foreach ($codes as $code => $attributes) {
                CoordinatorAuthorizationCode::firstOrCreate(['code' => $code], $attributes);
            }
        });
    }
}