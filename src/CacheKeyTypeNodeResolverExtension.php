<?php

declare(strict_types=1);

namespace Shish\PhpstanPsr16CacheKey;

use PHPStan\Analyser\NameScope;
use PHPStan\PhpDoc\TypeNodeResolverExtension;
use PHPStan\PhpDocParser\Ast\Type\{IdentifierTypeNode, TypeNode};
use PHPStan\Type\Type;

class CacheKeyTypeNodeResolverExtension implements TypeNodeResolverExtension
{
    public function resolve(TypeNode $typeNode, NameScope $nameScope): ?Type
    {
        if (!$typeNode instanceof IdentifierTypeNode) {
            return null;
        }
        return match ($typeNode->name) {
            "cache-key-string" => CacheKeyType::key(),
            "cache-key-template" => CacheKeyType::template(),
            default => null,
        };
    }
}
