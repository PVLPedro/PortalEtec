<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\CoordinatorAuthorizationCode;
use App\Models\Etec;
use App\Models\User;
use Database\Seeders\EtecSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class CoordinatorAuthorizationCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function createVerifiedUser(Role $role, string $email, ?Etec $etec = null): User
    {
        $user = User::unguarded(
            fn () => User::create([
                'name' => 'USER TESTE',
                'identifier' => (string) random_int(1000, 9999),
                'email' => $email,
                'email_verified_at' => now(),
                'password' => 'StrongPass@123',
                'role' => $role,
                'first_access_status' => 'concluido',
            ]),
        );

        if ($etec) {
            $user->etecs()->attach($etec->id, ['role' => $role->value]);
        }

        return $user;
    }

    public function test_only_authenticated_coordinators_can_access_and_generate_codes(): void
    {
        $etec = Etec::create(['code' => 6, 'name' => 'Etec Teste']);
        $professor = $this->createVerifiedUser(Role::Professor, 'prof@cps.sp.gov.br', $etec);
        $coordinator = $this->createVerifiedUser(Role::Coordenador, 'coord@cps.sp.gov.br', $etec);

        $this->get(route('coordinator-codes.index'))->assertRedirect(route('login'));
        $this->post(route('coordinator-codes.store'))->assertRedirect(route('login'));

        $this->actingAs($professor)->get(route('coordinator-codes.index'))->assertForbidden();
        $this->actingAs($professor)->post(route('coordinator-codes.store'))->assertForbidden();

        $this->actingAs($coordinator)->get(route('coordinator-codes.index'))->assertOk();
        $this->actingAs($coordinator)->post(route('coordinator-codes.store'))->assertRedirect();

        $code = CoordinatorAuthorizationCode::first();
        $this->assertNotNull($code);
        $this->assertSame($coordinator->id, $code->created_by);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $code->code);
        $this->assertNull($code->used_at);
        $this->assertTrue($code->expires_at->between(now()->addHours(47), now()->addHours(49)));
    }

    public function test_coordinator_cannot_generate_more_than_10_codes_per_week(): void
    {
        $etec = Etec::create(['code' => 6, 'name' => 'Etec Teste']);
        $coord1 = $this->createVerifiedUser(Role::Coordenador, 'coord1@cps.sp.gov.br', $etec);
        $coord2 = $this->createVerifiedUser(Role::Coordenador, 'coord2@cps.sp.gov.br', $etec);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($coord1)
                ->post(route('coordinator-codes.store'))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(10, CoordinatorAuthorizationCode::where('created_by', $coord1->id)->count());

        $this->actingAs($coord1)
            ->post(route('coordinator-codes.store'))
            ->assertSessionHasErrors('code_generation');

        $this->assertSame(10, CoordinatorAuthorizationCode::where('created_by', $coord1->id)->count());

        // Outro coordenador possui seu próprio limite semanal independente
        $this->actingAs($coord2)
            ->post(route('coordinator-codes.store'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, CoordinatorAuthorizationCode::where('created_by', $coord2->id)->count());
    }

    public function test_coordinator_registration_requires_valid_unused_non_expired_code(): void
    {
        $etec = Etec::create(['code' => 6, 'name' => 'Etec Teste']);
        $issuer = $this->createVerifiedUser(Role::Coordenador, 'issuer@cps.sp.gov.br', $etec);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('coordinator_code');

        // Sem código
        $this->post(route('register'), [
            'email' => 'novo.coord@cps.sp.gov.br',
            'role' => Role::Coordenador->value,
            'etecs' => [$etec->id],
            'password' => 'StrongPass@123',
        ])->assertSessionHasErrors('coordinator_code');

        // Código expirado
        $expired = CoordinatorAuthorizationCode::create([
            'code' => 'EXP123',
            'created_by' => $issuer->id,
            'expires_at' => now()->subMinute(),
        ]);

        $this->post(route('register'), [
            'email' => 'novo.coord@cps.sp.gov.br',
            'role' => Role::Coordenador->value,
            'coordinator_code' => $expired->code,
            'etecs' => [$etec->id],
            'password' => 'StrongPass@123',
        ])->assertSessionHasErrors('coordinator_code');

        $this->assertDatabaseMissing('users', ['email' => 'novo.coord@cps.sp.gov.br']);

        // Código válido (aceita em minúsculas e normaliza)
        $valid = CoordinatorAuthorizationCode::create([
            'code' => 'VAL999',
            'created_by' => $issuer->id,
            'expires_at' => now()->addHours(48),
        ]);

        $this->post(route('register'), [
            'email' => 'novo.coord@cps.sp.gov.br',
            'role' => Role::Coordenador->value,
            'coordinator_code' => 'val999',
            'etecs' => [$etec->id],
            'password' => 'StrongPass@123',
        ])->assertRedirect(route('verification.notice'));

        $newUser = User::where('email', 'novo.coord@cps.sp.gov.br')->first();
        $this->assertNotNull($newUser);
        $this->assertSame(Role::Coordenador, $newUser->role);

        $valid->refresh();
        $this->assertNotNull($valid->used_at);
        $this->assertSame($newUser->id, $valid->used_by);

        // Reutilização do mesmo código deve falhar
        auth()->logout();

        $this->post(route('register'), [
            'email' => 'segundo.coord@cps.sp.gov.br',
            'role' => Role::Coordenador->value,
            'coordinator_code' => 'VAL999',
            'etecs' => [$etec->id],
            'password' => 'StrongPass@123',
        ])->assertSessionHasErrors('coordinator_code');

        $this->assertDatabaseMissing('users', ['email' => 'segundo.coord@cps.sp.gov.br']);
    }

    public function test_professor_registration_still_works_without_authorization_code(): void
    {
        $etec = Etec::create(['code' => 6, 'name' => 'Etec Teste']);

        $this->post(route('register'), [
            'email' => 'prof.novo@cps.sp.gov.br',
            'role' => Role::Professor->value,
            'etecs' => [$etec->id],
            'password' => 'StrongPass@123',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'prof.novo@cps.sp.gov.br',
            'role' => Role::Professor->value,
        ]);
    }

    public function test_coordinator_registration_rate_limits_after_10_attempts_per_ip(): void
    {
        $etec = Etec::create(['code' => 6, 'name' => 'Etec Teste']);
        $issuer = $this->createVerifiedUser(Role::Coordenador, 'issuer@cps.sp.gov.br', $etec);

        $valid = CoordinatorAuthorizationCode::create([
            'code' => 'GOOD01',
            'created_by' => $issuer->id,
            'expires_at' => now()->addHours(48),
        ]);

        RateLimiter::clear('coordinator-register:127.0.0.1');

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('register'), [
                'email' => "tentativa{$i}@cps.sp.gov.br",
                'role' => Role::Coordenador->value,
                'coordinator_code' => 'BAD000',
                'etecs' => [$etec->id],
                'password' => 'StrongPass@123',
            ])->assertSessionHasErrors('coordinator_code');
        }

        // 11ª tentativa no mesmo IP deve ser bloqueada mesmo com código válido
        $this->post(route('register'), [
            'email' => 'tentativa11@cps.sp.gov.br',
            'role' => Role::Coordenador->value,
            'coordinator_code' => $valid->code,
            'etecs' => [$etec->id],
            'password' => 'StrongPass@123',
        ])->assertSessionHasErrors('coordinator_code');

        $this->assertDatabaseMissing('users', ['email' => 'tentativa11@cps.sp.gov.br']);
        $this->assertNull($valid->fresh()->used_at);
    }

    public function test_user_seeder_creates_initial_coordinator_idempotently_and_allows_login_exception(): void
    {
        $this->seed(EtecSeeder::class);
        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $this->assertSame(1, User::where('email', 'portaletec.sp@gmail.com')->count());

        $admin = User::where('email', 'portaletec.sp@gmail.com')->firstOrFail();
        $this->assertSame(Role::Coordenador, $admin->role);
        $this->assertTrue($admin->hasValidEmailDomain());

        // Login com a exceção explícita funciona (coordenador vai para Turmas)
        $this->post(route('login'), [
            'email' => 'portaletec.sp@gmail.com',
            'password' => 'PortalEtec@2026#Admin',
        ])->assertRedirect(route('school-classes.index'));

        auth()->logout();

        // Outro e-mail pessoal gmail.com é bloqueado no login
        $otherGmail = $this->createVerifiedUser(Role::Coordenador, 'outro@gmail.com');
        $this->assertFalse($otherGmail->hasValidEmailDomain());

        $this->post(route('login'), [
            'email' => 'outro@gmail.com',
            'password' => 'StrongPass@123',
        ])->assertForbidden();
    }
}
