<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\SchoolClassDisciplineController;
use App\Models\Color;
use App\Models\Course;
use App\Models\Discipline;
use App\Models\Etec;
use App\Models\Grade;
use App\Models\Icon;
use App\Models\SchoolClass;
use App\Models\Shift;
use App\Models\Side;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClassAndDashboardRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function makeUser(Role $role, string $email, Etec $etec): User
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

        $user->etecs()->attach($etec->id, ['role' => $role->value]);

        return $user;
    }

    public function test_dashboard_is_only_for_students_and_login_redirects_teachers_and_coordinators_to_classes(): void
    {
        $etec = Etec::create(['code' => 6, 'name' => 'Etec Teste']);
        $student = $this->makeUser(Role::Aluno, 'aluno@aluno.cps.sp.gov.br', $etec);
        $teacher = $this->makeUser(Role::Professor, 'prof@cps.sp.gov.br', $etec);
        $coordinator = $this->makeUser(Role::Coordenador, 'coord@cps.sp.gov.br', $etec);

        $this->actingAs($student)->get(route('dashboard'))->assertOk();
        $this->actingAs($teacher)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($coordinator)->get(route('dashboard'))->assertForbidden();

        auth()->logout();

        $this->post(route('login'), [
            'email' => 'prof@cps.sp.gov.br',
            'password' => 'StrongPass@123',
        ])->assertRedirect(route('school-classes.index'));

        auth()->logout();

        $this->post(route('login'), [
            'email' => 'coord@cps.sp.gov.br',
            'password' => 'StrongPass@123',
        ])->assertRedirect(route('school-classes.index'));
    }

    public function test_coordinator_can_create_custom_course_discipline_and_assign_teacher_without_side(): void
    {
        $etec = Etec::create(['code' => 6, 'name' => 'Etec Teste']);
        $icon = Icon::create(['name' => 'code', 'code' => 'code']);
        $course = Course::create(['name' => 'Desenvolvimento de Sistemas', 'icon_id' => $icon->id]);
        $grade = Grade::create(['name' => '1º Ano']);
        $shift = Shift::create(['name' => 'Manhã']);
        $gray = Color::create(['name' => 'Cinza', 'code' => 'gray']);

        $schoolClass = SchoolClass::create([
            'name' => '1º DS',
            'etec_id' => $etec->id,
            'course_id' => $course->id,
            'grade_id' => $grade->id,
            'shift_id' => $shift->id,
            'color_id' => $gray->id,
            'icon_id' => $icon->id,
        ]);

        $coordinator = $this->makeUser(Role::Coordenador, 'coord@cps.sp.gov.br', $etec);
        $teacher = $this->makeUser(Role::Professor, 'prof@cps.sp.gov.br', $etec);

        $this->actingAs($coordinator)
            ->get(route('class.disciplines.create', $schoolClass))
            ->assertOk()
            ->assertSee('custom_discipline_name')
            ->assertDontSee('side_id');

        $this->actingAs($coordinator)
            ->post(route('class.disciplines.store', $schoolClass), [
                'discipline_id' => SchoolClassDisciplineController::CUSTOM_COURSE_OPTION,
                'custom_discipline_name' => 'Programação Web I',
                'teachers' => [
                    ['id' => $teacher->id],
                ],
            ])
            ->assertRedirect(route('school-class.show', [$schoolClass, 'secao' => 'disciplinas']));

        $discipline = Discipline::where('name', 'Programação Web I')->first();
        $this->assertNotNull($discipline);
        $this->assertSame($course->id, $discipline->course_id);

        $this->assertDatabaseHas('school_class_discipline', [
            'school_class_id' => $schoolClass->id,
            'discipline_id' => $discipline->id,
            'color_id' => $gray->id,
        ]);

        $pivot = DB::table('school_class_teacher')
            ->where('school_class_id', $schoolClass->id)
            ->where('discipline_id', $discipline->id)
            ->where('teacher_id', $teacher->id)
            ->first();

        $this->assertNotNull($pivot);
        $this->assertNull($pivot->side_id);

        // Professor escolhe o lado ao criar atividade
        $sideA = Side::create(['name' => 'A']);
        Side::create(['name' => 'B']);
        Side::create(['name' => 'Composto']);

        $classDisciplineId = DB::table('school_class_discipline')
            ->where('school_class_id', $schoolClass->id)
            ->where('discipline_id', $discipline->id)
            ->value('id');

        $this->actingAs($teacher)
            ->post(route('class.activities.store', $schoolClass), [
                'school_class_discipline_id' => $classDisciplineId,
                'title' => 'Atividade Lado A',
                'deadline' => now()->addDay()->format('Y-m-d\TH:i'),
                'side_id' => $sideA->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('activities', [
            'school_class_discipline_id' => $classDisciplineId,
            'title' => 'Atividade Lado A',
            'side_id' => $sideA->id,
        ]);
    }
}
