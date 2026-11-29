<?php
declare(strict_types=1);

namespace Atlas\Core;

use DateTime;
use DateTimeZone;
use PDO;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $c = (array) Config::get('db', []);
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $c['host'] ?? '127.0.0.1',
            (int) ($c['port'] ?? 3306),
            $c['name'] ?? 'atlas',
            $c['charset'] ?? 'utf8mb4'
        );

        $pdo = new PDO($dsn, (string) ($c['user'] ?? 'root'), (string) ($c['pass'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // Đồng bộ múi giờ MySQL với PHP để NOW()/CURRENT_TIMESTAMP khớp giờ Việt Nam
        $offset = (new DateTime('now', new DateTimeZone((string) Config::get('app.timezone', 'UTC'))))->format('P');
        $pdo->exec("SET time_zone = '" . $offset . "'");

        return self::$pdo = $pdo;
    }

    /** Dùng cho test: gắn một PDO có sẵn. */
    public static function setConnection(?PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    /**
     * Chạy $fn trong transaction. Lồng nhau an toàn (đã trong transaction thì dùng luôn).
     * Ném lỗi => rollback.
     */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::connection();

        if ($pdo->inTransaction()) {
            return $fn($pdo);
        }

        $pdo->beginTransaction();
        try {
            $result = $fn($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
