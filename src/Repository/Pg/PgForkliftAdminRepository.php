<?php

declare(strict_types=1);

namespace App\Repository\Pg;

use App\Database\Database;
use App\Database\UniqueViolation;
use App\Domain\Entity\ForkliftModel;
use App\Domain\Enum\ForkliftStatus;
use App\Domain\Enum\FuelType;
use App\Domain\ValueObject\ForkliftData;
use App\Repository\Contract\ForkliftAdminRepositoryInterface;
use PDOException;

final class PgForkliftAdminRepository implements ForkliftAdminRepositoryInterface
{
    private const UNIQUE_FIELDS = [
        'forklifts_internal_code_key' => 'internal_code',
        'forklifts_serial_number_key' => 'serial_number',
    ];

    public function __construct(private readonly Database $database)
    {
    }

    public function findData(int $id): ?ForkliftData
    {
        $row = $this->database->fetchOne(
            'SELECT model_id, warehouse_id, internal_code, serial_number, production_year, status FROM forklifts WHERE id = :id',
            ['id' => $id],
        );

        return $row === null ? null : new ForkliftData(
            modelId: (int) $row['model_id'],
            warehouseId: $row['warehouse_id'] === null ? null : (int) $row['warehouse_id'],
            internalCode: (string) $row['internal_code'],
            serialNumber: (string) $row['serial_number'],
            productionYear: (int) $row['production_year'],
            status: ForkliftStatus::from((string) $row['status']),
        );
    }

    public function create(ForkliftData $data): int
    {
        try {
            return (int) $this->database->fetchValue(
                <<<'SQL'
                    INSERT INTO forklifts (model_id, warehouse_id, internal_code, serial_number, production_year, status)
                    VALUES (:model_id, :warehouse_id, :internal_code, :serial_number, :production_year, :status)
                    RETURNING id
                    SQL,
                $this->params($data),
            );
        } catch (PDOException $e) {
            UniqueViolation::rethrow($e, self::UNIQUE_FIELDS);
        }
    }

    public function update(int $id, ForkliftData $data): void
    {
        try {
            $this->database->execute(
                <<<'SQL'
                    UPDATE forklifts
                       SET model_id = :model_id, warehouse_id = :warehouse_id, internal_code = :internal_code,
                           serial_number = :serial_number, production_year = :production_year, status = :status
                     WHERE id = :id
                    SQL,
                $this->params($data) + ['id' => $id],
            );
        } catch (PDOException $e) {
            UniqueViolation::rethrow($e, self::UNIQUE_FIELDS);
        }
    }

    public function findModels(): array
    {
        return array_map(
            static fn (array $row): ForkliftModel => new ForkliftModel(
                (int) $row['id'],
                (string) $row['manufacturer'],
                (string) $row['model_name'],
                FuelType::from((string) $row['fuel_type']),
                (int) $row['max_load_kg'],
            ),
            $this->database->fetchAll('SELECT id, manufacturer, model_name, fuel_type, max_load_kg FROM forklift_models ORDER BY manufacturer, model_name'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function params(ForkliftData $data): array
    {
        return [
            'model_id' => $data->modelId,
            'warehouse_id' => $data->warehouseId,
            'internal_code' => $data->internalCode,
            'serial_number' => $data->serialNumber,
            'production_year' => $data->productionYear,
            'status' => $data->status,
        ];
    }
}
