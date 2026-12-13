<?php
declare(strict_types=1);
namespace Atlas\Repositories;
use Atlas\Core\Database;
final class ProductRepository {
    public function featured(int $limit=8): array {
        $st=Database::connection()->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.is_active=1 ORDER BY p.is_featured DESC,p.id DESC LIMIT ?');
        $st->bindValue(1,$limit,\PDO::PARAM_INT); $st->execute(); return array_map(fn($r)=>(object)$r,$st->fetchAll());
    }
    public function search(array $filters=[], int $page=1, int $perPage=12): array {
        $where=['p.is_active=1']; $args=[];
        if (!empty($filters['q'])) { $where[]='(p.name LIKE ? OR p.description LIKE ?)'; $q='%'.$filters['q'].'%'; $args[]=$q; $args[]=$q; }
        if (!empty($filters['category_id'])) { $where[]='p.category_id=?'; $args[]=(int)$filters['category_id']; }
        $sql=' FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE '.implode(' AND ',$where);
        $pdo=Database::connection(); $st=$pdo->prepare('SELECT COUNT(*)'.$sql); $st->execute($args); $total=(int)$st->fetchColumn();
        $offset=max(0,($page-1)*$perPage); $orderBy=match((string)($filters['sort']??'featured')) {'low'=>'COALESCE(NULLIF(p.sale_price,0),p.price) ASC, p.id DESC','high'=>'COALESCE(NULLIF(p.sale_price,0),p.price) DESC, p.id DESC','name'=>'p.name ASC','new'=>'p.id DESC',default=>'p.is_featured DESC,p.id DESC'}; $st=$pdo->prepare('SELECT p.*, c.name AS category_name'.$sql.' ORDER BY '.$orderBy.' LIMIT '.$perPage.' OFFSET '.$offset); $st->execute($args);
        return ['items'=>array_map(function($r){$o=(object)$r;$o->stockQuantity=(int)$r['stock_quantity'];return $o;},$st->fetchAll()),'total'=>$total];
    }
    public function findBySlug(string $slug): ?object { $st=Database::connection()->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.is_active=1 LIMIT 1'); $st->execute([$slug]); $r=$st->fetch(); return $r?(object)$r:null; }
    public function findById(int $id): ?object { $st=Database::connection()->prepare('SELECT * FROM products WHERE id=? LIMIT 1'); $st->execute([$id]); $r=$st->fetch(); if(!$r)return null; $o=(object)$r; $o->stockQuantity=(int)$r['stock_quantity']; return $o; }
    public function adminSearch(array $filters=[],int $page=1): array {
        $where=['1=1'];$args=[]; if(!empty($filters['q'])){$where[]='name LIKE ?';$args[]='%'.$filters['q'].'%';}
        if(($filters['stock']??'')==='low')$where[]='stock_quantity <= 5'; elseif(($filters['stock']??'')==='out')$where[]='stock_quantity = 0'; elseif(($filters['stock']??'')==='in')$where[]='stock_quantity > 0';
        $pdo=Database::connection();$sql=' FROM products WHERE '.implode(' AND ',$where);$st=$pdo->prepare('SELECT COUNT(*)'.$sql);$st->execute($args);$total=(int)$st->fetchColumn();
        $st=$pdo->prepare('SELECT *'.$sql.' ORDER BY id DESC LIMIT 20 OFFSET '.max(0,($page-1)*20));$st->execute($args);return ['items'=>array_map(function($r){$o=(object)$r;$o->stockQuantity=(int)$r['stock_quantity'];return $o;},$st->fetchAll()),'total'=>$total];
    }
}
