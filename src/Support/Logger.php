<?php

declare(strict_types=1);

namespace CareKar\Support;

/**
 * JSON-lines logger writing to daily files (storage/logs/app-YYYY-MM-DD.log) or stderr (for
 * containers). Personal data is minimised before it is written (Data Protection Act 2012, s.19):
 * IP addresses are truncated and email addresses masked. Old files are removed by the retention job.
 */
final class Logger
{
    private const LEVELS = ['debug' => 0, 'info' => 1, 'warning' => 2, 'error' => 3];

    public function __construct(
        private string $channel,
        private string $file,
        private string $minLevel = 'info',
    ) {
    }

    /** @param array<string, mixed> $context */
    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function log(string $level, string $message, array $context = []): void
    {
        if ((self::LEVELS[$level] ?? 1) < (self::LEVELS[$this->minLevel] ?? 1)) {
            return;
        }

        $line = json_encode([
            'time' => date('c'),
            'level' => $level,
            'message' => $message,
            'context' => self::redact($context),
        ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . PHP_EOL;

        if ($this->channel === 'stderr') {
            file_put_contents('php://stderr', $line);

            return;
        }
        if ($this->channel === 'null') {
            return;
        }

        $file = self::dated($this->file);
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    /** storage/logs/app.log → storage/logs/app-2026-12-07.log */
    public static function dated(string $file, ?string $date = null): string
    {
        return (string) preg_replace('/(\.log)$/', '-' . ($date ?? date('Y-m-d')) . '$1', $file);
    }

    /**
     * Truncate an IP address so it no longer identifies one device: IPv4 keeps the first three
     * bytes (/24), IPv6 the first three groups (/48).
     */
    public static function anonymiseIp(string $ip): string
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return '';
        }
        if (strlen($packed) === 4) {
            return (string) inet_ntop(substr($packed, 0, 3) . "\0");
        }

        return (string) inet_ntop(substr($packed, 0, 6) . str_repeat("\0", 10));
    }

    /** k***@example.com */
    public static function maskEmail(string $email): string
    {
        $at = strrpos($email, '@');
        if ($at === false) {
            return '***';
        }

        return mb_substr($email, 0, 1) . '***' . substr($email, $at);
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private static function redact(array $context): array
    {
        foreach ($context as $key => $value) {
            if (is_array($value)) {
                $context[$key] = self::redact($value);
            } elseif (is_string($value) && in_array($key, ['ip', 'ip_address'], true)) {
                $context[$key] = self::anonymiseIp($value);
            } elseif (is_string($value) && in_array($key, ['email', 'to'], true)) {
                $context[$key] = self::maskEmail($value);
            }
        }

        return $context;
    }
}
