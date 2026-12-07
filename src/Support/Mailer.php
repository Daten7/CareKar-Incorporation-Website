<?php

declare(strict_types=1);

namespace CareKar\Support;

use Symfony\Component\Mailer\Mailer as SymfonyMailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * Sends plain-text emails rendered from templates/emails/*.php.
 *  - MAILER_DSN=log://default   writes emails to storage/logs/mail-YYYY-MM-DD.log (default for local use)
 *  - MAILER_DSN=smtp://...      any Symfony Mailer DSN (Mailpit, SMTP provider, etc.)
 * Mail failures are logged and never break the user's request.
 */
final class Mailer
{
    /** @var list<array{to: string, subject: string, body: string}> emails captured in "array" mode (tests) */
    public array $sent = [];

    public function __construct(
        private string $dsn,
        private string $from,
        private string $fromName,
        private string $templateDir,
        private string $logFile,
        private Logger $logger,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function send(string $to, string $subject, string $template, array $data = []): bool
    {
        try {
            $body = $this->render($template, $data);

            if (str_starts_with($this->dsn, 'array:')) {
                $this->sent[] = ['to' => $to, 'subject' => $subject, 'body' => $body];

                return true;
            }

            if (str_starts_with($this->dsn, 'log:')) {
                $entry = sprintf("=== %s ===\nTo: %s\nSubject: %s\n\n%s\n\n", date('c'), $to, $subject, $body);
                $file = Logger::dated($this->logFile);
                @mkdir(dirname($file), 0775, true);
                file_put_contents($file, $entry, FILE_APPEND | LOCK_EX);

                return true;
            }

            $email = (new Email())
                ->from(new Address($this->from, $this->fromName))
                ->to($to)
                ->subject($subject)
                ->text($body);
            (new SymfonyMailer(Transport::fromDsn($this->dsn)))->send($email);

            return true;
        } catch (Throwable $e) {
            $this->logger->error('Email failed', ['to' => $to, 'subject' => $subject, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /** @param array<string, mixed> $data */
    private function render(string $template, array $data): string
    {
        $file = $this->templateDir . '/' . $template . '.php';
        // Isolated scope so template variables (e.g. $data) never collide with ours.
        $render = static function (string $__file, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            ob_start();
            require $__file;

            return (string) ob_get_clean();
        };

        return trim($render($file, $data));
    }
}
