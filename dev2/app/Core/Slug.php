<?php
declare(strict_types=1);

namespace Atlas\Core;

use PDO;

final class Slug
{
    private const TABLES = ['categories', 'products'];

    /** "Điện thoại & Máy tính bảng" -> "dien-thoai-may-tinh-bang" */
    public static function make(string $text): string
    {
        $t = mb_strtolower(trim($text), 'UTF-8');

        $map = [
            '/[àáạảãâầấậẩẫăằắặẳẵ]/u' => 'a',
            '/[èéẹẻẽêềếệểễ]/u'       => 'e',
            '/[ìíịỉĩ]/u'             => 'i',
            '/[òóọỏõôồốộổỗơờớợởỡ]/u' => 'o',
            '/[ùúụủũưừứựửữ]/u'       => 'u',
            '/[ỳýỵỷỹ]/u'             => 'y',
            '/đ/u'                   => 'd',
            '/\p{Mn}/u'              => '', // dấu tổ hợp còn sót (NFD)
        ];
        foreach ($map as $pattern => $replacement) {
            $t = (string) preg_replace($pattern, $replacement, $t);
        }

        $t = trim((string) preg_replace('/[^a-z0-9]+/', '-', $t), '-');

        return $t === '' ? 'item' : substr($t, 0, 120);
    }

    /** Thêm hậu tố -2, -3... nếu slug đã tồn tại trong bảng. */
    public static function unique(PDO $pdo, string $table, string $base, ?int $ignoreId = null): string
    {
        if (!in_array($table, self::TABLES, true)) {
            throw new \InvalidArgumentException('Invalid table for slug.');
        }

        $slug = $base;
        $i    = 2;
        while (self::exists($pdo, $table, $slug, $ignoreId)) {
            $slug = substr($base, 0, 110) . '-' . $i++;
        }

        return $slug;
    }

    private static function exists(PDO $pdo, string $table, string $slug, ?int $ignoreId): bool
    {
        $sql    = "SELECT 1 FROM {$table} WHERE slug = :slug";
        $params = ['slug' => $slug];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :ignore_id';
            $params['ignore_id'] = $ignoreId;
        }

        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }
}
