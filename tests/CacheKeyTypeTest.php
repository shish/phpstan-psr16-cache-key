<?php

declare(strict_types=1);

namespace Shish\PhpstanPsr16CacheKey\Tests;

use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\{IntegerType, StringType, TypeCombinator};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shish\PhpstanPsr16CacheKey\CacheKeyType;

final class CacheKeyTypeTest extends TestCase
{
    #[DataProvider('validKeys')]
    public function testValidKeysAreAccepted(string $key): void
    {
        self::assertTrue(CacheKeyType::key()->accepts(new ConstantStringType($key), true)->yes());
    }

    /**
     * @return iterable<array{string}>
     */
    public static function validKeys(): iterable
    {
        yield ["simple"];
        yield ["user_1-name.config"];
        yield ["a b"];
        yield ["100%"];
    }

    #[DataProvider('invalidKeys')]
    public function testInvalidKeysAreRejected(string $key): void
    {
        self::assertTrue(CacheKeyType::key()->accepts(new ConstantStringType($key), true)->no());
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidKeys(): iterable
    {
        yield [""];
        yield ["a:b"];
        yield ["a/b"];
        yield ["a{b"];
        yield ["a}b"];
        yield ["a(b)"];
        yield ["a\\b"];
        yield ["a@b"];
    }

    #[DataProvider('validTemplates')]
    public function testValidTemplatesAreAccepted(string $template): void
    {
        self::assertTrue(CacheKeyType::template()->accepts(new ConstantStringType($template), true)->yes());
    }

    /**
     * @return iterable<array{string}>
     */
    public static function validTemplates(): iterable
    {
        yield ["user-%d.config"];
        yield ["tag_usage-%s-%d"];
    }

    #[DataProvider('invalidTemplates')]
    public function testInvalidTemplatesAreRejected(string $template): void
    {
        self::assertTrue(CacheKeyType::template()->accepts(new ConstantStringType($template), true)->no());
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidTemplates(): iterable
    {
        yield ["100%"];
        yield ["%x"];
        yield ["a:%d"];
    }

    public function testNonConstantStringIsNotAccepted(): void
    {
        self::assertTrue(CacheKeyType::key()->isSuperTypeOf(new StringType())->maybe());
        self::assertFalse(CacheKeyType::key()->accepts(new StringType(), true)->yes());
    }

    public function testNonStringIsRejected(): void
    {
        self::assertTrue(CacheKeyType::key()->isSuperTypeOf(new IntegerType())->no());
    }

    public function testCacheKeyTypeAcceptsItself(): void
    {
        self::assertTrue(CacheKeyType::key()->accepts(CacheKeyType::key(), true)->yes());
    }

    public function testUnionIsOnlyAcceptedIfAllMembersAreValid(): void
    {
        $valid = new ConstantStringType("ok");
        $invalid = new ConstantStringType("bad:x");

        self::assertTrue(CacheKeyType::key()->accepts(TypeCombinator::union($valid, $valid), true)->yes());
        self::assertFalse(CacheKeyType::key()->accepts(TypeCombinator::union($valid, $invalid), true)->yes());
    }
}
