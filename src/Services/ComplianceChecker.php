<?php

declare(strict_types=1);

namespace CareKar\Services;

use CareKar\Config;
use CareKar\Repositories\PrivacyRequestRepository;

/**
 * Checks the settings the law expects before (and after) going live, shown in Admin → Privacy
 * and as a warning on the admin overview. These are reminders, not legal advice.
 */
final class ComplianceChecker
{
    public function __construct(
        private Config $config,
        private PrivacyRequestRepository $requests,
        private RetentionService $retention,
    ) {
    }

    /**
     * @return list<array{ok: bool, label: string, law: string, fix: string}>
     */
    public function checks(): array
    {
        $legal = (array) $this->config->get('site.legal', []);
        $business = (array) $this->config->get('site.business', []);
        $privacy = (array) $this->config->get('privacy', []);
        $production = $this->config->get('app.env') === 'production';
        $placeholder = static fn (string $value): bool => $value === '' || str_contains($value, '.example') || str_contains($value, '000 0000');

        $checks = [];
        $add = static function (bool $ok, string $label, string $law, string $fix) use (&$checks): void {
            $checks[] = ['ok' => $ok, 'label' => $label, 'law' => $law, 'fix' => $fix];
        };

        $dpc = (string) ($legal['dpc_registration'] ?? '');
        $add($dpc !== '', 'Registered with the Data Protection Commission', 'Data Protection Act 2012, s.27, s.46 & s.53',
            'Register at dataprotection.org.gh, then put the number in config/site.php → legal.dpc_registration.');

        $expires = (string) ($legal['dpc_registration_expires'] ?? '');
        if ($dpc !== '') {
            $soon = $expires !== '' && $expires <= now()->modify('+60 days')->format('Y-m-d');
            $add($expires !== '' && !$soon, $expires === '' ? 'DPC registration renewal date recorded' : 'DPC registration valid until ' . $expires,
                'Data Protection Act 2012, s.50 (renew every two years)',
                $expires === '' ? 'Set legal.dpc_registration_expires in config/site.php so you are reminded before it lapses.' : 'Renew the registration with the Data Protection Commission and update the date.');
        }

        $add((string) ($legal['registration_number'] ?? '') !== '', 'Business registration number shown on the website', 'Electronic Transactions Act 2008 (supplier information)',
            'Add your Registrar of Companies number in config/site.php → legal.registration_number.');

        $add(!$placeholder((string) ($legal['privacy_email'] ?? '')) && !$placeholder((string) ($business['email'] ?? '')) && !$placeholder((string) ($business['phone'] ?? '')),
            'Real contact details (phone, email, privacy email)', 'Data Protection Act 2012, s.27(2)(b)',
            'Replace the placeholder phone and email addresses in config/site.php.');

        $add(($privacy['hosting_provider'] ?? '') !== '' && ($privacy['hosting_country'] ?? '') !== '', 'Hosting provider and country stated in the privacy notice',
            'Data Protection Act 2012, s.27(2)(g) & s.30', 'Set HOSTING_PROVIDER and HOSTING_COUNTRY in .env, and sign a data-processing agreement with the host.');

        $add(($privacy['email_provider'] ?? '') !== '' || !$production, 'Email provider stated in the privacy notice',
            'Data Protection Act 2012, s.27(2)(g) & s.30', 'Set EMAIL_PROVIDER and EMAIL_PROVIDER_COUNTRY in .env.');

        if ($production) {
            $add(str_starts_with((string) $this->config->get('app.url'), 'https://'), 'Site served over HTTPS', 'Data Protection Act 2012, s.28 (security measures)',
                'Use an https:// APP_URL behind a TLS certificate (Caddy or Let’s Encrypt).');
            $dsn = (string) $this->config->get('mail.dsn');
            $add(!preg_match('/^(log|array|null):/', $dsn), 'Emails are really sent', 'Booking confirmations and privacy-request replies',
                'Set MAILER_DSN to your SMTP provider.');
            $add(!$this->config->get('app.debug'), 'Debug mode off', 'Data Protection Act 2012, s.28', 'Set APP_DEBUG=false.');
        }

        $last = $this->retention->lastRun();
        $add($last !== null && strtotime((string) $last['ran_at']) > now()->getTimestamp() - 2 * 86400,
            $last === null ? 'Data retention clean-up has run' : 'Data retention clean-up ran ' . fmt_datetime((string) $last['ran_at']),
            'Data Protection Act 2012, s.24', 'Use “Run clean-up now”, or schedule php bin/retention.php daily.');

        $counts = $this->requests->counts();
        $add($counts['overdue'] === 0, $counts['overdue'] === 0 ? 'No overdue privacy requests' : "{$counts['overdue']} privacy request(s) past the legal deadline",
            'Data Protection Act 2012, s.35(10) & s.39(2)', 'Answer the overdue requests below.');

        return $checks;
    }

    public function issueCount(): int
    {
        return count(array_filter($this->checks(), static fn (array $c): bool => !$c['ok']));
    }
}
