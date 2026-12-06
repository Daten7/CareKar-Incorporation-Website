<?php

declare(strict_types=1);

namespace CareKar\Repositories;

use PDO;
use PDOException;

/** Contact-form messages and newsletter subscribers. */
final class MessageRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function create(string $name, string $email, ?string $phone, string $subject, string $body): int
    {
        $this->db->prepare(
            'INSERT INTO messages (name, email, phone, subject, body, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)'
        )->execute([$name, $email, $phone ?: null, $subject, $body, now_string()]);

        return (int) $this->db->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function all(bool $unreadOnly = false): array
    {
        $sql = 'SELECT * FROM messages' . ($unreadOnly ? ' WHERE is_read = 0' : '') . ' ORDER BY created_at DESC LIMIT 200';

        return $this->db->query($sql)->fetchAll();
    }

    public function markRead(int $id, bool $read = true): void
    {
        $this->db->prepare('UPDATE messages SET is_read = ? WHERE id = ?')->execute([$read ? 1 : 0, $id]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
    }

    public function unreadCount(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    }

    /** @return bool true if newly subscribed, false if already on the list */
    public function subscribe(string $email): bool
    {
        try {
            $this->db->prepare('INSERT INTO subscribers (email, created_at) VALUES (?, ?)')
                ->execute([strtolower(trim($email)), now_string()]);

            return true;
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return false; // unique constraint: already subscribed
            }
            throw $e;
        }
    }

    /** @return list<array<string, mixed>> */
    public function subscribers(): array
    {
        return $this->db->query('SELECT email, created_at FROM subscribers ORDER BY created_at DESC')->fetchAll();
    }

    public function subscriberCount(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM subscribers')->fetchColumn();
    }
}
