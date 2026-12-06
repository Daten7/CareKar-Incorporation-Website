<?php

declare(strict_types=1);

namespace CareKar\Tests\Unit;

use CareKar\Services\Auth;
use CareKar\Tests\TestCase;

final class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->users()->create('Ama', 'ama@example.com', null, Auth::hash('a-long-password'), 'customer');
    }

    public function testPasswordsAreHashedNotStored(): void
    {
        $user = $this->app->users()->findByEmail('AMA@example.com');

        self::assertNotNull($user);
        self::assertStringStartsWith('$argon2id$', $user['password_hash']);
        self::assertTrue(password_verify('a-long-password', $user['password_hash']));
    }

    public function testSuccessfulLoginSetsSessionAndHomePath(): void
    {
        $result = $this->app->auth()->attempt('ama@example.com', 'a-long-password', '1.2.3.4');

        self::assertTrue($result['ok']);
        self::assertTrue($this->app->auth()->check());
        self::assertSame('/account', $this->app->auth()->homePath());
    }

    public function testWrongPasswordFailsWithGenericMessage(): void
    {
        $wrong = $this->app->auth()->attempt('ama@example.com', 'nope', '1.2.3.4');
        $unknown = $this->app->auth()->attempt('ghost@example.com', 'nope', '1.2.3.4');

        self::assertFalse($wrong['ok']);
        self::assertSame($wrong['error'], $unknown['error']); // no user enumeration
    }

    public function testLoginIsThrottledAfterRepeatedFailures(): void
    {
        for ($i = 0; $i < Auth::MAX_ATTEMPTS; $i++) {
            $this->app->auth()->attempt('ama@example.com', 'wrong', '1.2.3.4');
        }
        $result = $this->app->auth()->attempt('ama@example.com', 'a-long-password', '1.2.3.4');

        self::assertFalse($result['ok']);
        self::assertStringContainsString('Too many', $result['error']);
        // A different IP is not affected.
        self::assertTrue($this->app->auth()->attempt('ama@example.com', 'a-long-password', '5.6.7.8')['ok']);
    }

    public function testDeactivatedUsersCannotSignIn(): void
    {
        $user = $this->app->users()->findByEmail('ama@example.com');
        $this->app->users()->setActive((int) $user['id'], false);

        self::assertFalse($this->app->auth()->attempt('ama@example.com', 'a-long-password', '1.2.3.4')['ok']);
    }
}
