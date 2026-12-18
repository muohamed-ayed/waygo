<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class ImportSqliteData extends Command
{
    protected $signature = 'waygo:import-sqlite {--dry-run : Inspect the import without writing data}';

    protected $description = 'Safely copy WayGo business records from the configured SQLite database into MySQL';

    /** Copies the old SQLite data into the MySQL database. */
    public function handle(): int
    {
        if (config('database.default') !== 'mysql') {
            $this->error('The default database connection must be mysql. Check DB_CONNECTION in .env.');
            return self::FAILURE;
        }

        $sqlitePath = config('database.connections.sqlite.database');
        if (! is_string($sqlitePath) || $sqlitePath === '' || $sqlitePath === ':memory:' || ! is_file($sqlitePath)) {
            $this->error('The configured SQLITE_DATABASE file was not found. Check SQLITE_DATABASE in .env.');
            return self::FAILURE;
        }

        try {
            DB::connection('sqlite')->getPdo();
            DB::connection('mysql')->getPdo();
        } catch (Throwable $e) {
            $this->error('Could not connect to both databases: '.$e->getMessage());
            return self::FAILURE;
        }

        // Parent records must be copied before rides because rides reference users.
        $tables = ['users', 'platform_settings', 'rides'];
        $plan = [];

        foreach ($tables as $table) {
            if (! Schema::connection('sqlite')->hasTable($table)) {
                $this->error("SQLite table [{$table}] is missing.");
                return self::FAILURE;
            }
            if (! Schema::connection('mysql')->hasTable($table)) {
                $this->error("MySQL table [{$table}] is missing. Run the reviewed migrations first.");
                return self::FAILURE;
            }

            $sourceCount = DB::connection('sqlite')->table($table)->count();
            $targetCount = DB::connection('mysql')->table($table)->count();

            if ($targetCount > 0) {
                $this->error("MySQL table [{$table}] already contains {$targetCount} rows. Import stopped to prevent overwriting or duplicating data.");
                return self::FAILURE;
            }

            $sourceColumns = Schema::connection('sqlite')->getColumnListing($table);
            $targetColumns = Schema::connection('mysql')->getColumnListing($table);
            $missing = array_values(array_diff($sourceColumns, $targetColumns));

            if ($missing !== []) {
                $this->error("MySQL table [{$table}] is missing SQLite columns: ".implode(', ', $missing));
                return self::FAILURE;
            }

            $plan[$table] = ['count' => $sourceCount, 'columns' => $sourceColumns];
        }

        $this->table(
            ['Table', 'SQLite rows', 'MySQL rows before import'],
            collect($plan)->map(fn ($details, $table) => [$table, $details['count'], 0])->values()->all()
        );

        if ($this->option('dry-run')) {
            $this->info('Dry run complete. No data was changed.');
            return self::SUCCESS;
        }

        if (! $this->confirm('Import these records into the empty MySQL tables now? SQLite will remain unchanged.', false)) {
            $this->warn('Import cancelled. No data was changed.');
            return self::SUCCESS;
        }

        try {
            DB::connection('mysql')->transaction(function () use ($plan): void {
                foreach ($plan as $table => $details) {
                    $columns = $details['columns'];
                    DB::connection('sqlite')->table($table)->orderBy('id')->chunk(250, function ($rows) use ($table, $columns): void {
                        $batch = [];
                        foreach ($rows as $row) {
                            $record = [];
                            foreach ($columns as $column) {
                                $record[$column] = $row->{$column};
                            }
                            $batch[] = $record;
                        }
                        if ($batch !== []) {
                            DB::connection('mysql')->table($table)->insert($batch);
                        }
                    });
                }
            });
        } catch (Throwable $e) {
            report($e);
            $this->error('Import failed and the MySQL transaction was rolled back. Details: '.$e->getMessage());
            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Import completed successfully. SQLite was not modified.');
        foreach ($plan as $table => $details) {
            $actual = DB::connection('mysql')->table($table)->count();
            $this->line("{$table}: {$actual} rows imported");
        }

        return self::SUCCESS;
    }
}
