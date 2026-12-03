<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Dados da visão geral do aluno.
 *
 * Reaproveita o ClassContentData (as mesmas regras de visibilidade da tela da turma,
 * como o filtro por lado) e só agrega o que o dashboard precisa.
 */
class StudentDashboardData
{
    /** Atividade/material postado dentro dessa janela conta como "atualização" da disciplina. */
    public const UPDATE_WINDOW_DAYS = 7;

    public static function for(User $user, Request $request): array
    {
        $schoolClass = $user->currentSchoolClass();

        if (! $schoolClass) {
            return ['schoolClass' => null];
        }

        $schoolClass->loadMissing(['course', 'grade', 'shift', 'color', 'icon']);

        $content = ClassContentData::for($user, $schoolClass, $request);
        $now = now();

        // Atividades (com prazo) e materiais (sem prazo) juntos, como na seção da turma.
        $items = collect($content['activities'])
            ->concat($content['materials'])
            ->unique('id')
            ->values();

        $assignments = $items->reject(fn ($item) => $item->isMaterial())->values();

        $available = $assignments
            ->filter(fn ($item) => $item->deadline->isFuture())
            ->sortBy('deadline')
            ->values();

        $expired = $assignments
            ->filter(fn ($item) => $item->deadline->isPast())
            ->sortByDesc('deadline')
            ->values();

        $latestActivity = $items
            ->sort(fn ($a, $b) => [$b->created_at, $b->id] <=> [$a->created_at, $a->id])
            ->first();

        $announcement = collect($content['announcements'])
            ->sort(fn ($a, $b) => [$b->created_at, $b->id] <=> [$a->created_at, $a->id])
            ->first();

        $updates = $items
            ->filter(
                fn ($item) => $item->created_at->gte($now->copy()->subDays(self::UPDATE_WINDOW_DAYS)),
            )
            ->countBy('school_class_discipline_id')
            ->all();

        $events = $assignments
            ->sortBy('deadline')
            ->map(
                fn ($item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'discipline' => $item->schoolClassDiscipline->discipline->name,
                    'date' => $item->deadline->format('Y-m-d'),
                    'day' => (int) $item->deadline->format('j'),
                    'time' => $item->deadline->format('H\hi'),
                    'url' => route('class.activities.show', [$schoolClass, $item]),
                ],
            )
            ->values()
            ->all();

        return [
            'schoolClass' => $schoolClass,
            'latestActivity' => $latestActivity,
            'nextActivity' => $available->first(),
            'available' => [
                'count' => $available->count(),
                'endingThisMonth' => $available->filter(fn ($i) => $i->deadline->lte($now->copy()->endOfMonth()))->count(),
                'nearest' => $available->first(),
            ],
            'expired' => [
                'count' => $expired->count(),
                'endedThisMonth' => $expired->filter(fn ($i) => $i->deadline->gte($now->copy()->startOfMonth()))->count(),
                'latest' => $expired->first(),
            ],
            'announcement' => $announcement,
            'events' => $events,
            'classDisciplines' => collect($content['classDisciplines']),
            'updates' => $updates,
        ];
    }
}
