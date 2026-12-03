<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Support\StudentDashboardData;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $activeEtec = $user->activeEtec();

        return match ($user->role) {
            Role::Aluno => view('aluno.dashboard', [
                'activeEtec' => $activeEtec,
                'dashboard' => StudentDashboardData::for($user, $request),
            ]),
            Role::Professor => view('professor.dashboard', [
                'activeEtec' => $activeEtec,
                'schoolClasses' => $activeEtec?->schoolClasses ?? collect(),
            ]),
            Role::Coordenador => view('coordenador.dashboard', [
                'activeEtec' => $activeEtec,
                'schoolClasses' => $activeEtec?->schoolClasses ?? collect(),
            ]),
        };
    }
}
