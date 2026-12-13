<?php
namespace Atlas\Models;

final class OrderStatus
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const SHIPPING = 'shipping';
    public const DELIVERED = 'delivered';
    public const CANCELLED = 'cancelled';

    private const NEXT = [
        self::PENDING   => [self::CONFIRMED, self::CANCELLED],
        self::CONFIRMED => [self::SHIPPING, self::CANCELLED],
        self::SHIPPING  => [self::DELIVERED],
        self::DELIVERED => [],
        self::CANCELLED => [],
    ];

    public static function all(): array { return array_keys(self::NEXT); }

    public static function allowedNext(string $from): array { return self::NEXT[$from] ?? []; }
    public static function canTransition(string $from, string $to): bool { return in_array($to, self::allowedNext($from), true); }
    public static function label(string $status): string { return ucfirst($status); }
    public static function badgeClass(string $status): string { return 'badge badge-' . $status; }

    public static function flow(): array { return [self::PENDING, self::CONFIRMED, self::SHIPPING, self::DELIVERED]; }
}
