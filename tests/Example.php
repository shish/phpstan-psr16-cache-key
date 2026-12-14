<?php

declare(strict_types=1);

use Psr\SimpleCache\CacheInterface;

/**
 * @param cache-key-template $template
 */
function my_cache_key(string $template, int|string ...$args): string
{
    return vsprintf($template, $args);
}

function valid_uses(CacheInterface $cache, int $id, string $name): void
{
    $cache->get("constant-key");
    $cache->set("constant-key", 1);
    $cache->has("constant-key");
    $cache->delete("constant-key");
    $cache->get(my_cache_key("user-%d.config", $id));
    $cache->set(my_cache_key("tag-%s-%d", $name, $id), 1);
}

function invalid_uses(CacheInterface $cache, int $id, string $name): void
{
    $cache->get("a:b"); // @phpstan-ignore psr16.cacheKey (reserved character)
    $cache->set("a/b", 1); // @phpstan-ignore psr16.cacheKey (reserved character)
    $cache->delete(""); // @phpstan-ignore psr16.cacheKey (empty key)
    $cache->has($name); // @phpstan-ignore psr16.cacheKey (not known to be valid)
    $cache->get(my_cache_key("100%", $id)); // @phpstan-ignore argument.type (not a valid template)
}
