<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Activity;
use App\Models\ActivityFile;
use App\Models\ActivityStatus;
use App\Models\ActivityStudent;
use App\Models\ActivityStudentFile;
use App\Models\Color;
use App\Models\Comment;
use App\Models\Course;
use App\Models\Discipline;
use App\Models\Etec;
use App\Models\Grade;
use App\Models\Icon;
use App\Models\SchoolClass;
use App\Models\SchoolClassDiscipline;
use App\Models\Shift;
use App\Models\User;
use App\Models\UserStudent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalChangesTest extends TestCase
{
    use RefreshDatabase;

    private function seedBaseContext(): array
    {
        $etec = Etec::create(['name' => 'Etec Teste', 'code' => '001']);
        $icon = Icon::create(['code' => 'book', 'name' => 'Book']);
        $color = Color::create(['code' => 'dark-blue', 'name' => 'Azul']);
        $course = Course::create(['name' => 'DS', 'icon_id' => $icon->id]);
        $grade = Grade::create(['name' => '1º']);
        $shift = Shift::create(['name' => 'Manhã']);

        $schoolClass = SchoolClass::create([
            'etec_id' => $etec->id,
            'course_id' => $course->id,
            'grade_id' => $grade->id,
            'shift_id' => $shift->id,
            'color_id' => $color->id,
        ]);

        $coordinator = User::factory()->create([
            'role' => Role::Coordenador,
            'email' => 'coord@cps.sp.gov.br',
            'email_verified_at' => now(),
        ]);
        $coordinator->etecs()->attach($etec->id, ['role' => Role::Coordenador->value]);

        $teacher = User::factory()->create([
            'name' => 'Prof. Silva',
            'role' => Role::Professor,
            'email' => 'silva@cps.sp.gov.br',
            'email_verified_at' => now(),
        ]);
        $teacher->etecs()->attach($etec->id, ['role' => Role::Professor->value]);

        $studentUser = User::factory()->create([
            'name' => 'Aluno João',
            'role' => Role::Aluno,
            'email' => 'joao@aluno.cps.sp.gov.br',
            'email_verified_at' => now(),
        ]);
        $studentUser->etecs()->attach($etec->id, ['role' => Role::Aluno->value, 'rm' => '12345']);
        $student = UserStudent::create([
            'user_id' => $studentUser->id,
            'school_class_id' => $schoolClass->id,
            'rm' => 12345,
        ]);

        $d1 = Discipline::create(['name' => 'Matemática', 'icon_id' => $icon->id]);
        $d2 = Discipline::create(['name' => 'Português', 'icon_id' => $icon->id]);

        $scd1 = SchoolClassDiscipline::create([
            'school_class_id' => $schoolClass->id,
            'discipline_id' => $d1->id,
            'color_id' => $color->id,
        ]);
        SchoolClassDiscipline::create([
            'school_class_id' => $schoolClass->id,
            'discipline_id' => $d2->id,
            'color_id' => $color->id,
        ]);

        DB::table('school_class_teacher')->insert([
            [
                'school_class_id' => $schoolClass->id,
                'teacher_id' => $teacher->id,
                'discipline_id' => $d1->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_class_id' => $schoolClass->id,
                'teacher_id' => $teacher->id,
                'discipline_id' => $d2->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $activity = Activity::create([
            'school_class_discipline_id' => $scd1->id,
            'author_id' => $teacher->id,
            'title' => 'Atividade 1',
            'description' => 'Descrição teste',
            'deadline' => now()->addDays(5),
            'comments_enabled' => true,
        ]);

        return compact('etec', 'schoolClass', 'coordinator', 'teacher', 'studentUser', 'student', 'activity');
    }

    public function test_account_edit_views_do_not_allow_name_or_email_changes(): void
    {
        $this->withoutVite();
        $ctx = $this->seedBaseContext();

        // Profile edit for coordinator only shows password update (no name/email inputs)
        $response = $this->actingAs($ctx['coordinator'])->get(route('profile.edit'));
        $response->assertOk();
        $response->assertDontSee('name="name"', false);
        $response->assertDontSee('name="email"', false);
        $response->assertSee('name="password"', false);

        // User edit by coordinator does not render editable name/email inputs and ignores them on PUT
        $editResponse = $this->actingAs($ctx['coordinator'])->get(route('users.edit', $ctx['teacher']));
        $editResponse->assertOk();
        $editResponse->assertDontSee('name="name"', false);
        $editResponse->assertDontSee('name="email"', false);
        $editResponse->assertSee('name="password"', false);

        $originalName = $ctx['teacher']->name;
        $originalEmail = $ctx['teacher']->email;

        $this->actingAs($ctx['coordinator'])
            ->put(route('users.update', $ctx['teacher']), [
                'name' => 'Nome Hackeado',
                'email' => 'hack@cps.sp.gov.br',
                'password' => 'NovaSenha@123',
                'password_confirmation' => 'NovaSenha@123',
            ])
            ->assertRedirect(route('users.index'));

        $ctx['teacher']->refresh();
        $this->assertSame($originalName, $ctx['teacher']->name);
        $this->assertSame($originalEmail, $ctx['teacher']->email);
        $this->assertTrue(Hash::check('NovaSenha@123', $ctx['teacher']->password));
    }

    public function test_teacher_in_multiple_disciplines_is_counted_once_in_class_members(): void
    {
        $this->withoutVite();
        $ctx = $this->seedBaseContext();

        // 1 unique teacher + 1 student = 2 membros (not 3!)
        $response = $this->actingAs($ctx['coordinator'])
            ->get(route('school-class.show', $ctx['schoolClass']));

        $response->assertOk();
        $response->assertSee('2 membros');
        $this->assertSame(2, substr_count($response->getContent(), 'silva@cps.sp.gov.br'));
    }

    public function test_comments_system_works_and_respects_permissions(): void
    {
        $this->withoutVite();
        $ctx = $this->seedBaseContext();

        // Student posts a comment
        $this->actingAs($ctx['studentUser'])
            ->post(route('class.activities.comments.store', [$ctx['schoolClass'], $ctx['activity']]), [
                'body' => 'Dúvida sobre a questão 1.',
            ])
            ->assertRedirect();

        $comment = Comment::first();
        $this->assertNotNull($comment);
        $this->assertSame('Dúvida sobre a questão 1.', $comment->body);

        // Another student cannot delete it
        $otherStudent = User::factory()->create(['role' => Role::Aluno, 'email_verified_at' => now()]);
        $otherStudent->etecs()->attach($ctx['etec']->id, ['role' => Role::Aluno->value, 'rm' => '99999']);
        UserStudent::create([
            'user_id' => $otherStudent->id,
            'school_class_id' => $ctx['schoolClass']->id,
            'rm' => 99999,
        ]);

        $this->actingAs($otherStudent)
            ->delete(route('class.activities.comments.destroy', [$ctx['schoolClass'], $ctx['activity'], $comment]))
            ->assertForbidden();

        // Author can delete it
        $this->actingAs($ctx['studentUser'])
            ->delete(route('class.activities.comments.destroy', [$ctx['schoolClass'], $ctx['activity'], $comment]))
            ->assertRedirect();

        $this->assertDatabaseCount('comments', 0);

        // Disabled comments block posting
        $ctx['activity']->update(['comments_enabled' => false]);
        $this->actingAs($ctx['studentUser'])
            ->post(route('class.activities.comments.store', [$ctx['schoolClass'], $ctx['activity']]), [
                'body' => 'Tentativa',
            ])
            ->assertForbidden();
    }

    public function test_activity_submission_and_grading_and_native_pdf_reader(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $ctx = $this->seedBaseContext();

        // Activity PDF preview
        $pdf = UploadedFile::fake()->create('enunciado.pdf', 100, 'application/pdf');
        $actPath = $pdf->store("activities/{$ctx['activity']->id}", ActivityFile::DISK);
        $actFile = ActivityFile::create([
            'activity_id' => $ctx['activity']->id,
            'original_name' => 'enunciado.pdf',
            'path' => $actPath,
            'mime' => 'application/pdf',
            'size' => 1024,
        ]);

        $previewRes = $this->actingAs($ctx['studentUser'])
            ->get(route('class.activities.files.preview', $actFile));
        $previewRes->assertOk();
        $previewRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline;', $previewRes->headers->get('Content-Disposition'));

        // Activity Image preview
        $img = UploadedFile::fake()->create('diagrama.png', 100, 'image/png');
        $imgPath = $img->store("activities/{$ctx['activity']->id}", ActivityFile::DISK);
        $imgFile = ActivityFile::create([
            'activity_id' => $ctx['activity']->id,
            'original_name' => 'diagrama.png',
            'path' => $imgPath,
            'mime' => 'image/png',
            'size' => 2048,
        ]);

        $imgPreviewRes = $this->actingAs($ctx['studentUser'])
            ->get(route('class.activities.files.preview', $imgFile));
        $imgPreviewRes->assertOk();
        $imgPreviewRes->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('inline;', $imgPreviewRes->headers->get('Content-Disposition'));

        // Student submits activity with text + PDF
        $subPdf = UploadedFile::fake()->create('resposta.pdf', 150, 'application/pdf');
        $this->actingAs($ctx['studentUser'])
            ->post(route('class.activities.submit', [$ctx['schoolClass'], $ctx['activity']]), [
                'submission_text' => 'Segue minha resolução.',
                'files' => [$subPdf],
            ])
            ->assertRedirect();

        $submission = ActivityStudent::with(['status', 'files'])
            ->where('activity_id', $ctx['activity']->id)
            ->where('student_id', $ctx['student']->id)
            ->first();

        $this->assertNotNull($submission);
        $this->assertSame('Entregue', $submission->status->description);
        $this->assertSame('Segue minha resolução.', $submission->submission_text);
        $this->assertCount(1, $submission->files);

        // Teacher can preview student's PDF
        $subFile = $submission->files->first();
        $this->actingAs($ctx['teacher'])
            ->get(route('class.activities.submissions.files.preview', $subFile))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Teacher grades submission
        $this->actingAs($ctx['teacher'])
            ->put(route('class.activities.submissions.grade', [$ctx['schoolClass'], $ctx['activity'], $ctx['student']]), [
                'status' => 'Corrigida',
                'grade' => 'MB',
                'teacher_feedback' => 'Excelente trabalho!',
            ])
            ->assertRedirect();

        $submission->refresh();
        $this->assertSame('Corrigida', $submission->status->description);
        $this->assertSame('MB', $submission->grade);
        $this->assertSame('Excelente trabalho!', $submission->teacher_feedback);
    }

    public function test_gmail_is_temporarily_accepted_for_all_roles(): void
    {
        $this->assertTrue(\App\Support\EmailDomainValidator::isValid('demo@gmail.com', Role::Aluno));
        $this->assertTrue(\App\Support\EmailDomainValidator::isValid('demo@gmail.com', Role::Professor));
        $this->assertTrue(\App\Support\EmailDomainValidator::isValid('demo@gmail.com', Role::Coordenador));
        $this->assertFalse(\App\Support\EmailDomainValidator::isValid('demo@hotmail.com', Role::Coordenador));

        $coord = User::factory()->make(['role' => Role::Coordenador, 'email' => 'demo@gmail.com']);
        $prof = User::factory()->make(['role' => Role::Professor, 'email' => 'demo@gmail.com']);

        $this->assertTrue($coord->hasValidEmailDomain());
        $this->assertTrue($prof->hasValidEmailDomain());
    }
}
