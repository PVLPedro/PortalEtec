<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityStatus;
use App\Models\ActivityStudent;
use App\Models\ActivityStudentFile;
use App\Models\SchoolClass;
use App\Models\UserStudent;
use App\Support\ClassAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivitySubmissionController extends Controller
{
    private const MAX_FILES = 10;

    private const MAX_FILE_KB = 20480;

    private const MIMES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,odp,txt,csv,md,zip,rar,7z,png,jpg,jpeg,gif,webp,mp3,mp4';

    public function submit(
        Request $request,
        SchoolClass $schoolClass,
        Activity $activity,
    ): RedirectResponse {
        $this->ensureBelongs($schoolClass, $activity);

        $user = $request->user();
        abort_unless($user->isStudent() && $user->student, 403);
        abort_unless(ClassAccess::canViewActivity($user, $activity), 403);
        abort_if($activity->isMaterial(), 404);

        $student = $user->student;

        $existing = ActivityStudent::with('status', 'files')
            ->where('activity_id', $activity->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing?->status?->description === 'Corrigida') {
            return redirect()
                ->route('class.activities.show', [$schoolClass, $activity, 'secao' => 'submissionsSection'])
                ->with('status', 'Esta atividade já foi corrigida e não pode ser alterada.');
        }

        $validated = $request->validate([
            'submission_text' => ['nullable', 'string', 'max:5000'],
            'files' => ['nullable', 'array', 'max:' . self::MAX_FILES],
            'files.*' => ['file', 'max:' . self::MAX_FILE_KB, 'mimes:' . self::MIMES],
            'remove_files' => ['nullable', 'array'],
            'remove_files.*' => ['integer'],
        ]);

        $newFiles = $request->file('files', []);
        $removeIds = $existing
            ? $existing->files()
                ->whereIn('id', array_filter((array) $request->input('remove_files', [])))
                ->pluck('id')
            : collect();

        $remainingFiles = ($existing ? $existing->files->count() : 0) - $removeIds->count() + count($newFiles);
        $text = trim((string) ($validated['submission_text'] ?? ''));

        if ($text === '' && $remainingFiles < 1) {
            throw ValidationException::withMessages([
                'files' => 'Envie pelo menos um arquivo ou escreva uma resposta para entregar a atividade.',
            ]);
        }

        if ($remainingFiles > self::MAX_FILES) {
            throw ValidationException::withMessages([
                'files' => 'Máximo de ' . self::MAX_FILES . ' arquivos por entrega.',
            ]);
        }

        $statusDescription = $activity->deadline && now()->gt($activity->deadline)
            ? 'Atrasada'
            : 'Entregue';
        $status = ActivityStatus::firstOrCreate(['description' => $statusDescription]);

        $removedPaths = $existing
            ? $existing->files()->whereIn('id', $removeIds)->pluck('path')->all()
            : [];
        $stored = [];

        try {
            DB::transaction(function () use (
                $activity,
                $student,
                $status,
                $text,
                $removeIds,
                $newFiles,
                &$stored,
            ) {
                $submission = ActivityStudent::updateOrCreate(
                    [
                        'activity_id' => $activity->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'activity_status_id' => $status->id,
                        'posted' => now(),
                        'submission_text' => $text !== '' ? $text : null,
                    ],
                );

                if ($removeIds->isNotEmpty()) {
                    $submission->files()->whereIn('id', $removeIds)->delete();
                }

                foreach ($newFiles as $file) {
                    $path = $file->store(
                        "submissions/{$activity->id}/{$student->id}",
                        ActivityStudentFile::DISK,
                    );
                    $stored[] = $path;

                    $submission->files()->create([
                        'original_name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'mime' => $file->getClientMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
            });
        } catch (\Throwable $e) {
            Storage::disk(ActivityStudentFile::DISK)->delete($stored);

            throw $e;
        }

        if ($removedPaths) {
            Storage::disk(ActivityStudentFile::DISK)->delete($removedPaths);
        }

        return redirect()
            ->route('class.activities.show', [$schoolClass, $activity, 'secao' => 'submissionsSection'])
            ->with('status', 'Atividade entregue com sucesso!');
    }

    public function grade(
        Request $request,
        SchoolClass $schoolClass,
        Activity $activity,
        UserStudent $student,
    ): RedirectResponse {
        $this->ensureBelongs($schoolClass, $activity);
        abort_unless((int) $student->school_class_id === (int) $schoolClass->id, 404);
        abort_if($activity->isMaterial(), 404);

        $canManage = ClassAccess::manageableClassDisciplines($request->user(), $schoolClass)
            ->contains('id', $activity->school_class_discipline_id);
        abort_unless($canManage, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:Pendente,Entregue,Atrasada,Corrigida'],
            'grade' => ['nullable', 'string', 'max:20'],
            'teacher_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $status = ActivityStatus::firstOrCreate(['description' => $validated['status']]);

        ActivityStudent::updateOrCreate(
            [
                'activity_id' => $activity->id,
                'student_id' => $student->id,
            ],
            [
                'activity_status_id' => $status->id,
                'grade' => filled($validated['grade'] ?? null) ? trim($validated['grade']) : null,
                'teacher_feedback' => filled($validated['teacher_feedback'] ?? null)
                    ? trim($validated['teacher_feedback'])
                    : null,
            ],
        );

        return redirect()
            ->route('class.activities.show', [$schoolClass, $activity, 'secao' => 'submissionsSection'])
            ->with('status', 'Avaliação salva!');
    }

    public function downloadFile(Request $request, ActivityStudentFile $file): StreamedResponse
    {
        $this->authorizeFileAccess($request, $file);
        abort_unless(Storage::disk(ActivityStudentFile::DISK)->exists($file->path), 404);

        return Storage::disk(ActivityStudentFile::DISK)->download($file->path, $file->original_name);
    }

    public function previewFile(Request $request, ActivityStudentFile $file): StreamedResponse
    {
        $this->authorizeFileAccess($request, $file);
        abort_unless($file->isPreviewable(), 404);
        abort_unless(Storage::disk(ActivityStudentFile::DISK)->exists($file->path), 404);

        $contentType = $file->isPdf()
            ? 'application/pdf'
            : ($file->mime ?: 'application/octet-stream');

        return Storage::disk(ActivityStudentFile::DISK)->response($file->path, $file->original_name, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'inline; filename="' . addslashes($file->original_name) . '"',
        ]);
    }

    private function authorizeFileAccess(Request $request, ActivityStudentFile $file): void
    {
        $file->loadMissing('activityStudent.activity.schoolClassDiscipline.schoolClass', 'activityStudent.student');

        $submission = $file->activityStudent;
        $activity = $submission->activity;
        $schoolClass = $activity->schoolClassDiscipline->schoolClass;
        $user = $request->user();

        $isOwner = $user->isStudent() && (int) $user->student?->id === (int) $submission->student_id;
        $canManage = ClassAccess::manageableClassDisciplines($user, $schoolClass)
            ->contains('id', $activity->school_class_discipline_id);

        abort_unless($isOwner || $canManage, 403);
    }

    private function ensureBelongs(SchoolClass $schoolClass, Activity $activity): void
    {
        $activity->loadMissing('schoolClassDiscipline');

        abort_unless(
            (int) $activity->schoolClassDiscipline->school_class_id === (int) $schoolClass->id,
            404,
        );
    }
}
