<?php

declare(strict_types=1);

namespace CareKar\Tests\Unit;

use CareKar\Repositories\PrivacyRequestRepository;
use CareKar\Services\RetentionService;
use CareKar\Support\Logger;
use CareKar\Tests\TestCase;
use DateTimeImmutable;
use DomainException;

/** Data-protection features: access, erasure, retention, consent and log redaction. */
final class PrivacyTest extends TestCase
{
    private string $tmp = '';

    protected function tearDown(): void
    {
        if ($this->tmp !== '' && is_dir($this->tmp)) {
            array_map('unlink', glob($this->tmp . '/*') ?: []);
            rmdir($this->tmp);
        }
        parent::tearDown();
    }

    private function customerWithHistory(): int
    {
        $userId = $this->app->users()->create('Ama Owusu', 'ama@example.com', '024 000 1111', 'x', 'customer', '2026-06-01 09:00:00');
        $this->app->vehicles()->create($userId, ['make' => 'Honda', 'model' => 'Fit', 'plate' => 'GR 55-20', 'mileage' => '40000']);
        $service = $this->app->booking();
        $service->create($service->validate($this->bookingInput(['email' => 'ama@example.com', 'name' => 'Ama Owusu']), $userId)['data']);
        $this->app->messages()->create('Ama Owusu', 'ama@example.com', null, 'Quote request', 'How much for brake pads?');
        $this->app->messages()->subscribe('ama@example.com', 'test');

        return $userId;
    }

    public function testExportContainsEverythingHeldAboutThePerson(): void
    {
        $this->customerWithHistory();
        $data = $this->app->privacy()->export('ama@example.com');

        self::assertSame('Ama Owusu', $data['account']['name']);
        self::assertArrayNotHasKey('password_hash', $data['account']);
        self::assertCount(1, $data['vehicles']);
        self::assertCount(1, $data['bookings']);
        self::assertSame('2026-06-11', $data['bookings'][0]['booking_date']);
        self::assertCount(1, $data['messages']);
        self::assertNull($data['newsletter']['confirmed_at']);
        self::assertArrayHasKey('purposes', $data['about_this_data']);
        self::assertArrayNotHasKey('time_entries', $data); // customers have none
    }

    public function testEraseDeletesTheAccountAndDeIdentifiesBookings(): void
    {
        $userId = $this->customerWithHistory();
        $result = $this->app->privacy()->erase('ama@example.com');

        self::assertTrue($result['account']);
        self::assertSame(1, $result['vehicles']);
        self::assertSame(1, $result['bookings']);
        self::assertCount(1, $result['cancelled']); // the upcoming booking had to be cancelled
        self::assertTrue($result['newsletter']);

        self::assertNull($this->app->users()->find($userId));
        self::assertSame([], $this->app->vehicles()->forUser($userId));
        self::assertSame([], $this->app->messages()->forEmail('ama@example.com'));
        self::assertNull($this->app->messages()->findSubscriber('ama@example.com'));

        $booking = $this->db->query('SELECT * FROM bookings')->fetch();
        self::assertSame('Removed', $booking['name']);
        self::assertSame('', $booking['email']);
        self::assertSame('', $booking['plate']);
        self::assertSame('cancelled', $booking['status']);
        self::assertNotNull($booking['anonymised_at']);
        self::assertSame('brakes', $booking['service']); // the job record itself is kept
        self::assertSame([], $this->app->privacy()->export('ama@example.com')['bookings']);
    }

    public function testStaffAccountsCannotBeErased(): void
    {
        $this->app->users()->create('Mechanic', 'staff@example.com', null, 'x', 'staff');

        $this->expectException(DomainException::class);
        $this->app->privacy()->erase('staff@example.com');
    }

    public function testPrivacyRequestDeadlinesFollowTheAct(): void
    {
        $requests = $this->app->privacyRequests();
        $access = $requests->create('Kofi', 'kofi@example.com', 'access', null);
        $objection = $requests->create('Kofi', 'kofi@example.com', 'objection', null);

        self::assertSame('2026-07-20', substr((string) $requests->find($access)['due_at'], 0, 10)); // 40 days
        self::assertSame('2026-07-01', substr((string) $requests->find($objection)['due_at'], 0, 10)); // 21 days
        self::assertSame(['open' => 2, 'overdue' => 0, 'due_soon' => 0], $requests->counts());
        self::assertArrayHasKey('marketing', PrivacyRequestRepository::TYPES);

        $GLOBALS['carekar_now'] = new DateTimeImmutable('2026-07-02 10:00:00');
        self::assertSame(1, $requests->counts()['overdue']);
    }

    public function testNewsletterNeedsConfirmationBeforeAnyoneIsOnTheList(): void
    {
        $messages = $this->app->messages();
        $first = $messages->subscribe('Reader@Example.com', 'footer');

        self::assertSame('new', $first['status']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{48}$/', $first['token']);
        self::assertSame(0, $messages->subscriberCount());
        self::assertSame([], $messages->subscribers());
        self::assertSame('pending', $messages->subscribe('reader@example.com')['status']);
        self::assertNull($messages->subscriberByToken('not-a-token'));

        $row = $messages->subscriberByToken($first['token']);
        self::assertNotNull($row);
        $messages->confirmSubscriber((int) $row['id']);

        self::assertSame(1, $messages->subscriberCount());
        self::assertSame('confirmed', $messages->subscribe('reader@example.com')['status']);
        self::assertSame('footer', $messages->subscribers()[0]['consent_source']);
    }

    public function testRetentionRemovesDataPastItsPeriod(): void
    {
        $this->tmp = sys_get_temp_dir() . '/carekar-retention-' . bin2hex(random_bytes(4));
        mkdir($this->tmp);
        touch($this->tmp . '/app-2026-01-01.log');
        touch($this->tmp . '/app-2026-06-09.log');
        $insert = fn (string $sql, array $params) => $this->db->prepare($sql)->execute($params);

        // A booking completed 7 years ago, one cancelled 2 years ago and a recent one.
        foreach ([['OLD1', 'completed', '2019-05-01'], ['OLD2', 'cancelled', '2024-05-01'], ['NEW1', 'completed', '2026-05-01']] as [$ref, $status, $date]) {
            $insert("INSERT INTO bookings (reference, status, service, booking_date, booking_time, name, email, phone, vehicle_make, vehicle_model, plate, created_at, updated_at)
                     VALUES (?, ?, 'brakes', ?, '09:00', 'Old Customer', 'old@example.com', '0240000000', 'Kia', 'Rio', 'GR 1-19', ?, ?)", [$ref, $status, $date, "{$date} 09:00:00", "{$date} 09:00:00"]);
        }
        $insert("INSERT INTO messages (name, email, subject, body, created_at) VALUES ('Old', 'old@example.com', 'Other', 'An old question', '2023-01-01 09:00:00')", []);
        $insert("INSERT INTO subscribers (email, token, consent_source, created_at) VALUES ('never@example.com', ?, 'test', '2026-04-01 09:00:00')", [bin2hex(random_bytes(24))]);

        $service = new RetentionService(
            $this->db, (array) $this->app->config->get('site.retention'),
            $this->app->bookings(), $this->app->messages(), $this->app->users(), $this->app->timeEntries(),
            $this->app->auditLog(), $this->app->privacyRequests(), $this->app->privacy(),
            $this->tmp, $this->tmp . '/retention.json',
        );
        $counts = $service->run();

        self::assertSame(2, $counts['bookings_anonymised']);
        self::assertSame(1, $counts['messages']);
        self::assertSame(1, $counts['unconfirmed_subscribers']);
        self::assertSame(1, $counts['log_files']);
        self::assertFileDoesNotExist($this->tmp . '/app-2026-01-01.log');
        self::assertFileExists($this->tmp . '/app-2026-06-09.log');

        $names = $this->db->query('SELECT reference, name FROM bookings ORDER BY reference')->fetchAll(\PDO::FETCH_KEY_PAIR);
        self::assertSame(['NEW1' => 'Old Customer', 'OLD1' => 'Removed', 'OLD2' => 'Removed'], $names);

        self::assertNotNull($service->lastRun());
        self::assertNull($service->runIfDue()); // already ran today
        self::assertSame('retention.run', $this->app->auditLog()->recent('retention.run')[0]['action']);
    }

    public function testLogsDoNotKeepFullEmailOrIpAddresses(): void
    {
        self::assertSame('192.168.4.0', Logger::anonymiseIp('192.168.4.77'));
        self::assertSame('2001:db8:85a3::', Logger::anonymiseIp('2001:db8:85a3:8d3:1319:8a2e:370:7348'));
        self::assertSame('', Logger::anonymiseIp('not an ip'));
        self::assertSame('k***@example.com', Logger::maskEmail('kofi@example.com'));
        self::assertSame('storage/logs/app-2026-06-10.log', Logger::dated('storage/logs/app.log', '2026-06-10'));

        $this->app->auditLog()->record('test.action', null, 'subject', [], '41.66.200.15');
        self::assertSame('41.66.200.0', $this->app->auditLog()->recent('test.action')[0]['ip']);
    }
}
