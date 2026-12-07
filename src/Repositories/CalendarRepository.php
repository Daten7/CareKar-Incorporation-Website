<?php

declare(strict_types=1);

namespace CareKar\Repositories;

use PDO;

/** Extra closed days and "open anyway" days set by staff in Admin → Calendar. */
final class CalendarRepository
{
    /** @var array<string, array<string, mixed>|null> */
    private array $dayCache = [];

    public function __construct(private PDO $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function forDay(string $day): ?array
    {
        if (!array_key_exists($day, $this->dayCache)) {
            $stmt = $this->db->prepare('SELECT * FROM calendar_overrides WHERE day = ?');
            $stmt->execute([$day]);
            $this->dayCache[$day] = $stmt->fetch() ?: null;
        }

        return $this->dayCache[$day];
    }

    /** @return list<array<string, mixed>> */
    public function between(string $from, string $to): array
    {
        $stmt = $this->db->prepare('SELECT * FROM calendar_overrides WHERE day >= ? AND day <= ? ORDER BY day');
        $stmt->execute([$from, $to]);

        return $stmt->fetchAll();
    }

    /** Add or replace the override for a day. */
    public function set(string $day, bool $isOpen, string $reason, ?int $userId): void
    {
        $this->db->prepare('DELETE FROM calendar_overrides WHERE day = ?')->execute([$day]);
        $this->db->prepare('INSERT INTO calendar_overrides (day, is_open, reason, created_by, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$day, $isOpen ? 1 : 0, $reason, $userId, now_string()]);
        unset($this->dayCache[$day]);
    }

    /** @return array<string, mixed>|null the deleted row */
    public function delete(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM calendar_overrides WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch() ?: null;
        if ($row !== null) {
            $this->db->prepare('DELETE FROM calendar_overrides WHERE id = ?')->execute([$id]);
            unset($this->dayCache[(string) $row['day']]);
        }

        return $row;
    }
}
