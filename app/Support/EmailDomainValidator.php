<?php

namespace App\Support;

use App\Enums\Role;

class EmailDomainValidator
{
    public static function isValid(string $email, Role $role): bool
    {
        $email = strtolower(trim($email));

        // Temporário para demonstração/testes: liberar @gmail.com além dos domínios institucionais.
        if (str_ends_with($email, '@gmail.com')) {
            return true;
        }

        return match ($role) {
            Role::Aluno => str_ends_with($email, '@aluno.cps.sp.gov.br'),
            Role::Professor, Role::Coordenador => str_ends_with($email, '@cps.sp.gov.br'),
        };
    }
}
