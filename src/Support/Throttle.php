<?php

declare(strict_types=1);

namespace CareKar\Support;

use PDO;

/** Database-backed rate limiter (fixed window per key). */
final class Throttle
{
    public function __construct(private PDO $db)
    {
    }

    public function tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM throttles WHERE throttle_key = ? AND hit_at > ?');
        $stmt->execute([$this->hashKey($key), time() - $decaySeconds]);

        return (int) $stmt->fetchColumn() >= $maxAttempts;
    }

    public function hit(string $key): void
    {
        $this->db->prepare('INSERT INTO throttles (throttle_key, hit_at) VALUES (?, ?)')
            ->execute([$this->hashKey($key), time()]);

        // Occasionally prune rows older than a day.
        if (random_int(1, 50) === 1) {
            $this->db->prepare('DELETE FROM throttles WHERE hit_at < ?')->execute([time() - 86400]);
        }
    }

    public function clear(string $key): void
    {
        $this->db->prepare('DELETE FROM throttles WHERE throttle_key = ?')->execute([$this->hashKey($key)]);
    }

    /** Keys may contain emails/IPs, so store a hash rather than personal data. */
    private function hashKey(string $key): string
    {
        return hash('sha256', $key);
    }
}
