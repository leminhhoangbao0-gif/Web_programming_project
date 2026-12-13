<?php
declare(strict_types=1);
namespace Atlas\Repositories;
use Atlas\Core\Database;
final class CategoryRepository {
    public function tree(bool $activeOnly = true): array {
        $sql = 'SELECT id, parent_id, name, slug, description FROM categories' . ($activeOnly ? ' WHERE is_active=1' : '') . ' ORDER BY sort_order, name';
        $rows = Database::connection()->query($sql)->fetchAll();
        $items = [];
        foreach ($rows as $r) { $o=(object)$r; $o->id=(int)$r['id']; $o->parent_id=$r['parent_id']===null?null:(int)$r['parent_id']; $o->children=[]; $items[$o->id]=$o; }
        $tree=[];
        foreach ($items as $o) { if ($o->parent_id && isset($items[$o->parent_id])) $items[$o->parent_id]->children[]=$o; else $tree[]=$o; }
        return $tree;
    }
    public function findBySlug(string $slug): ?object {
        $st=Database::connection()->prepare('SELECT * FROM categories WHERE slug=? AND is_active=1 LIMIT 1'); $st->execute([$slug]); $r=$st->fetch(); return $r?(object)$r:null;
    }
}
