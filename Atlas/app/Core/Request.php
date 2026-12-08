<?php
declare(strict_types=1);

namespace Atlas\Core;

final class Request
{
    private array $query;
    private array $body;
    private array $params = [];

    public function __construct(array $query = [], array $body = [])
    {
        $this->query = $query;
        $this->body = $body;
    }

    public static function capture(): self
    {
        $body = $_POST;
        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        if (str_contains((string) $contentType, 'application/json')) {
            $decoded = json_decode((string) file_get_contents('php://input'), true);
            if (is_array($decoded)) {
                $body = $decoded;
            }
        }
        return new self($_GET, $body);
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    public function isJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        return str_contains((string) $accept, 'application/json') || str_contains((string) $contentType, 'application/json');
    }

    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return $path !== '/' ? rtrim($path, '/') : '/';
    }

    public function rawBody(): string
    {
        return (string) file_get_contents('php://input');
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$key]) && is_string($_SERVER[$key])) {
            return $_SERVER[$key];
        }
        // Stripe-Signature etc may be passed through different keys
        if ($name === 'Stripe-Signature' && isset($_SERVER['HTTP_STRIPE_SIGNATURE'])) {
            return (string) $_SERVER['HTTP_STRIPE_SIGNATURE'];
        }
        return $default;
    }
}
