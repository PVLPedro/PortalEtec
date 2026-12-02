<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Comment;
use App\Models\SchoolClass;
use App\Support\ClassAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(
        Request $request,
        SchoolClass $schoolClass,
        Activity $activity,
    ): RedirectResponse {
        $activity->loadMissing('schoolClassDiscipline.schoolClass');

        abort_unless(
            (int) $activity->schoolClassDiscipline->school_class_id === (int) $schoolClass->id,
            404,
        );
        abort_unless(ClassAccess::canViewActivity($request->user(), $activity), 403);
        abort_unless($activity->comments_enabled, 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $activity->comments()->create([
            'user_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ]);

        return redirect()
            ->route('class.activities.show', [$schoolClass, $activity, 'secao' => 'commentsSection'])
            ->with('status', 'Comentário publicado!');
    }

    public function destroy(
        Request $request,
        SchoolClass $schoolClass,
        Activity $activity,
        Comment $comment,
    ): RedirectResponse {
        $activity->loadMissing('schoolClassDiscipline.schoolClass');

        abort_unless(
            (int) $activity->schoolClassDiscipline->school_class_id === (int) $schoolClass->id
                && (int) $comment->activity_id === (int) $activity->id,
            404,
        );

        $user = $request->user();
        $canManage = ClassAccess::manageableClassDisciplines($user, $schoolClass)
            ->contains('id', $activity->school_class_discipline_id);

        abort_unless((int) $comment->user_id === (int) $user->id || $canManage, 403);

        $comment->delete();

        return redirect()
            ->route('class.activities.show', [$schoolClass, $activity, 'secao' => 'commentsSection'])
            ->with('status', 'Comentário removido!');
    }
}
