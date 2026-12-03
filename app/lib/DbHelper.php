<?php

namespace app\lib;

use think\facade\Db;

/**
 * 数据库兼容辅助类（MySQL / SQLite）
 *
 * install.sql、update.sql 只维护 MySQL 语法一份，SQLite 下由 toSqlite() 自动转换。
 */
class DbHelper
{
    /**
     * 当前是否使用 SQLite
     */
    public static function isSqlite(): bool
    {
        return config('database.default') === 'sqlite';
    }

    /**
     * 当前数据表前缀
     */
    public static function prefix(): string
    {
        return (string)config('database.connections.' . config('database.default') . '.prefix');
    }

    /**
     * 判断数据表是否存在
     */
    public static function tableExists(string $table): bool
    {
        $name = self::prefix() . $table;
        if (self::isSqlite()) {
            $res = Db::query("SELECT name FROM sqlite_master WHERE type='table' AND name=?", [$name]);
        } else {
            $res = Db::query("SHOW TABLES LIKE '" . addslashes($name) . "'");
        }
        return !empty($res);
    }

    /**
     * 数据库版本信息
     */
    public static function version(): string
    {
        if (self::isSqlite()) {
            $row = Db::query('SELECT sqlite_version() AS v');
            return 'SQLite ' . ($row[0]['v'] ?? '');
        }
        $row = Db::query('SELECT version() AS v');
        return 'MySQL ' . ($row[0]['v'] ?? '');
    }

    /**
     * 回收数据表空间（MySQL: OPTIMIZE TABLE；SQLite: VACUUM）
     */
    public static function optimizeTable(string $table): void
    {
        if (self::isSqlite()) {
            Db::execute('VACUUM');
        } else {
            Db::execute('OPTIMIZE TABLE `' . self::prefix() . $table . '`');
        }
    }

    /**
     * 读取 SQL 文件并拆分为语句，替换表前缀，按数据库类型转换语法
     *
     * @param string $file   SQL 文件路径
     * @param string $prefix 表前缀
     * @param bool   $sqlite 是否转换为 SQLite 语法
     * @return string[]
     */
    public static function loadSqlFile(string $file, string $prefix, bool $sqlite): array
    {
        $result = [];
        foreach (explode(';', file_get_contents($file)) as $sql) {
            $sql = trim($sql);
            if ($sql === '') continue;
            $sql = str_replace('dnsmgr_', $prefix, $sql);
            if ($sqlite) {
                array_push($result, ...self::toSqlite($sql));
            } else {
                $result[] = $sql;
            }
        }
        return $result;
    }

    /**
     * 将一条 MySQL 语句转换为 SQLite 语句（可能拆分为多条，无法转换的返回空数组）
     *
     * @return string[]
     */
    public static function toSqlite(string $sql): array
    {
        if (preg_match('/^CREATE\s+TABLE/i', $sql)) {
            return self::convertCreateTable($sql);
        }
        if (preg_match('/^ALTER\s+TABLE\s+(`?)(\w+)\1\s+(.+)$/is', $sql, $m)) {
            return self::convertAlterTable($m[2], $m[3]);
        }
        return [$sql];
    }

    private static function convertCreateTable(string $sql): array
    {
        if (!preg_match('/^(CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?)`?(\w+)`?\s*\((.*)\)([^)]*)$/is', $sql, $m)) {
            return [$sql];
        }
        [, $head, $table, $body, $options] = $m;

        $columns = [];
        $indexes = [];
        $primary = null;
        $autoincColumn = null;
        foreach (self::splitDefinitions($body) as $def) {
            if (preg_match('/^PRIMARY\s+KEY\s*\((.+)\)$/is', $def, $pm)) {
                $primary = trim($pm[1]);
            } elseif (preg_match('/^(UNIQUE\s+)?(?:KEY|INDEX)\s+`?(\w+)`?\s*\((.+)\)$/is', $def, $km)) {
                $indexes[] = self::buildIndex($table, $km[2], $km[3], !empty($km[1]));
            } else {
                if (preg_match('/\bAUTO_INCREMENT\b/i', $def) && preg_match('/^`?(\w+)`?/', $def, $cm)) {
                    $autoincColumn = $cm[1];
                    $columns[] = '`' . $autoincColumn . '` INTEGER PRIMARY KEY AUTOINCREMENT';
                } else {
                    $columns[] = self::convertColumn($def);
                }
            }
        }
        if ($primary !== null && $autoincColumn === null) {
            $columns[] = 'PRIMARY KEY (' . $primary . ')';
        }

        $result = [$head . '`' . $table . '` (' . "\n  " . implode(",\n  ", $columns) . "\n)"];
        array_push($result, ...$indexes);

        // 自增起始值，如 AUTO_INCREMENT=1000
        if ($autoincColumn !== null && preg_match('/AUTO_INCREMENT\s*=\s*(\d+)/i', $options, $am) && $am[1] > 1) {
            $result[] = "INSERT INTO sqlite_sequence (name, seq) SELECT '" . $table . "', " . ($am[1] - 1)
                . " WHERE NOT EXISTS (SELECT 1 FROM sqlite_sequence WHERE name='" . $table . "')";
        }
        return $result;
    }

    private static function convertAlterTable(string $table, string $body): array
    {
        $result = [];
        foreach (self::splitDefinitions($body) as $def) {
            if (preg_match('/^ADD\s+(UNIQUE\s+)?(?:KEY|INDEX)\s+`?(\w+)`?\s*\((.+)\)$/is', $def, $km)) {
                $result[] = self::buildIndex($table, $km[2], $km[3], !empty($km[1]));
            } elseif (preg_match('/^ADD\s+(?:COLUMN\s+)?(.+)$/is', $def, $cm)) {
                $column = preg_replace('/\s+(AFTER\s+`?\w+`?|FIRST)\s*$/i', '', trim($cm[1]));
                $result[] = 'ALTER TABLE `' . $table . '` ADD COLUMN ' . self::convertColumn($column);
            }
            // CHANGE / MODIFY / DROP 等仅用于兼容旧版 MySQL 表结构，SQLite 新装时无需执行
        }
        return $result;
    }

    /**
     * 转换列定义：去掉 SQLite 不支持的修饰
     */
    private static function convertColumn(string $def): string
    {
        $def = preg_replace('/\s+UNSIGNED\b/i', '', $def);
        $def = preg_replace('/\s+(CHARACTER\s+SET|CHARSET|COLLATE)\s+\w+/i', '', $def);
        $def = preg_replace("/\s+COMMENT\s+'(?:[^'\\\\]|\\\\.)*'/i", '', $def);
        $def = preg_replace('/\s+ON\s+UPDATE\s+CURRENT_TIMESTAMP(\(\))?/i', '', $def);
        return trim($def);
    }

    private static function buildIndex(string $table, string $name, string $columns, bool $unique): string
    {
        // SQLite 索引名在整个库内唯一，需带上表名
        return 'CREATE ' . ($unique ? 'UNIQUE ' : '') . 'INDEX IF NOT EXISTS `' . $table . '_' . $name . '` ON `' . $table . '` (' . trim($columns) . ')';
    }

    /**
     * 按顶层逗号拆分定义（忽略括号和引号内的逗号）
     *
     * @return string[]
     */
    private static function splitDefinitions(string $body): array
    {
        $parts = [];
        $depth = 0;
        $quote = null;
        $buf = '';
        $len = strlen($body);
        for ($i = 0; $i < $len; $i++) {
            $ch = $body[$i];
            if ($quote !== null) {
                $buf .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $buf .= $body[++$i];
                } elseif ($ch === $quote) {
                    $quote = null;
                }
                continue;
            }
            if ($ch === "'" || $ch === '"') {
                $quote = $ch;
            } elseif ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth--;
            } elseif ($ch === ',' && $depth === 0) {
                $parts[] = trim($buf);
                $buf = '';
                continue;
            }
            $buf .= $ch;
        }
        if (trim($buf) !== '') {
            $parts[] = trim($buf);
        }
        return $parts;
    }
}
