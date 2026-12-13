<?php
declare(strict_types=1);
namespace Atlas\Controllers\Shop;
use Atlas\Core\{Csrf,Request,Response,Session,View};
use Atlas\Repositories\ProductRepository;
final class CartController {
    private function cart(): array { $c=Session::get('cart',[]); return is_array($c)?$c:[]; }
    public function index(Request $r): void {
        $cart=$this->cart();$items=[];$total=0;$repo=new ProductRepository();
        foreach($cart as $id=>$qty){$p=$repo->findById((int)$id);if(!$p||!(int)$p->is_active)continue;$qty=max(1,(int)$qty);$price=(int)($p->sale_price ?: $p->price);$line=$price*$qty;$total+=$line;$items[]=['product'=>$p,'quantity'=>$qty,'price'=>$price,'line_total'=>$line];}
        View::render('shop/cart/index',['title'=>'Giỏ hàng','items'=>$items,'total'=>$total]);
    }
    public function add(Request $r): void {
        Csrf::verify($r);$id=(int)$r->input('product_id');$qty=max(1,min(99,(int)$r->input('quantity',1)));$p=(new ProductRepository())->findById($id);
        if(!$p||!(int)$p->is_active){Session::flash('error','Sản phẩm không tồn tại.');Response::redirect('/products');return;}
        $cart=$this->cart();$cart[$id]=min(99,($cart[$id]??0)+$qty);Session::set('cart',$cart);Session::flash('success','Đã thêm sản phẩm vào giỏ hàng.');Response::redirect('/cart');
    }
    public function update(Request $r): void {
        Csrf::verify($r);$cart=$this->cart();$quantities=$r->input('quantities',[]);if(is_array($quantities)){foreach($quantities as $id=>$qty){$id=(int)$id;$qty=(int)$qty;if($qty<=0)unset($cart[$id]);else $cart[$id]=min(99,$qty);}}Session::set('cart',$cart);Session::flash('success','Đã cập nhật giỏ hàng.');Response::redirect('/cart');
    }
    public function remove(Request $r): void {
        Csrf::verify($r);$cart=$this->cart();unset($cart[(int)$r->param('id')]);Session::set('cart',$cart);Response::redirect('/cart');
    }
}
