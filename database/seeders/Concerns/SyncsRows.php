<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\DB;

trait SyncsRows
{
    /**
     * Sincroniza uma tabela de referência sem gerar duplicidade:
     * insere as linhas novas e atualiza só as que mudaram, usando
     * $key como identificador natural (code, initialism, id...).
     * Pode ser executado quantas vezes for preciso.
     */
    protected function syncRows(string $table, string $key, array $rows, bool $timestamps = true): void
    {
        $now = now();

        DB::transaction(function () use ($table, $key, $rows, $timestamps, $now) {
            $current = DB::table($table)->get()->keyBy($key);
            $toInsert = [];

            foreach ($rows as $row) {
                $existing = $current->get($row[$key]);

                if ($existing === null) {
                    $toInsert[] = $timestamps
                        ? $row + ['created_at' => $now, 'updated_at' => $now]
                        : $row;

                    continue;
                }

                $changes = collect($row)
                    ->except($key)
                    ->filter(fn ($value, $column) => (string) $existing->{$column} !== (string) $value)
                    ->all();

                if ($changes === []) {
                    continue;
                }

                if ($timestamps) {
                    $changes['updated_at'] = $now;
                }

                DB::table($table)->where($key, $row[$key])->update($changes);
            }

            foreach (array_chunk($toInsert, 100) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        });
    }
}
