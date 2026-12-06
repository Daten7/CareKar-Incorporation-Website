<?php

declare(strict_types=1);

namespace CareKar\Tests\Unit;

use CareKar\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->get('/', static fn () => 'home');
        $this->router->get('/admin/bookings/{id}', static fn () => 'show', ['role:admin']);
        $this->router->post('/admin/bookings/{id}', static fn () => 'update');
    }

    public function testMatchesStaticAndParameterisedRoutes(): void
    {
        self::assertSame('found', $this->router->match('GET', '/')['status']);

        $match = $this->router->match('GET', '/admin/bookings/42');
        self::assertSame('found', $match['status']);
        self::assertSame(['id' => '42'], $match['params']);
        self::assertSame(['role:admin'], $match['middleware']);
    }

    public function testIdParametersOnlyMatchDigits(): void
    {
        self::assertSame('not_found', $this->router->match('GET', '/admin/bookings/abc')['status']);
    }

    public function testWrongMethodReportsAllowedMethods(): void
    {
        $match = $this->router->match('DELETE', '/admin/bookings/1');

        self::assertSame('method_not_allowed', $match['status']);
        self::assertEqualsCanonicalizing(['GET', 'POST'], $match['allowed']);
    }

    public function testHeadIsTreatedAsGet(): void
    {
        self::assertSame('found', $this->router->match('HEAD', '/')['status']);
    }
}
