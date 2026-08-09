<?php
declare(strict_types=1);

namespace App\Core;

final class Cache
{
    private static ?\Redis $redis = null;
    private static bool $enabled = false;
    private static string $prefix = '';

    public static function init(array $config): void
    {
        if (empty($config['enabled'])) {
            self::$enabled = false;
            return;
        }

        if (!extension_loaded('redis')) {
            self::$enabled = false;
            return;
        }

        try {
            $redis = new \Redis();
            $host = $config['host'] ?? '127.0.0.1';
            $port = (int) ($config['port'] ?? 6379);
            $redis->connect($host, $port, 0.5);

            if (!empty($config['pass'])) {
                $redis->auth($config['pass']);
            }

            if (isset($config['db'])) {
                $redis->select((int) $config['db']);
            }

            self::$redis = $redis;
            self::$enabled = true;
            self::$prefix = $config['prefix'] ?? '';
        } catch (\Throwable $e) {
            self::$enabled = false;
            self::$redis = null;
        }
    }

    public static function enabled(): bool
    {
        return self::$enabled;
    }

    private static function key(string $key): string
    {
        return self::$prefix . $key;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (!self::$enabled || self::$redis === null) {
            return $default;
        }

        $value = self::$redis->get(self::key($key));
        if ($value === false) {
            return $default;
        }

        return unserialize($value);
    }

    public static function set(string $key, mixed $value, int $ttl = 3600): bool
    {
        if (!self::$enabled || self::$redis === null) {
            return false;
        }

        return self::$redis->setex(self::key($key), max(1, $ttl), serialize($value));
    }

    public static function delete(string $key): bool
    {
        if (!self::$enabled || self::$redis === null) {
            return false;
        }

        return (bool) self::$redis->del(self::key($key));
    }

    public static function remember(string $key, callable $callback, int $ttl = 3600): mixed
    {
        $value = self::get($key);
        if ($value !== null) {
            return $value;
        }

        $value = $callback();
        self::set($key, $value, $ttl);
        return $value;
    }
}
