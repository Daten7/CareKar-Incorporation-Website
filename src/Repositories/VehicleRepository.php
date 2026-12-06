<?php

declare(strict_types=1);

namespace CareKar\Repositories;

use PDO;

final class VehicleRepository
{
    private const FIELDS = ['make', 'model', 'year', 'plate', 'mileage', 'last_service_date', 'notes'];

    public function __construct(private PDO $db)
    {
    }

    /** @return list<array<string, mixed>> */
    public function forUser(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM vehicles WHERE user_id = ? ORDER BY created_at');
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    /** Only returns the vehicle if it belongs to the given user. @return array<string, mixed>|null */
    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM vehicles WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);

        return $stmt->fetch() ?: null;
    }

    /** @param array<string, string> $data */
    public function create(int $userId, array $data): int
    {
        $now = now_string();
        $values = $this->values($data);
        $this->db->prepare(
            'INSERT INTO vehicles (user_id, make, model, year, plate, mileage, last_service_date, notes, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$userId, ...$values, $now, $now]);

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, string> $data */
    public function update(int $id, int $userId, array $data): void
    {
        $values = $this->values($data);
        $this->db->prepare(
            'UPDATE vehicles SET make = ?, model = ?, year = ?, plate = ?, mileage = ?, last_service_date = ?, notes = ?, updated_at = ?
             WHERE id = ? AND user_id = ?'
        )->execute([...$values, now_string(), $id, $userId]);
    }

    public function delete(int $id, int $userId): void
    {
        $this->db->prepare('DELETE FROM vehicles WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
    }

    /** Record mileage / service date after a completed job (never lowers the odometer). */
    public function recordService(int $id, ?int $mileage, string $date): void
    {
        $this->db->prepare(
            'UPDATE vehicles SET last_service_date = ?, mileage = CASE WHEN ? IS NOT NULL AND (mileage IS NULL OR ? > mileage) THEN ? ELSE mileage END, updated_at = ?
             WHERE id = ?'
        )->execute([$date, $mileage, $mileage, $mileage, now_string(), $id]);
    }

    /**
     * @param array<string, string> $data
     * @return list<mixed>
     */
    private function values(array $data): array
    {
        $out = [];
        foreach (self::FIELDS as $field) {
            $value = trim($data[$field] ?? '');
            $out[] = match ($field) {
                'year', 'mileage' => $value === '' ? null : (int) $value,
                'plate' => strtoupper($value),
                default => $value === '' ? null : $value,
            };
        }

        return $out;
    }
}
