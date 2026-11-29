<?php
declare(strict_types=1);

namespace Atlas\Core;

final class Request
{
    private static ?self $current = null;

    private array $params = [];
    private ?array $body = null;

    public function __construct(
        private string $method,
        private string $path,
        private array $query = [],
        private array $post = [],
        private array $files = [],
        private array $server = [],
        private string $rawBody = ''
    ) {
        $this->method = strtoupper($method);
    }

    public static function capture(): self
    {
        $uri  = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $path = rawurldecode(is_string($path) ? $path : '/');

        return self::$current = new self(
            (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            self::normalizePath($path),
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER,
            (string) file_get_contents('php://input')
        );
    }

    /** Request đang xử lý (null nếu chưa capture). */
    public static function current(): ?self
    {
        return self::$current;
    }

    public static function setCurrent(?self $request): void
    {
        self::$current = $request;
    }

    /** Bỏ thư mục con (base) khỏi path để Router chỉ thấy "/admin/login", "/cart"... */
    private static function normalizePath(string $path): string
    {
        $base  = app_base();
        $cands = array_unique([$base, (string) preg_replace('#/public$#', '', $base)]);
        usort($cands, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));

        foreach ($cands as $candidate) {
            if ($candidate !== '' && ($path === $candidate || str_starts_with($path, $candidate . '/'))) {
                $path = substr($path, strlen($candidate));
                break;
            }
        }

        return '/' . trim($path, '/');
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function queryAll(): array
    {
        return $this->query;
    }

    /** Body của POST (form hoặc JSON). */
    public function all(): array
    {
        if ($this->body === null) {
            $contentType = strtolower((string) ($this->server['CONTENT_TYPE'] ?? ''));
            if (str_contains($contentType, 'application/json')) {
                $decoded    = json_decode($this->rawBody, true);
                $this->body = is_array($decoded) ? $decoded : [];
            } else {
                $this->body = $this->post;
            }
        }

        return $this->body;
    }

    /** Ưu tiên body, sau đó tới query string. */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $this->query[$key] ?? $default;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function setParams(array $params): self
    {
        $this->params = $params;
        return $this;
    }

    public function files(): array
    {
        return $this->files;
    }

    public function header(string $name, string $default = ''): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return (string) ($this->server[$key] ?? $default);
    }

    public function isJson(): bool
    {
        $accept = strtolower((string) ($this->server['HTTP_ACCEPT'] ?? ''));
        $ctype  = strtolower((string) ($this->server['CONTENT_TYPE'] ?? ''));
        $xhr    = strtolower((string) ($this->server['HTTP_X_REQUESTED_WITH'] ?? ''));

        return str_contains($accept, 'application/json')
            || str_contains($ctype, 'application/json')
            || $xhr === 'xmlhttprequest';
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '');
    }
}
