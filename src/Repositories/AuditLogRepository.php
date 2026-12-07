<?php

declare(strict_types=1);

namespace CareKar\Repositories;

use CareKar\Support\Logger;
use PDO;

/**
 * Who did what with personal data and security settings: exports, erasures, sign-ins, staff
 * changes. Supports the accountability and security principles (Act 843 s.17, s.28) and helps
 * investigate an incident (s.31; Cybersecurity Act 2020 s.47). IP addresses are truncated.
 */
final class AuditLogRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @param array<string, mixed> $details never put passwords or full personal records here */
    public function record(string $action, ?int $userId, ?string $subject = null, array $details = [], ?string $ip = null): void
    {
        $this->db->prepare('INSERT INTO audit_log (user_id, action, subject, details, ip, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([
                $userId,
                mb_substr($action, 0, 60),
                $subject === null ? null : mb_substr($subject, 0, 190),
                $details === [] ? null : json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                $ip === null || $ip === '' ? null : Logger::anonymiseIp($ip),
                now_string(),
            ]);
    }

    /** @return list<array<string, mixed>> newest first */
    public function recent(string $action = '', int $limit = 200): array
    {
        $sql = 'SELECT a.*, u.name AS user_name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id';
        $params = [];
        if ($action !== '') {
            $sql .= ' WHERE a.action = ?';
            $params[] = $action;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY a.id DESC LIMIT ' . max(1, min(1000, $limit)));
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** @return list<string> */
    public function actions(): array
    {
        return $this->db->query('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return int rows deleted */
    public function purgeBefore(string $datetime): int
    {
        $stmt = $this->db->prepare('DELETE FROM audit_log WHERE created_at < ?');
        $stmt->execute([$datetime]);

        return $stmt->rowCount();
    }
}
