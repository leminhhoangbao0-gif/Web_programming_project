<?php
declare(strict_types=1);

namespace Atlas\Middleware;

use Atlas\Core\Request;

interface Middleware
{
    /** Chặn request bằng Response::redirect/error/forbidden (không return), hoặc return để đi tiếp. */
    public function handle(Request $r): void;
}
