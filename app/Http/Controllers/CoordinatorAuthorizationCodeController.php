<?php

namespace App\Http\Controllers;

use App\Models\CoordinatorAuthorizationCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CoordinatorAuthorizationCodeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->isCoordinator(), 403);

        $weeklyCount = CoordinatorAuthorizationCode::where('created_by', $user->id)
            ->where('created_at', '>=', now()->subWeek())
            ->count();

        $codes = CoordinatorAuthorizationCode::with('usedByUser')
            ->where('created_by', $user->id)
            ->latest()
            ->get();

        return view('coordinators.codes.index', [
            'codes' => $codes,
            'weeklyCount' => $weeklyCount,
            'weeklyLimit' => CoordinatorAuthorizationCode::WEEKLY_LIMIT,
            'remaining' => max(0, CoordinatorAuthorizationCode::WEEKLY_LIMIT - $weeklyCount),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isCoordinator(), 403);

        $created = DB::transaction(function () use ($user) {
            $weeklyCount = CoordinatorAuthorizationCode::where('created_by', $user->id)
                ->where('created_at', '>=', now()->subWeek())
                ->lockForUpdate()
                ->count();

            if ($weeklyCount >= CoordinatorAuthorizationCode::WEEKLY_LIMIT) {
                return null;
            }

            return CoordinatorAuthorizationCode::create([
                'code' => $this->generateUniqueCode(),
                'created_by' => $user->id,
                'expires_at' => now()->addHours(CoordinatorAuthorizationCode::EXPIRATION_HOURS),
            ]);
        });

        if (! $created) {
            return back()->withErrors([
                'code_generation' => 'Você atingiu o limite semanal de '.CoordinatorAuthorizationCode::WEEKLY_LIMIT.' códigos de autorização.',
            ]);
        }

        return back()->with('status', "Código {$created->code} gerado com sucesso! Válido por 48 horas.");
    }

    private function generateUniqueCode(): string
    {
        $alphabet = CoordinatorAuthorizationCode::ALPHABET;
        $maxIndex = strlen($alphabet) - 1;

        do {
            $code = '';

            for ($i = 0; $i < CoordinatorAuthorizationCode::LENGTH; $i++) {
                $code .= $alphabet[random_int(0, $maxIndex)];
            }
        } while (CoordinatorAuthorizationCode::where('code', $code)->exists());

        return $code;
    }
}
