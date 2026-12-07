<?php

declare(strict_types=1);

namespace CareKar\Repositories;

use PDO;

/**
 * Requests from people about their personal data, with the deadline the law sets:
 *  - access, correction, deletion, marketing opt-out, other: 40 days (Act 843 s.35(10))
 *  - objection to processing that causes damage or distress: reply within 21 days (s.39(2))
 */
final class PrivacyRequestRepository
{
    public const TYPES = [
        'access' => 'See my data (access)',
        'correction' => 'Correct my data',
        'deletion' => 'Delete my data',
        'objection' => 'Stop using my data (objection)',
        'marketing' => 'Stop marketing messages',
        'other' => 'Other privacy question',
    ];

    public const STATUSES = ['open', 'completed', 'refused'];

    public function __construct(private PDO $db)
    {
    }

    public static function deadlineDays(string $type): int
    {
        return $type === 'objection' ? 21 : 40;
    }

    public function create(string $name, string $email, string $type, ?string $details, ?int $messageId = null, ?int $createdBy = null): int
    {
        $type = array_key_exists($type, self::TYPES) ? $type : 'other';
        $due = now()->modify('+' . self::deadlineDays($type) . ' days')->format('Y-m-d');
        $this->db->prepare(
            'INSERT INTO privacy_requests (name, email, type, details, status, received_at, due_at, message_id, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$name, strtolower(trim($email)), $type, $details, 'open', now_string(), $due, $messageId, $createdBy]);

        return (int) $this->db->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM privacy_requests WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function forEmail(string $email): array
    {
        $stmt = $this->db->prepare('SELECT * FROM privacy_requests WHERE LOWER(email) = LOWER(?) ORDER BY received_at DESC');
        $stmt->execute([trim($email)]);

        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> open first (by deadline), then the latest closed ones */
    public function all(int $closedLimit = 50): array
    {
        $open = $this->db->query("SELECT * FROM privacy_requests WHERE status = 'open' ORDER BY due_at, id")->fetchAll();
        $closed = $this->db->query("SELECT * FROM privacy_requests WHERE status <> 'open' ORDER BY completed_at DESC LIMIT " . max(0, $closedLimit))->fetchAll();

        return [...$open, ...$closed];
    }

    public function close(int $id, string $status, string $outcome): void
    {
        $this->db->prepare('UPDATE privacy_requests SET status = ?, outcome = ?, completed_at = ? WHERE id = ?')
            ->execute([in_array($status, self::STATUSES, true) ? $status : 'completed', $outcome, now_string(), $id]);
    }

    /** @return array{open: int, overdue: int, due_soon: int} */
    public function counts(): array
    {
        $today = now()->format('Y-m-d');
        $soon = now()->modify('+7 days')->format('Y-m-d');
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS open_count,
                    SUM(CASE WHEN due_at < ? THEN 1 ELSE 0 END) AS overdue,
                    SUM(CASE WHEN due_at >= ? AND due_at <= ? THEN 1 ELSE 0 END) AS due_soon
             FROM privacy_requests WHERE status = 'open'"
        );
        $stmt->execute([$today, $today, $soon]);
        $row = $stmt->fetch() ?: [];

        return ['open' => (int) ($row['open_count'] ?? 0), 'overdue' => (int) ($row['overdue'] ?? 0), 'due_soon' => (int) ($row['due_soon'] ?? 0)];
    }

    /** Closed requests older than the retention period. @return int rows deleted */
    public function purgeClosedBefore(string $datetime): int
    {
        $stmt = $this->db->prepare("DELETE FROM privacy_requests WHERE status <> 'open' AND completed_at < ?");
        $stmt->execute([$datetime]);

        return $stmt->rowCount();
    }
}
