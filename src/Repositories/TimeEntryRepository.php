<?php

declare(strict_types=1);

namespace CareKar\Repositories;

use DateTimeImmutable;
use PDO;

/** Staff clock-in / clock-out records (timesheets). */
final class TimeEntryRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array<string, mixed>|null the user's currently open entry */
    public function open(int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM time_entries WHERE user_id = ? AND clock_out IS NULL ORDER BY clock_in DESC LIMIT 1');
        $stmt->execute([$userId]);

        return $stmt->fetch() ?: null;
    }

    public function clockIn(int $userId): void
    {
        if ($this->open($userId) === null) {
            $this->db->prepare('INSERT INTO time_entries (user_id, clock_in) VALUES (?, ?)')->execute([$userId, now_string()]);
        }
    }

    public function clockOut(int $userId): void
    {
        $this->db->prepare('UPDATE time_entries SET clock_out = ? WHERE user_id = ? AND clock_out IS NULL')
            ->execute([now_string(), $userId]);
    }

    /**
     * Entries whose clock-in falls within [from, to] (dates, inclusive).
     *
     * @return list<array<string, mixed>>
     */
    public function between(string $fromDate, string $toDate, ?int $userId = null): array
    {
        $sql = 'SELECT e.*, u.name FROM time_entries e JOIN users u ON u.id = e.user_id WHERE e.clock_in >= ? AND e.clock_in < ?';
        $params = [$fromDate . ' 00:00:00', (new DateTimeImmutable($toDate))->modify('+1 day')->format('Y-m-d') . ' 00:00:00'];
        if ($userId !== null) {
            $sql .= ' AND e.user_id = ?';
            $params[] = $userId;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY e.clock_in DESC');
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> staff currently clocked in */
    public function clockedIn(): array
    {
        return $this->db->query(
            'SELECT e.*, u.name FROM time_entries e JOIN users u ON u.id = e.user_id WHERE e.clock_out IS NULL ORDER BY e.clock_in'
        )->fetchAll();
    }

    /** Duration of an entry in minutes (open entries count up to now). @param array<string, mixed> $entry */
    public static function minutes(array $entry): int
    {
        $in = new DateTimeImmutable((string) $entry['clock_in']);
        $out = $entry['clock_out'] ? new DateTimeImmutable((string) $entry['clock_out']) : now();

        return max(0, intdiv($out->getTimestamp() - $in->getTimestamp(), 60));
    }

    /** @return list<array<string, mixed>> */
    public function forUser(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT clock_in, clock_out FROM time_entries WHERE user_id = ? ORDER BY clock_in DESC');
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    /** @return int entries deleted */
    public function purgeBefore(string $datetime): int
    {
        $stmt = $this->db->prepare('DELETE FROM time_entries WHERE clock_in < ? AND clock_out IS NOT NULL');
        $stmt->execute([$datetime]);

        return $stmt->rowCount();
    }
}
