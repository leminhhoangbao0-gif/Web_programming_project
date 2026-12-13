<?php
declare(strict_types=1);

namespace Atlas\Core;

final class Paginator
{
    private int $total;
    private int $page;
    private int $perPage;

    public function __construct(int $total, int $page, int $perPage)
    {
        $this->total   = max(0, $total);
        $this->perPage = max(1, $perPage);
        $this->page    = min(max(1, $page), $this->pages());
    }

    public function page(): int
    {
        return $this->page;
    }

    public function pages(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function render(string $path, array $query = []): string
    {
        if ($this->pages() <= 1) {
            return '';
        }

        unset($query['page']);
        $query = array_filter($query, static fn($v) => $v !== null && $v !== '');
        $link  = fn(int $p): string => url($path, $query + ['page' => $p]);

        $html = '<nav class="pagination" aria-label="Phân trang"><ul>';
        $html .= $this->page > 1
            ? '<li><a href="' . e($link($this->page - 1)) . '">&laquo; Trước</a></li>'
            : '<li class="is-disabled"><span>&laquo; Trước</span></li>';

        $last = 0;
        foreach ($this->visiblePages() as $p) {
            if ($last && $p > $last + 1) {
                $html .= '<li class="is-gap"><span>…</span></li>';
            }
            $html .= $p === $this->page
                ? '<li class="is-active"><span>' . $p . '</span></li>'
                : '<li><a href="' . e($link($p)) . '">' . $p . '</a></li>';
            $last = $p;
        }

        $html .= $this->page < $this->pages()
            ? '<li><a href="' . e($link($this->page + 1)) . '">Sau &raquo;</a></li>'
            : '<li class="is-disabled"><span>Sau &raquo;</span></li>';

        return $html . '</ul></nav>';
    }

    private function visiblePages(): array
    {
        $pages = [1, $this->pages()];
        for ($p = $this->page - 2; $p <= $this->page + 2; $p++) {
            if ($p >= 1 && $p <= $this->pages()) {
                $pages[] = $p;
            }
        }
        $pages = array_unique($pages);
        sort($pages);
        return $pages;
    }
}
