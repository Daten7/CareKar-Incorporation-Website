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

    /**
     * Start a newsletter sign-up (double opt-in). Nothing is sent to the person until they click
     * the confirmation link, which proves the address is theirs (Act 843 s.40: prior consent).
     *
     * @return array{status: 'new'|'pending'|'confirmed', token: string}
     */
    public function subscribe(string $email, string $source = 'website'): array
    {
        $email = strtolower(trim($email));
        $existing = $this->findSubscriber($email);
        if ($existing !== null) {
            return ['status' => $existing['confirmed_at'] !== null ? 'confirmed' : 'pending', 'token' => (string) $existing['token']];
        }

        $token = bin2hex(random_bytes(24));
        try {
            $this->db->prepare('INSERT INTO subscribers (email, token, consent_source, created_at) VALUES (?, ?, ?, ?)')
                ->execute([$email, $token, mb_substr($source, 0, 60), now_string()]);
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                $row = $this->findSubscriber($email); // signed up at the same moment from another tab

                return ['status' => ($row['confirmed_at'] ?? null) !== null ? 'confirmed' : 'pending', 'token' => (string) ($row['token'] ?? '')];
            }
            throw $e;
        }

        return ['status' => 'new', 'token' => $token];
    }

    /** @return array<string, mixed>|null */
    public function findSubscriber(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM subscribers WHERE LOWER(email) = LOWER(?)');
        $stmt->execute([trim($email)]);

        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function subscriberByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM subscribers WHERE token = ?');
        $stmt->execute([$token]);

        return $stmt->fetch() ?: null;
    }

    public function confirmSubscriber(int $id): void
    {
        $this->db->prepare('UPDATE subscribers SET confirmed_at = ? WHERE id = ? AND confirmed_at IS NULL')->execute([now_string(), $id]);
    }

    public function deleteSubscriber(int $id): void
    {
        $this->db->prepare('DELETE FROM subscribers WHERE id = ?')->execute([$id]);
    }

    /** Confirmed subscribers only: the people who may receive marketing email. @return list<array<string, mixed>> */
    public function subscribers(): array
    {
        return $this->db->query('SELECT email, confirmed_at, consent_source, token FROM subscribers WHERE confirmed_at IS NOT NULL ORDER BY confirmed_at DESC')->fetchAll();
    }

    public function subscriberCount(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM subscribers WHERE confirmed_at IS NOT NULL')->fetchColumn();
    }

    // ------------------------------------------------------------ data protection

    /** @return list<array<string, mixed>> */
    public function forEmail(string $email): array
    {
        $stmt = $this->db->prepare('SELECT * FROM messages WHERE LOWER(email) = LOWER(?) ORDER BY created_at DESC');
        $stmt->execute([trim($email)]);

        return $stmt->fetchAll();
    }

    /** @return int messages deleted */
    public function deleteForEmail(string $email): int
    {
        $stmt = $this->db->prepare('DELETE FROM messages WHERE LOWER(email) = LOWER(?)');
        $stmt->execute([trim($email)]);

        return $stmt->rowCount();
    }

    /** @return int messages deleted */
    public function purgeBefore(string $datetime): int
    {
        $stmt = $this->db->prepare('DELETE FROM messages WHERE created_at < ?');
        $stmt->execute([$datetime]);

        return $stmt->rowCount();
    }

    /** Sign-ups never confirmed. @return int rows deleted */
    public function purgeUnconfirmedBefore(string $datetime): int
    {
        $stmt = $this->db->prepare('DELETE FROM subscribers WHERE confirmed_at IS NULL AND created_at < ?');
        $stmt->execute([$datetime]);

        return $stmt->rowCount();
    }
}
