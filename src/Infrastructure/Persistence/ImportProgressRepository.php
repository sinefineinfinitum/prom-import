<?php

declare(strict_types=1);

namespace SineFine\PromImport\Infrastructure\Persistence;

use SineFine\PromImport\Domain\Common\ImportProgressRepositoryInterface;
use wpdb;

class ImportProgressRepository implements ImportProgressRepositoryInterface
{
    private wpdb $wpdb;
    private string $table;

    public function __construct()
    {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table = $wpdb->prefix . 'spss12_import_progress';
    }

    public function create(int $importId, int $total): int
    {
        $this->wpdb->insert(
            $this->table,
            [
                'import_id' => $importId,
                'status' => 'pending',
                'total' => $total,
                'imported' => 0,
                'offset' => 0,
                'started_at' => current_time('mysql'),
                'updated_at' => current_time('mysql'),
            ]
        );

        return $this->wpdb->insert_id;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $row = $this->wpdb->get_row(
            $this->wpdb->prepare("SELECT * FROM %i WHERE id = %d", $this->table, $id),
            ARRAY_A
        );

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByImportId(int $importId): ?array
    {
        $row = $this->wpdb->get_row(
            $this->wpdb->prepare("SELECT * FROM %i WHERE import_id = %d ORDER BY id DESC", $this->table, $importId),
            ARRAY_A
        );

        return $row ?: null;
    }

    public function atomicAdvance(int $importId, int $batchCount, int $batchSize): void
    {
        $query = $this->wpdb->prepare(
            "UPDATE %i
             SET imported = imported + %d,
                 offset = offset + %d,
                 updated_at = %s
             WHERE import_id = %d",
            $this->table,
            $batchCount,
            $batchSize,
            current_time('mysql'),
            $importId
        );

        if ($query !== null) {
            $this->wpdb->query($query);
        }
    }

    public function markRunning(int $importId): void
    {
        $this->wpdb->update(
            $this->table,
            [
                'status' => 'running',
                'updated_at' => current_time('mysql'),
            ],
            ['import_id' => $importId]
        );
    }

    public function markCompleted(int $importId): void
    {
        $query = $this->wpdb->prepare(
            "UPDATE %i
             SET status = 'completed',
                 updated_at = %s
             WHERE import_id = %d AND offset >= total",
            $this->table,
            current_time('mysql'),
            $importId
        );

        if ($query !== null) {
            $this->wpdb->query($query);
        }
    }

    public function markFailed(int $importId): void
    {
        $this->wpdb->update(
            $this->table,
            [
                'status' => 'failed',
                'updated_at' => current_time('mysql'),
            ],
            ['import_id' => $importId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findStuck(): array
    {
        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM %i WHERE status = 'running' AND offset < total",
                $this->table
            ),
            ARRAY_A
        );

        return $rows ?: [];
    }
}
