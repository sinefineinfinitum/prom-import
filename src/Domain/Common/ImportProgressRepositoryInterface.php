<?php

declare(strict_types=1);

namespace SineFine\PromImport\Domain\Common;

interface ImportProgressRepositoryInterface
{
    public function create(int $importId, int $total): int;

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function findByImportId(int $importId): ?array;

    public function atomicAdvance(int $importId, int $batchCount, int $batchSize): void;

    public function markRunning(int $importId): void;

    public function markCompleted(int $importId): void;

    public function markFailed(int $importId): void;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findStuck(): array;
}
