<?php
declare(strict_types=1);

namespace Atlas\Core;

/** Giá trị form cũ (flash 'old'), chỉ đọc flash một lần mỗi request. Dùng qua helper old(). */
final class OldInput
{
    private static ?array $values = null;

    public static function get(string $key, mixed $default = ''): string
    {
        if (self::$values === null) {
            $flashed      = Session::flash('old');
            self::$values = is_array($flashed) ? $flashed : [];
        }

        $value = self::$values[$key] ?? $default;
        if (is_scalar($value)) {
            return (string) $value;
        }

        return is_scalar($default) ? (string) $default : '';
    }

    /** Dùng cho test / long-running process. */
    public static function reset(): void
    {
        self::$values = null;
    }
}
