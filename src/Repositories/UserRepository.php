<?php

declare(strict_types=1);

namespace CareKar\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?)');
        $stmt->execute([trim($email)]);

        return $stmt->fetch() ?: null;
    }

    public function create(string $name, string $email, ?string $phone, string $passwordHash, string $role = 'customer', ?string $termsAcceptedAt = null): int
    {
        $now = now_string();
        $this->db->prepare(
            'INSERT INTO users (name, email, phone, password_hash, role, is_active, terms_accepted_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?)'
        )->execute([$name, strtolower(trim($email)), $phone ?: null, $passwordHash, $role, $termsAcceptedAt, $now, $now]);

        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, string $name, ?string $phone): void
    {
        $this->db->prepare('UPDATE users SET name = ?, phone = ?, updated_at = ? WHERE id = ?')
            ->execute([$name, $phone ?: null, now_string(), $id]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->db->prepare('UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?')
            ->execute([$hash, now_string(), $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->prepare('UPDATE users SET is_active = ?, updated_at = ? WHERE id = ?')
            ->execute([$active ? 1 : 0, now_string(), $id]);
    }

    /** @return list<array<string, mixed>> */
    public function staff(bool $activeOnly = false): array
    {
        $sql = "SELECT id, name, email, phone, role, is_active, created_at FROM users WHERE role IN ('staff', 'admin')";
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }

        return $this->db->query($sql . ' ORDER BY name')->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function customers(string $search = ''): array
    {
        $sql = "SELECT u.id, u.name, u.email, u.phone, u.created_at,
                       (SELECT COUNT(*) FROM vehicles v WHERE v.user_id = u.id) AS vehicle_count,
                       (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS booking_count
                FROM users u WHERE u.role = 'customer'";
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY u.created_at DESC LIMIT 200');
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function countByRole(string $role): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE role = ?');
        $stmt->execute([$role]);

        return (int) $stmt->fetchColumn();
    }

    public function touchLogin(int $id): void
    {
        $this->db->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')->execute([now_string(), $id]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }

    /**
     * Customer accounts with no sign-in (or, if never signed in, no creation) since $before and
     * no booking dated on or after $before.
     *
     * @return list<int>
     */
    public function inactiveCustomerIds(string $before): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id FROM users u
             WHERE u.role = 'customer' AND COALESCE(u.last_login_at, u.created_at) < ?
               AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.user_id = u.id AND b.booking_date >= ?)"
        );
        $stmt->execute([$before, substr($before, 0, 10)]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
