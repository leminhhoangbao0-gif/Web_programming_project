<?php
declare(strict_types=1);
namespace Atlas\Core;
final class Paginator {
    public function __construct(public int $total, public int $page = 1, public int $perPage = 20) {}
    public function pages(): int { return max(1,(int)ceil($this->total/max(1,$this->perPage))); }
    public function render(string $path,array $filters=[]): string {
        $pages=$this->pages(); if($pages<=1)return '';
        $html='<nav class="pagination" aria-label="Pagination">';
        for($i=1;$i<=$pages;$i++){ $query=http_build_query(array_merge($filters,['page'=>$i]));$cls=$i===$this->page?' is-current':'';$html.='<a class="pagination__link'.$cls.'" href="'.htmlspecialchars($path.'?'.$query,ENT_QUOTES,'UTF-8').'">'.$i.'</a>'; }
        return $html.'</nav>';
    }
}
