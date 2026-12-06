<?php

declare(strict_types=1);

namespace CareKar\Tests\Unit;

use CareKar\Support\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testRequiredFieldsAreReported(): void
    {
        $v = Validator::make(['name' => '  '], ['name' => 'required', 'email' => 'required|email']);

        self::assertTrue($v->fails());
        self::assertSame('Name is required.', $v->errors()['name']);
        self::assertArrayHasKey('email', $v->errors());
    }

    public function testOptionalEmptyFieldsSkipOtherRules(): void
    {
        self::assertFalse(Validator::make(['phone' => ''], ['phone' => 'phone'])->fails());
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function cases(): iterable
    {
        yield 'valid email' => ['a@b.co', 'email', true];
        yield 'bad email' => ['not-an-email', 'email', false];
        yield 'ghana phone' => ['024 123 4567', 'phone', true];
        yield 'intl phone' => ['+233 24 123 4567', 'phone', true];
        yield 'letters in phone' => ['call me', 'phone', false];
        yield 'plate' => ['GR 1234-22', 'plate', true];
        yield 'plate with symbols' => ['<script>', 'plate', false];
        yield 'date' => ['2026-02-28', 'date', true];
        yield 'impossible date' => ['2026-02-30', 'date', false];
        yield 'time' => ['09:00', 'time', true];
        yield 'bad time' => ['25:00', 'time', false];
        yield 'between ok' => ['2010', 'between:1960,2027', true];
        yield 'between low' => ['1900', 'between:1960,2027', false];
        yield 'in list' => ['b', 'in:a,b,c', true];
        yield 'not in list' => ['z', 'in:a,b,c', false];
        yield 'max' => ['abcdef', 'max:5', false];
        yield 'min' => ['abc', 'min:3', true];
    }

    #[DataProvider('cases')]
    public function testRules(string $value, string $rule, bool $valid): void
    {
        self::assertSame($valid, !Validator::make(['f' => $value], ['f' => $rule])->fails());
    }

    public function testSameRule(): void
    {
        $data = ['password' => 'secret-123', 'password_confirmation' => 'secret-124'];
        self::assertTrue(Validator::make($data, ['password_confirmation' => 'same:password'])->fails());
    }
}
