<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\SyncsRows;

class ColorSeeder extends Seeder
{
    use SyncsRows;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $colors = [
            ['name' => 'Vermelho', 'code' => 'red'],
            ['name' => 'Laranja', 'code' => 'orange'],
            ['name' => 'Amarelo', 'code' => 'yellow'],
            ['name' => 'Lima', 'code' => 'lime'],
            ['name' => 'Verde', 'code' => 'green'],
            ['name' => 'Turquesa', 'code' => 'turquoise'],
            ['name' => 'Ciano', 'code' => 'cyan'],
            ['name' => 'Azul Claro', 'code' => 'light-blue'],
            ['name' => 'Azul Escuro', 'code' => 'dark-blue'],
            ['name' => 'Roxo', 'code' => 'purple'],
            ['name' => 'Magenta', 'code' => 'magenta'],
            ['name' => 'Rosa', 'code' => 'pink'],
            ['name' => 'Marrom', 'code' => 'brown'],
            ['name' => 'Cinza', 'code' => 'gray'],
        ];

        $this->syncRows('colors', 'code', $colors);
    }
}
