<?php
declare(strict_types=1);
namespace Atlas\Controllers\Admin;
use Atlas\Core\{Csrf,Database,Request,Response,Session,View};
final class CategoryController {
    public function index(Request $r): void {$rows=Database::connection()->query('SELECT c.*,p.name AS parent_name FROM categories c LEFT JOIN categories p ON p.id=c.parent_id ORDER BY c.sort_order,c.name')->fetchAll();View::render('admin/categories/index',['title'=>'Danh mục','categories'=>$rows],'admin');}
    public function store(Request $r): void {Csrf::verify($r);$name=trim((string)$r->input('name'));if($name===''){Session::flash('error','Tên danh mục không được để trống.');Response::redirect('/admin/categories');return;}$slug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',iconv('UTF-8','ASCII//TRANSLIT',$name)),'-'));$st=Database::connection()->prepare('INSERT INTO categories(name,slug,parent_id,sort_order,is_active) VALUES(?,?,?,?,1)');$st->execute([$name,$slug,(int)$r->input('parent_id')?:null,(int)$r->input('sort_order')]);Session::flash('success','Đã thêm danh mục.');Response::redirect('/admin/categories');}
    public function toggle(Request $r): void {Csrf::verify($r);Database::connection()->prepare('UPDATE categories SET is_active=IF(is_active=1,0,1) WHERE id=?')->execute([(int)$r->param('id')]);Response::redirect('/admin/categories');}
}
