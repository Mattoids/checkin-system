<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Db;

abstract class BaseModel
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';

    public static function findById(int $id): ?array
    {
        return Db::fetch(
            "SELECT * FROM `" . static::$table . "` WHERE `" . static::$primaryKey . "` = ?",
            [$id]
        );
    }

    public static function findOne(string $where, array $params = []): ?array
    {
        return Db::fetch(
            "SELECT * FROM `" . static::$table . "` WHERE {$where} LIMIT 1",
            $params
        );
    }

    /**
     * @return array<array>
     */
    public static function findAll(string $where = '1=1', array $params = [], string $order = 'id DESC'): array
    {
        return Db::fetchAll(
            "SELECT * FROM `" . static::$table . "` WHERE {$where} ORDER BY {$order}",
            $params
        );
    }

    public static function create(array $data): int
    {
        return Db::insert(static::$table, $data);
    }

    public static function update(int $id, array $data): int
    {
        return Db::update(static::$table, $data, '`' . static::$primaryKey . '` = ?', [$id]);
    }

    public static function delete(int $id): int
    {
        return Db::delete(static::$table, '`' . static::$primaryKey . '` = ?', [$id]);
    }

    public static function exists(string $where, array $params = []): bool
    {
        $row = Db::fetch(
            "SELECT 1 FROM `" . static::$table . "` WHERE {$where} LIMIT 1",
            $params
        );
        return $row !== null;
    }
}
