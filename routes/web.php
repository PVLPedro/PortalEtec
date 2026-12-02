<?php

use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CoordinatorAuthorizationCodeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EtecContextController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\StudentBulkController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->to(Auth::user()->homeRoute());
    }

    return view('auth.select-role');
});

Route::middleware(['auth', 'account.ready'])->group(function () {
    Route::post('/trocar-etec', [EtecContextController::class, 'switch'])->name(
        'etec-context.switch',
    );

    Route::get('/visao-geral', [DashboardController::class, 'index'])
        ->middleware('role:aluno')
        ->name('dashboard');

    Route::get('/manter-sessao', fn () => response()->json(['token' => csrf_token()]))->name(
        'session.keep-alive',
    );

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/senha', [PasswordController::class, 'update'])->name('user-password.update');

    Route::get('/turmas', [SchoolClassController::class, 'index'])->name('school-classes.index');
    Route::get('/minha-turma', [SchoolClassController::class, 'mine'])
        ->middleware('role:aluno')
        ->name('school-class.mine');

    Route::middleware('role:coordenador,professor')->group(function () {
        Route::get('/turmas/criar', [SchoolClassController::class, 'create'])->name(
            'school-classes.create',
        );
        Route::post('/turmas', [SchoolClassController::class, 'store'])->name(
            'school-classes.store',
        );

        Route::get('/turmas/{schoolClass}/editar', [SchoolClassController::class, 'edit'])->name(
            'school-classes.edit',
        );
        Route::put('/turmas/{schoolClass}', [SchoolClassController::class, 'update'])->name(
            'school-classes.update',
        );
        Route::delete('/turmas/{schoolClass}', [SchoolClassController::class, 'destroy'])->name(
            'school-classes.destroy',
        );
        Route::delete('/turmas/{schoolClass}/usuarios/{user}', [
            SchoolClassController::class,
            'removeUser',
        ])->name('school-classes.remove-user');
        Route::patch('/turmas/{schoolClass}/usuarios/{user}/lado', [
            SchoolClassController::class,
            'updateSide',
        ])->name('school-classes.update-side');
    });

    Route::get('/turma/{schoolClass}', [SchoolClassController::class, 'show'])->name(
        'school-class.show',
    );

    Route::middleware('role:coordenador')->group(function () {
        Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/perfil', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::get('/usuarios', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/usuarios/filtrar', [UserManagementController::class, 'filtrar'])->name(
            'users.filtrar',
        );

        Route::get('/usuarios/alunos/criar', [StudentBulkController::class, 'create'])->name(
            'students.bulk.create',
        );
        Route::post('/usuarios/alunos', [StudentBulkController::class, 'store'])->name(
            'students.bulk.store',
        );
        Route::get('/usuarios/alunos/resultado/csv', [StudentBulkController::class, 'csv'])->name(
            'students.bulk.csv',
        );

        Route::get('/usuarios/{user}/editar', [UserManagementController::class, 'edit'])->name(
            'users.edit',
        );
        Route::put('/usuarios/{user}', [UserManagementController::class, 'update'])->name(
            'users.update',
        );
        Route::delete('/usuarios/{user}', [UserManagementController::class, 'destroy'])->name(
            'users.destroy',
        );
        Route::delete('/usuarios', [UserManagementController::class, 'destroyMultiple'])->name(
            'users.destroyMultiple',
        );
        Route::post('/usuarios/{user}/adicionar-turma', [
            UserManagementController::class,
            'addToClass',
        ])->name('users.add-to-class');

        Route::post('/usuarios/adicionar-turma', [
            UserManagementController::class,
            'addToClassMultiple',
        ])->name('users.add-to-classMultiple');

        Route::get('/coordenadores/codigos', [
            CoordinatorAuthorizationCodeController::class,
            'index',
        ])->name('coordinator-codes.index');
        Route::post('/coordenadores/codigos', [
            CoordinatorAuthorizationCodeController::class,
            'store',
        ])->name('coordinator-codes.store');
    });

    require __DIR__.'/class-content.php';
});

require __DIR__.'/auth.php';
