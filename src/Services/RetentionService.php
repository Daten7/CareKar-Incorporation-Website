<?php

declare(strict_types=1);

namespace CareKar\Services;

use CareKar\Repositories\AuditLogRepository;
use CareKar\Repositories\BookingRepository;
use CareKar\Repositories\MessageRepository;
use CareKar\Repositories\PrivacyRequestRepository;
use CareKar\Repositories\TimeEntryRepository;
use CareKar\Repositories\UserRepository;
use PDO;

/**
 * Deletes or de-identifies personal data once its retention period is over (Data Protection
 * Act 2012, s.24). Periods come from config/site.php → retention and are listed in the privacy
 * notice. Runs once a day: automatically on the first request of the day (RETENTION_AUTO), from
 * cron with `php bin/retention.php`, and when the Docker container starts.
 */
final class RetentionService
{
    /** @param array<string, int> $rules config/site.php → retention */
    public function __construct(
        private PDO $db,
        private array $rules,
        private BookingRepository $bookings,
        private MessageRepository $messages,
        private UserRepository $users,
        private TimeEntryRepository $timeEntries,
        private AuditLogRepository $audit,
        private PrivacyRequestRepository $requests,
        private PrivacyService $privacy,
        private string $logDir,
        private string $stateFile,
    ) {
    }

    /** @return array<string, int> what was removed, by kind */
    public function run(): array
    {
        $ago = fn (string $rule, string $unit): string => ($this->rules[$rule] ?? 0) > 0
            ? now()->modify("-{$this->rules[$rule]} {$unit}")->format('Y-m-d H:i:s')
            : '';
        $date = static fn (string $datetime): string => $datetime === '' ? '' : substr($datetime, 0, 10);

        $counts = [];

        // Customer accounts nobody has used for years (and with no recent bookings).
        $counts['inactive_accounts'] = 0;
        if (($inactiveBefore = $ago('inactive_accounts_years', 'years')) !== '') {
            foreach ($this->users->inactiveCustomerIds($inactiveBefore) as $userId) {
                $user = $this->users->find($userId);
                if ($user !== null) {
                    $this->privacy->erase((string) $user['email'], false);
                    $counts['inactive_accounts']++;
                }
            }
        }

        $counts['bookings_anonymised'] = $this->bookings->anonymise($this->bookings->expiredIds(
            $date($ago('completed_bookings_years', 'years')),
            $date($ago('other_bookings_months', 'months')),
        ));

        $counts['messages'] = ($before = $ago('messages_months', 'months')) !== '' ? $this->messages->purgeBefore($before) : 0;
        $counts['unconfirmed_subscribers'] = ($before = $ago('unconfirmed_subscribers_days', 'days')) !== '' ? $this->messages->purgeUnconfirmedBefore($before) : 0;
        $counts['time_entries'] = ($before = $ago('time_entries_years', 'years')) !== '' ? $this->timeEntries->purgeBefore($before) : 0;
        $counts['audit_entries'] = ($before = $ago('audit_log_months', 'months')) !== '' ? $this->audit->purgeBefore($before) : 0;
        $counts['privacy_requests'] = ($before = $ago('privacy_requests_years', 'years')) !== '' ? $this->requests->purgeClosedBefore($before) : 0;

        // Rate-limit records are only needed for a day.
        $stmt = $this->db->prepare('DELETE FROM throttles WHERE hit_at < ?');
        $stmt->execute([time() - 86400]);
        $counts['throttles'] = $stmt->rowCount();

        $counts['log_files'] = $this->purgeLogs((int) ($this->rules['log_days'] ?? 0));

        // SQLite keeps recent changes in the -wal file; fold them into the main file so the
        // zeroed-out deleted data (secure_delete) is what remains on disk.
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $this->db->query('PRAGMA wal_checkpoint(TRUNCATE)')->fetchAll();
        }

        $this->audit->record('retention.run', null, null, array_filter($counts));
        @file_put_contents($this->stateFile, json_encode(['ran_at' => now_string(), 'counts' => $counts]), LOCK_EX);

        return $counts;
    }

    /**
     * Run if the last run was more than a day ago. Uses a lock so two simultaneous requests
     * don't both run it. Returns null when it did not run.
     *
     * @return array<string, int>|null
     */
    public function runIfDue(): ?array
    {
        $last = $this->lastRun();
        if ($last !== null && strtotime((string) $last['ran_at']) > now()->getTimestamp() - 86400) {
            return null;
        }
        @mkdir(dirname($this->stateFile), 0775, true);
        $lock = @fopen($this->stateFile . '.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            return null;
        }
        try {
            return $this->run();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return array{ran_at: string, counts: array<string, int>}|null */
    public function lastRun(): ?array
    {
        if (!is_file($this->stateFile)) {
            return null;
        }
        $state = json_decode((string) file_get_contents($this->stateFile), true);

        return is_array($state) && isset($state['ran_at']) ? $state : null;
    }

    /** Delete dated log files (app-YYYY-MM-DD.log, mail-YYYY-MM-DD.log) older than $days. */
    private function purgeLogs(int $days): int
    {
        if ($days <= 0 || !is_dir($this->logDir)) {
            return 0;
        }
        $cutoff = now()->modify("-{$days} days")->format('Y-m-d');
        $deleted = 0;
        foreach (glob($this->logDir . '/*-[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9].log') ?: [] as $file) {
            if (preg_match('/-(\d{4}-\d{2}-\d{2})\.log$/', $file, $m) && $m[1] < $cutoff && @unlink($file)) {
                $deleted++;
            }
        }
        // Undated files from older versions of the app.
        foreach (['app.log', 'mail.log'] as $legacy) {
            $file = $this->logDir . '/' . $legacy;
            if (is_file($file) && filemtime($file) < now()->modify("-{$days} days")->getTimestamp() && @unlink($file)) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
