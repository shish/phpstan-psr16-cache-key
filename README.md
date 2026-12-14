# PHPStan PSR-16 Cache Keys

PSR-16 says that cache keys must be non-empty strings, and must not contain any of `{}()/\@:`. Most cache implementations will crash (or silently misbehave) when given anything else, but PHPStan can't see that by default.

This package adds a PHPStan rule which checks the first argument of `get()`, `set()`, `has()` and `delete()` on any `Psr\SimpleCache\CacheInterface`, and requires it to be either:

- a constant string which is a valid key, eg `"user-settings"`
- the return value of a function which you have declared as producing valid keys

## Usage

Install:

```bash
composer require --dev shish/phpstan-psr16-cache-key
```

Add to your `phpstan.dist.neon`:

```neon
includes:
  - vendor/shish/phpstan-psr16-cache-key/rules.neon

parameters:
  psr16CacheKey:
    functions:
      - my_cache_key
```

Then write a function which builds keys from a template, and annotate it:

```php
/**
 * @param cache-key-template $template
 */
function my_cache_key(string $template, int|string ...$args): string
{
    return vsprintf($template, $args);
}

/**
 * @param cache-key-string $key
 */
function my_cache_get(CacheInterface $cache, string $key): mixed
{
    return $cache->get($key);
}
```

- `cache-key-string` is a valid key
- `cache-key-template` is a valid key which may contain `%d` and `%s` placeholders (and no other `%`)
- PHPStan will then allow `$cache->get(my_cache_key("user-%d.config", $id))` but not `$cache->get("user:$id")` or `$cache->get(my_cache_key("100%", $id))`

Keys which are only known at runtime (eg, from user input) can't be checked, so they will be reported. Build them with a template function instead.

## Limitations

- Only `get`, `set`, `has` and `delete` are checked, and only the first argument. Other methods (eg `getMultiple`) are ignored.
- Only calls on objects which are known to implement `CacheInterface` are checked.
- Function names in `functions` are matched by name, so they must be fully-qualified if they are namespaced (eg `App\my_cache_key`).

## Errors

The rule uses the identifier `psr16.cacheKey`, so it can be ignored with:

```php
$cache->get($bad_key); // @phpstan-ignore psr16.cacheKey (reason)
```
