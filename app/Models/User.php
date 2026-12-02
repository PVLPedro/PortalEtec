<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'identifier', 'email', 'role', 'password', 'initial_password', 'first_access_status'])]
#[Hidden(['password', 'remember_token', 'initial_password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function tag(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->identifier !== null ? "{$this->name}#{$this->identifier}" : (string) $this->name,
        );
    }

    protected function formattedIdentifier(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->identifier !== null ? '#'.$this->identifier : null,
        );
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function student(): HasOne
    {
        return $this->hasOne(UserStudent::class);
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(UserTeacher::class);
    }

    public function coordinator(): HasOne
    {
        return $this->hasOne(UserCoordinator::class);
    }

    public function trustedDevices(): HasMany
    {
        return $this->hasMany(TrustedDevice::class);
    }

    public function etecs(): BelongsToMany
    {
        return $this->belongsToMany(Etec::class, 'etec_user')
            ->withPivot('rm', 'role')
            ->withTimestamps();
    }

    public function schoolClasses(): BelongsToMany
    {
        return $this->belongsToMany(
            SchoolClass::class,
            'school_class_teacher',
            'teacher_id',
            'school_class_id',
        )
            ->withPivot('discipline_id')
            ->withTimestamps();
    }

    public function currentSchoolClass(): ?SchoolClass
    {
        return $this->student?->schoolClass;
    }

    public function activeEtec(): ?Etec
    {
        $activeId = session('etec_ativa');

        if ($activeId && $this->etecs->contains($activeId)) {
            return $this->etecs->find($activeId);
        }

        return $this->etecs->first();
    }

    public function hasValidEmailDomain(): bool
    {
        if ($this->role === Role::Aluno) {
            return true;
        }

        $email = strtolower(trim((string) $this->email));

        // Temporário para demonstração/testes: liberar @gmail.com além de @cps.sp.gov.br.
        if (str_ends_with($email, '@gmail.com')) {
            return true;
        }

        return match ($this->role) {
            Role::Professor, Role::Coordenador => str_ends_with($email, '@cps.sp.gov.br'),
            default => false,
        };
    }

    public function isStudent(): bool
    {
        return $this->role === Role::Aluno;
    }

    public function isTeacher(): bool
    {
        return $this->role === Role::Professor;
    }

    public function isCoordinator(): bool
    {
        return $this->role === Role::Coordenador;
    }

    public function homeRoute(bool $absolute = false): string
    {
        return $this->isStudent()
            ? route('dashboard', absolute: $absolute)
            : route('school-classes.index', absolute: $absolute);
    }
}
