<?php

namespace Database\Seeders;

use App\Models\Discipline;
use Illuminate\Database\Seeder;

class DisciplineSeeder extends Seeder
{
    public function run(): void
    {
        $disciplines = [
            ['name' => 'Matemática', 'icon_id' => 25],
            ['name' => 'Língua Portuguesa', 'icon_id' => 26],
            ['name' => 'Física', 'icon_id' => 27],
            ['name' => 'Química', 'icon_id' => 28],
            ['name' => 'Biologia', 'icon_id' => 29],
            ['name' => 'Geografia', 'icon_id' => 30],
            ['name' => 'História', 'icon_id' => 31],
            ['name' => 'Filosofia', 'icon_id' => 32],
            ['name' => 'Sociologia', 'icon_id' => 33],
            ['name' => 'Arte', 'icon_id' => 34],
            ['name' => 'Língua Inglesa', 'icon_id' => 35],
            ['name' => 'Educação Física', 'icon_id' => 36],
        ];

        foreach ($disciplines as $discipline) {
            Discipline::updateOrCreate(
                ['name' => $discipline['name']],
                ['icon_id' => $discipline['icon_id']],
            );
        }
    }
}
