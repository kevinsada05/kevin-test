<?php

namespace App\Console\Commands;

use App\Services\GoogleSheetsService;
use App\Services\TableSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncSheets extends Command
{
    protected $signature = 'sheets:sync {--source_id=} {--preview}';
    protected $description = 'Reads Google Sheets and writes to db tables';

    public function handle(GoogleSheetsService $sheets, TableSyncService $sync): int
    {
        $this->info('-------> Command start <-------');

        $sources = DB::table('sheet_sources')
            ->when($this->option('source_id'), fn ($q) => $q->where('id', $this->option('source_id')))
            ->get();

        if ($sources->isEmpty()) {
            $this->warn('No sheet sources found.');
            return self::FAILURE;
        }

        foreach ($sources as $source) {
            $this->info("Source: {$source->name} ({$source->spreadsheet_id})");

            $tabs = DB::table('sheet_tabs')->where('sheet_source_id', $source->id)->get();
            foreach ($tabs as $tab) {
                $this->line("  Tab: {$tab->tab_title}");

                $rows = $sheets->fetchRows($source->spreadsheet_id, $tab->tab_title, $tab->range, $tab->header_row);
                $this->line("    Rows fetched: " . count($rows));

                $mappings = DB::table('sheet_mappings')->where('sheet_tab_id', $tab->id)->get();
                foreach ($mappings as $mapping) {
                    $destinationTable = $mapping->destination_table;
                    $this->line("    Mapping to table: {$destinationTable}");

                    $columnMaps = DB::table('sheet_column_maps')->where('sheet_mapping_id', $mapping->id)->get();

                    $typeMap = [];
                    $columnsMeta = [];
                    foreach ($columnMaps as $map) {
                        $typeMap[$map->dest_column] = $map->type;
                        $columnsMeta[$map->dest_column] = [
                            'type' => $map->type,
                            'nullable' => (bool) $map->nullable,
                            'default' => $map->default_value,
                        ];
                    }

                    $sync->ensureTableExists($destinationTable);
                    $sync->ensureColumns($destinationTable, $columnsMeta);

                    $uniqueKeys = json_decode($mapping->upsert_on ?? '[]', true) ?: [];
                    if ($uniqueKeys) {
                        $sync->ensureUniqueIndex($destinationTable, $uniqueKeys);
                    }

                    $defaults = json_decode($mapping->defaults ?? '{}', true) ?: [];
                    $transforms = json_decode($mapping->transforms ?? '{}', true) ?: [];

                    $writeRows = [];
                    foreach ($rows as $sheetRow) {
                        $destRow = [];
                        foreach ($columnMaps as $map) {
                            $value = $sheetRow[$map->source_header] ?? null;
                            if ($value === '' || $value === null) {
                                $value = $map->default_value ?? ($defaults[$map->dest_column] ?? null);
                            }
                            $destRow[$map->dest_column] = $value;
                        }
                        $destRow = $sync->applyTypeCast($destRow, $typeMap);
                        foreach ($transforms as $col => $func) {
                            if (isset($destRow[$col]) && function_exists($func)) {
                                $destRow[$col] = $func($destRow[$col]);
                            }
                        }
                        $writeRows[] = $destRow;
                    }

                    if ($this->option('preview')) {
                        $this->comment("    [preview] would insert " . count($writeRows) . " rows");
                    } elseif ($writeRows) {
                        $sync->upsertRows($destinationTable, $writeRows, $uniqueKeys);
                        $this->info("    Inserted/updated " . count($writeRows) . " rows into {$destinationTable}");
                    }
                }
            }
        }

        $this->info('-------> Command finish <-------');
        return self::SUCCESS;
    }
}
