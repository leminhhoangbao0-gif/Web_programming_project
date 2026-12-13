<?php
declare(strict_types=1);
namespace Atlas\Controllers\Admin;
use Atlas\Core\{Csrf,Database,Request,Response,Session,View};
use Atlas\Repositories\ProductRepository;
final class ProductController {
    public function index(Request $r): void {
        $filters=['q'=>trim((string)$r->query('q','')),'stock'=>(string)$r->query('stock','')];
        $page=max(1,(int)$r->query('page',1));$result=(new ProductRepository())->adminSearch($filters,$page);
        View::render('admin/products/index',['title'=>'Sản phẩm','products'=>$result['items'],'filters'=>$filters],'admin');
    }
    public function create(Request $r): void { $cats=Database::connection()->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();View::render('admin/products/form',['title'=>'Thêm sản phẩm','product'=>null,'categories'=>$cats],'admin');}
    public function store(Request $r): void {
        Csrf::verify($r);try{$data=$this->data($r);}catch(\RuntimeException $e){Session::flash('error',$e->getMessage());Response::redirect('/admin/products/create');return;}if(!$data){Response::redirect('/admin/products/create');return;}
        $st=Database::connection()->prepare('INSERT INTO products(category_id,name,slug,sku,description,price,sale_price,image_url,stock_quantity,status,is_active,is_featured) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute($data);Session::flash('success','Đã thêm sản phẩm.');Response::redirect('/admin/products');
    }
    public function edit(Request $r): void {
        $p=(new ProductRepository())->findById((int)$r->param('id'));if(!$p){Response::notFound();return;}
        $cats=Database::connection()->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();View::render('admin/products/form',['title'=>'Sửa sản phẩm','product'=>$p,'categories'=>$cats],'admin');
    }
    public function update(Request $r): void {
        Csrf::verify($r);$id=(int)$r->param('id');try{$data=$this->data($r);}catch(\RuntimeException $e){Session::flash('error',$e->getMessage());Response::redirect('/admin/products/'.$id.'/edit');return;}if(!$data){Response::redirect('/admin/products/'.$id.'/edit');return;}
        $st=Database::connection()->prepare('UPDATE products SET category_id=?,name=?,slug=?,sku=?,description=?,price=?,sale_price=?,image_url=?,stock_quantity=?,status=?,is_active=?,is_featured=? WHERE id=?');
        $st->execute([...$data,$id]);Session::flash('success','Đã cập nhật sản phẩm.');Response::redirect('/admin/products');
    }
    public function toggle(Request $r): void {
        Csrf::verify($r);$id=(int)$r->param('id');Database::connection()->prepare("UPDATE products SET status=IF(is_active=1,'inactive','active'), is_active=1-is_active WHERE id=?")->execute([$id]);Session::flash('success','Đã cập nhật trạng thái sản phẩm.');Response::redirect('/admin/products');
    }
    private function imageUrl(Request $r): ?string {
        $current=trim((string)$r->input('image_url'));
        if(!isset($_FILES['image']) || !is_array($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return $current!==''?$current:null;
        $file=$_FILES['image'];
        if(($file['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK || (int)($file['size']??0)>3*1024*1024) throw new \RuntimeException('Ảnh không hợp lệ hoặc vượt quá 3MB.');
        $finfo=new \finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($file['tmp_name']);
        $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if(!isset($extensions[$mime])) throw new \RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.');
        $dir=dirname(__DIR__,3).'/public/uploads/products';
        if(!is_dir($dir)) mkdir($dir,0755,true);
        $name=bin2hex(random_bytes(12)).'.'.$extensions[$mime];
        if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new \RuntimeException('Không thể lưu ảnh tải lên.');
        return '/uploads/products/'.$name;
    }
    private function data(Request $r): ?array {
        $name=trim((string)$r->input('name'));$price=(int)$r->input('price');$stock=(int)$r->input('stock_quantity');
        if($name===''||$price<0||$stock<0){Session::flash('error','Vui lòng nhập tên, giá và tồn kho hợp lệ.');return null;}
        $slug=trim((string)$r->input('slug'));if($slug===''){$slug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',iconv('UTF-8','ASCII//TRANSLIT',$name)),'-'));}
        $active=$r->input('is_active')==='1'?1:0;
        return [(int)$r->input('category_id')?:null,$name,$slug,trim((string)$r->input('sku'))?:null,trim((string)$r->input('description')),(string)$price,(string)$r->input('sale_price')!==''?(int)$r->input('sale_price'):null,$this->imageUrl($r),$stock,$active?'active':'inactive',$active,$r->input('is_featured')==='1'?1:0];
    }
}
