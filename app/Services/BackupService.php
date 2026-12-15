<?php

namespace App\Services;

use App\Models\BackupLog;
use App\Models\User;
use Illuminate\Database\Schema\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use JsonException;
use RuntimeException;

class BackupService
{
    private const ARCHIVE_FORMAT = 'gor-lebah-database-backup';

    private const ARCHIVE_VERSION = 1;

    private const JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

    public function createBackup(User $actor): BackupLog
    {
        $now = Carbon::now('Asia/Jakarta');
        $payload = $this->captureDatabase($now);
        $payloadJson = json_encode($payload, self::JSON_FLAGS);
        $content = json_encode([
            'checksum' => hash('sha256', $payloadJson),
            'payload' => $payload,
        ], self::JSON_FLAGS) . "\n";

        $filename = $this->uniqueFilename($now);
        $relativePath = "backups/{$filename}";

        if (! Storage::disk('local')->put($relativePath, $content)) {
            throw new RuntimeException('File backup gagal disimpan ke penyimpanan privat.');
        }

        $sizeBytes = strlen($content);

        return BackupLog::query()->create([
            'filename' => $filename,
            'format' => 'JSON',
            'file_path' => $relativePath,
            'size_bytes' => $sizeBytes,
            'size_label' => $this->formatSize($sizeBytes),
            'tables' => 'Seluruh Database',
            'created_by' => $actor->id,
            'created_by_name' => $actor->name,
            'status' => 'Berhasil',
        ]);
    }

    public function restoreBackup(UploadedFile $file, User $actor): BackupLog
    {
        $payload = $this->validateArchive($file);
        $restoreOrder = $this->tableRestoreOrder($payload['tables']);
        $safetyBackup = $this->createBackup($actor);
        $connection = DB::connection();
        $schema = $connection->getSchemaBuilder();

        if (! $schema->disableForeignKeyConstraints()) {
            throw ValidationException::withMessages([
                'backup_file' => 'Database tidak dapat menonaktifkan pemeriksaan relasi sementara untuk restore.',
            ]);
        }

        try {
            $connection->transaction(function () use ($payload, $restoreOrder): void {
                foreach (array_reverse($restoreOrder) as $table) {
                    DB::table($table)->delete();
                }

                foreach ($restoreOrder as $table) {
                    $tableData = $payload['tables'][$table];
                    $columns = $tableData['schema']['columns'];
                    $records = array_map(
                        fn (array $record): array => $this->decodeRecord($record, $columns),
                        $tableData['rows'],
                    );
                    $chunkSize = max(1, intdiv(900, max(1, count($columns))));

                    foreach (array_chunk($records, $chunkSize) as $recordChunk) {
                        DB::table($table)->insert($recordChunk);
                    }
                }
            });
        } finally {
            $schema->enableForeignKeyConstraints();
        }

        $creatorStillExists = User::query()->whereKey($actor->id)->exists();

        return BackupLog::query()->create([
            'filename' => $safetyBackup->filename,
            'format' => $safetyBackup->format,
            'file_path' => $safetyBackup->file_path,
            'size_bytes' => $safetyBackup->size_bytes,
            'size_label' => $safetyBackup->size_label,
            'tables' => 'Safety backup sebelum restore',
            'created_by' => $creatorStillExists ? $actor->id : null,
            'created_by_name' => $actor->name,
            'status' => 'Safety Restore',
        ]);
    }

    /**
     * @return array{
     *     format: string,
     *     version: int,
     *     exported_at: string,
     *     database: array{driver: string, name: string},
     *     tables: array<string, array{schema: array{columns: array<int, array<string, mixed>>, indexes: array<int, array<string, mixed>>, foreign_keys: array<int, array<string, mixed>>}, rows: array<int, array<string, mixed>>}>
     * }
     */
    private function captureDatabase(Carbon $now): array
    {
        $connection = DB::connection();
        $schema = $connection->getSchemaBuilder();
        $tableNames = $schema->getTableListing(null, false);
        sort($tableNames, SORT_STRING);
        $tables = [];

        foreach ($tableNames as $tableName) {
            $tableSchema = $this->tableSchema($schema, $tableName);
            $rows = [];

            foreach ($connection->table($tableName)->get() as $row) {
                $record = (array) $row;

                foreach ($tableSchema['columns'] as $column) {
                    if ($this->isBinaryType((string) $column['type_name']) && $record[$column['name']] !== null) {
                        $record[$column['name']] = [
                            '__gor_lebah_binary_base64' => base64_encode((string) $record[$column['name']]),
                        ];
                    }
                }

                $rows[] = $record;
            }

            $tables[$tableName] = [
                'schema' => $tableSchema,
                'rows' => $rows,
            ];
        }

        return [
            'format' => self::ARCHIVE_FORMAT,
            'version' => self::ARCHIVE_VERSION,
            'exported_at' => $now->toIso8601String(),
            'database' => [
                'driver' => $connection->getDriverName(),
                'name' => $connection->getDatabaseName(),
            ],
            'tables' => $tables,
        ];
    }

    /**
     * @return array{columns: array<int, array<string, mixed>>, indexes: array<int, array<string, mixed>>, foreign_keys: array<int, array<string, mixed>>}
     */
    private function tableSchema(Builder $schema, string $table): array
    {
        $columns = array_map(static fn (array $column): array => [
            'name' => $column['name'],
            'type' => $column['type'],
            'type_name' => $column['type_name'],
            'nullable' => $column['nullable'],
            'default' => $column['default'],
            'auto_increment' => $column['auto_increment'],
            'generation' => $column['generation'],
        ], $schema->getColumns($table));

        $indexes = array_map(static fn (array $index): array => [
            'name' => $index['name'],
            'columns' => $index['columns'],
            'type' => $index['type'],
            'unique' => $index['unique'],
            'primary' => $index['primary'],
        ], $schema->getIndexes($table));
        usort($indexes, static fn (array $left, array $right): int => strcmp((string) $left['name'], (string) $right['name']));

        $foreignKeys = array_map(static fn (array $foreignKey): array => [
            'name' => $foreignKey['name'],
            'columns' => $foreignKey['columns'],
            'foreign_schema' => $foreignKey['foreign_schema'],
            'foreign_table' => $foreignKey['foreign_table'],
            'foreign_columns' => $foreignKey['foreign_columns'],
            'on_update' => $foreignKey['on_update'],
            'on_delete' => $foreignKey['on_delete'],
        ], $schema->getForeignKeys($table));
        usort($foreignKeys, static fn (array $left, array $right): int => strcmp((string) $left['name'], (string) $right['name']));

        return [
            'columns' => $columns,
            'indexes' => $indexes,
            'foreign_keys' => $foreignKeys,
        ];
    }

    /**
     * @return array{
     *     format: string,
     *     version: int,
     *     exported_at: string,
     *     database: array{driver: string, name: string},
     *     tables: array<string, array{schema: array{columns: array<int, array<string, mixed>>, indexes: array<int, array<string, mixed>>, foreign_keys: array<int, array<string, mixed>>}, rows: array<int, array<string, mixed>>}>
     * }
     */
    private function validateArchive(UploadedFile $file): array
    {
        try {
            $archive = json_decode($file->get(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->invalidArchive('File backup bukan JSON yang valid.');
        }

        if (
            ! is_array($archive)
            || ! is_string($archive['checksum'] ?? null)
            || ! is_array($archive['payload'] ?? null)
        ) {
            $this->invalidArchive('Struktur file backup tidak dikenali.');
        }

        try {
            $payloadJson = json_encode($archive['payload'], self::JSON_FLAGS);
        } catch (JsonException) {
            $this->invalidArchive('Isi file backup tidak dapat dibaca.');
        }

        if (! hash_equals($archive['checksum'], hash('sha256', $payloadJson))) {
            $this->invalidArchive('Checksum file backup tidak cocok; file mungkin rusak atau berubah.');
        }

        $payload = $archive['payload'];
        $connection = DB::connection();

        if (
            ($payload['format'] ?? null) !== self::ARCHIVE_FORMAT
            || ($payload['version'] ?? null) !== self::ARCHIVE_VERSION
            || ! is_array($payload['database'] ?? null)
            || ($payload['database']['driver'] ?? null) !== $connection->getDriverName()
            || ($payload['database']['name'] ?? null) !== $connection->getDatabaseName()
            || ! is_array($payload['tables'] ?? null)
        ) {
            $this->invalidArchive('Format backup atau jenis database tidak cocok dengan aplikasi ini.');
        }

        $schema = $connection->getSchemaBuilder();
        $currentTableNames = $schema->getTableListing(null, false);
        $archiveTableNames = array_keys($payload['tables']);
        sort($currentTableNames, SORT_STRING);
        sort($archiveTableNames, SORT_STRING);

        if ($currentTableNames !== $archiveTableNames) {
            $this->invalidArchive('Daftar tabel backup berbeda dari skema database aktif. Restore dibatalkan agar struktur tidak rusak.');
        }

        foreach ($payload['tables'] as $table => $tableData) {
            if (
                ! is_string($table)
                || ! is_array($tableData)
                || ! is_array($tableData['schema'] ?? null)
                || ! is_array($tableData['rows'] ?? null)
                || ! array_is_list($tableData['rows'])
            ) {
                $this->invalidArchive('Struktur tabel atau data baris pada file backup tidak valid.');
            }

            $currentTableSchema = $this->tableSchema($schema, $table);
            if (($tableData['schema'] ?? null) !== $currentTableSchema) {
                $this->invalidArchive("Struktur tabel {$table} tidak cocok dengan database aktif.");
            }

            $columnNames = array_column($currentTableSchema['columns'], 'name');
            foreach ($tableData['rows'] as $record) {
                if (! is_array($record) || array_keys($record) !== $columnNames) {
                    $this->invalidArchive("Data pada tabel {$table} tidak sesuai dengan kolom database.");
                }

                foreach ($currentTableSchema['columns'] as $column) {
                    $value = $record[$column['name']];
                    if ($this->isBinaryType((string) $column['type_name']) && $value !== null) {
                        $encodedValue = $value['__gor_lebah_binary_base64'] ?? null;
                        if (! is_string($encodedValue) || base64_decode($encodedValue, true) === false) {
                            $this->invalidArchive("Data biner pada tabel {$table} tidak valid.");
                        }
                    }
                }
            }
        }

        return $payload;
    }

    /**
     * @param  array<int, array<string, mixed>>  $columns
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    private function decodeRecord(array $record, array $columns): array
    {
        foreach ($columns as $column) {
            if ($this->isBinaryType((string) $column['type_name']) && $record[$column['name']] !== null) {
                $record[$column['name']] = base64_decode($record[$column['name']]['__gor_lebah_binary_base64'], true);
            }
        }

        return $record;
    }

    /**
     * @param  array<string, array{schema: array{columns: array<int, array<string, mixed>>, indexes: array<int, array<string, mixed>>, foreign_keys: array<int, array<string, mixed>>}, rows: array<int, array<string, mixed>>}>  $tables
     * @return array<int, string>
     */
    private function tableRestoreOrder(array $tables): array
    {
        $remaining = array_fill_keys(array_keys($tables), true);
        $ordered = [];

        while ($remaining !== []) {
            $readyTables = [];

            foreach (array_keys($remaining) as $table) {
                $parents = array_filter(
                    array_column($tables[$table]['schema']['foreign_keys'], 'foreign_table'),
                    fn (string $parent): bool => $parent !== $table && isset($remaining[$parent]),
                );

                if ($parents === []) {
                    $readyTables[] = $table;
                }
            }

            if ($readyTables === []) {
                throw ValidationException::withMessages([
                    'backup_file' => 'Relasi tabel pada backup membentuk siklus dan tidak dapat dipulihkan dengan aman.',
                ]);
            }

            sort($readyTables, SORT_STRING);
            foreach ($readyTables as $table) {
                $ordered[] = $table;
                unset($remaining[$table]);
            }
        }

        return $ordered;
    }

    private function uniqueFilename(Carbon $now): string
    {
        $base = 'backup_gor_lebah_' . $now->format('Y-m-d_H-i-s');
        $filename = $base . '.json';
        $suffix = 1;

        while (Storage::disk('local')->exists("backups/{$filename}")) {
            $filename = $base . '_' . str_pad((string) $suffix, 2, '0', STR_PAD_LEFT) . '.json';
            $suffix++;
        }

        return $filename;
    }

    private function formatSize(int $sizeBytes): string
    {
        return $sizeBytes >= 1024
            ? max(1, (int) round($sizeBytes / 1024)) . ' KB'
            : $sizeBytes . ' B';
    }

    private function isBinaryType(string $type): bool
    {
        return str_contains(strtolower($type), 'blob')
            || str_contains(strtolower($type), 'binary')
            || strtolower($type) === 'bytea';
    }

    private function invalidArchive(string $message): never
    {
        throw ValidationException::withMessages(['backup_file' => $message]);
    }
}
