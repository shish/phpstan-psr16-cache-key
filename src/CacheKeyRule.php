<?php

declare(strict_types=1);

namespace Shish\PhpstanPsr16CacheKey;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\{IdentifierRuleError, Rule, RuleErrorBuilder};
use PHPStan\Type\{ObjectType, VerbosityLevel};
use Psr\SimpleCache\CacheInterface;

/**
 * @implements Rule<MethodCall>
 */
class CacheKeyRule implements Rule
{
    private const METHODS = ["get", "set", "delete", "has"];

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }
        if (!\in_array(strtolower($node->name->toString()), self::METHODS, true)) {
            return [];
        }
        if (count($node->getArgs()) === 0) {
            return [];
        }
        if (!(new ObjectType(CacheInterface::class))->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return [];
        }

        $keyType = $scope->getType($node->getArgs()[0]->value);
        if (CacheKeyType::key()->accepts($keyType, $scope->isDeclareStrictTypes())->yes()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                "PSR-16 cache key must be a constant valid key or the result of a function listed in psr16CacheKey.functions, got " .
                $keyType->describe(VerbosityLevel::value())
            )
                ->identifier("psr16.cacheKey")
                ->build(),
        ];
    }
}
