<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TableSyncService
{
    public function ensureTableExists(string $table): void
    {
        if (!Schema::hasTable($table)) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->timestamps();
            });
        }
    }

    public function ensureColumns(string $table, array $columnsMeta): void
    {
        $toAdd = [];
        foreach ($columnsMeta as $col => $meta) {
            if (!Schema::hasColumn($table, $col)) {
                $toAdd[$col] = $meta;
            }
        }
        if (!$toAdd) return;
        Schema::table($table, function (Blueprint $t) use ($toAdd) {
            foreach ($toAdd as $col => $meta) {
                [$base, $precision, $scale] = $this->parseType($meta['type'] ?? 'string');
                $colDef = match ($base) {
                    'int' => $t->integer($col),
                    'decimal' => $t->decimal($col, $precision ?? 10, $scale ?? 2),
                    'date' => $t->date($col),
                    'datetime' => $t->dateTime($col),
                    'bool' => $t->boolean($col),
                    'json' => $t->json($col),
                    default => $t->string($col),
                };
                if (($meta['nullable'] ?? true) === true) $colDef->nullable();
                if (array_key_exists('default', $meta) && $meta['default'] !== null) {
                    $colDef->default($meta['default']);
                }
            }
        });
    }

    public function ensureUniqueIndex(string $table, array $columns): void
    {
        if (!$columns) return;
        $indexes = DB::select("SHOW INDEX FROM `{$table}`");
        $existing = [];
        foreach ($indexes as $idx) {
            $existing[$idx->Key_name]['unique'] = ($idx->Non_unique == 0);
            $existing[$idx->Key_name]['cols'][$idx->Seq_in_index] = $idx->Column_name;
        }
        $target = array_values($columns);
        sort($target);
        foreach ($existing as $meta) {
            if (!($meta['unique'] ?? false)) continue;
            $cols = $meta['cols'] ?? [];
            ksort($cols);
            $arr = array_values($cols);
            sort($arr);
            if ($arr === $target) return;
        }
        $name = 'uniq_' . substr(md5($table . ':' . implode('|', $columns)), 0, 16);
        Schema::table($table, function (Blueprint $t) use ($columns, $name) {
            $t->unique($columns, $name);
        });
    }

    public function upsertRows(string $table, array $rows, array $uniqueBy, array $updateColumns = []): void
    {
        if (!$rows) return;
        if (!$updateColumns) $updateColumns = array_values(array_diff(array_keys($rows[0]), $uniqueBy));
        DB::table($table)->upsert($rows, $uniqueBy, $updateColumns);
    }

    public function applyTypeCast(array $row, array $typeMap): array
    {
        foreach ($typeMap as $col => $type) {
            $val = $row[$col] ?? null;
            if ($val === '' || $val === null) {
                $row[$col] = null;
                continue;
            }
            [$base, , $scale] = $this->parseType($type);
            $row[$col] = match ($base) {
                'int' => (int)$val,
                'decimal' => number_format((float)$val, $scale ?? 2, '.', ''),
                'date' => date('Y-m-d', strtotime((string)$val)),
                'datetime' => date('Y-m-d H:i:s', strtotime((string)$val)),
                'bool' => in_array(strtolower((string)$val), ['1', 'true', 'yes', 'y'], true),
                'json' => is_string($val) ? $val : json_encode($val),
                default => (string)$val,
            };
        }
        return $row;
    }

    private function parseType(string $type): array
    {
        if (str_contains($type, ':')) {
            [$base, $params] = explode(':', $type, 2);
            $parts = explode(',', $params);
            return [$base, isset($parts[0]) ? (int)$parts[0] : null, isset($parts[1]) ? (int)$parts[1] : null];
        }
        return [$type, null, null];
    }
}
