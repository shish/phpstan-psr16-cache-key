<?php

declare(strict_types=1);

namespace Shish\PhpstanPsr16CacheKey;

use PHPStan\Type\{AcceptsResult, IsSuperTypeOfResult, StringType, Type, TypeUtils, VerbosityLevel};

/**
 * A string which must be a valid PSR-16 cache key (or cache key template).
 *
 * Constant strings are checked against the pattern. Non-constant strings are
 * only accepted if they already have this type (eg, the result of cache_key()).
 */
class CacheKeyType extends StringType
{
    // PSR-16 keys must be non-empty and must not contain any of "{}()/\@:"
    private const KEY_PATTERN = '#\A[^{}()/\\\\@:]+\z#';
    // a template is a key with %d / %s placeholders, and no other "%"
    private const TEMPLATE_PATTERN = '#\A(?:%[ds]|[^{}()/\\\\@:%])+\z#';

    public function __construct(
        private string $name,
        private string $pattern,
    ) {
        parent::__construct();
    }

    public static function key(): self
    {
        return new self("cache-key-string", self::KEY_PATTERN);
    }

    public static function template(): self
    {
        return new self("cache-key-template", self::TEMPLATE_PATTERN);
    }

    public function describe(VerbosityLevel $level): string
    {
        return $this->name;
    }

    public function equals(Type $type): bool
    {
        return $type instanceof self && $type->name === $this->name;
    }

    public function accepts(Type $type, bool $strictTypes): AcceptsResult
    {
        return AcceptsResult::createFromBoolean($this->isSuperTypeOf($type)->yes());
    }

    public function isSuperTypeOf(Type $type): IsSuperTypeOfResult
    {
        $members = array_map(
            fn (Type $member) => $this->isSuperTypeOfMember($member),
            TypeUtils::flattenTypes($type),
        );
        if (array_all($members, fn (IsSuperTypeOfResult $r) => $r->yes())) {
            return IsSuperTypeOfResult::createYes();
        }
        if (array_all($members, fn (IsSuperTypeOfResult $r) => $r->no())) {
            return IsSuperTypeOfResult::createNo();
        }
        return IsSuperTypeOfResult::createMaybe();
    }

    private function isSuperTypeOfMember(Type $type): IsSuperTypeOfResult
    {
        if ($type instanceof self) {
            return IsSuperTypeOfResult::createFromBoolean($type->name === $this->name);
        }
        $strings = $type->getConstantStrings();
        if (count($strings) === 1) {
            return IsSuperTypeOfResult::createFromBoolean(preg_match($this->pattern, $strings[0]->getValue()) === 1);
        }
        // a non-constant string might or might not be valid, so we can't say either way
        return $type->isString()->no() ? IsSuperTypeOfResult::createNo() : IsSuperTypeOfResult::createMaybe();
    }
}
