<?php

declare(strict_types=1);

namespace Shish\PhpstanPsr16CacheKey;

use PhpParser\Node\Expr\FuncCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\FunctionReflection;
use PHPStan\Type\{DynamicFunctionReturnTypeExtension, Type};

class CacheKeyFunctionReturnTypeExtension implements DynamicFunctionReturnTypeExtension
{
    /** @var list<string> */
    private array $functions;

    /**
     * @param list<string> $functions names of functions whose return value is a valid cache key
     */
    public function __construct(array $functions)
    {
        $this->functions = array_map(
            fn (string $name) => strtolower(ltrim($name, "\\")),
            $functions,
        );
    }

    public function isFunctionSupported(FunctionReflection $functionReflection): bool
    {
        return \in_array(strtolower($functionReflection->getName()), $this->functions, true);
    }

    public function getTypeFromFunctionCall(
        FunctionReflection $functionReflection,
        FuncCall $functionCall,
        Scope $scope
    ): ?Type {
        return CacheKeyType::key();
    }
}
