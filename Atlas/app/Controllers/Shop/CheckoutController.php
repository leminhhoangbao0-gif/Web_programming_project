<?php
declare(strict_types=1);
namespace Atlas\Controllers\Shop;
use Atlas\Core\{Csrf,Request,Response,Session,Validator,View,Database};
use Atlas\Repositories\{ProductRepository,OrderRepository,AddressRepository};
use Atlas\Services\AuthService;
final class CheckoutController {
    public function index(Request $r): void {
        $user=(new AuthService())->currentUser();if(!$user){Response::redirect('/login?redirect=%2Fcheckout');return;}
        $cart=Session::get('cart',[]);if(!$cart){Session::flash('error','Giỏ hàng đang trống.');Response::redirect('/cart');return;}
        $addresses=(new AddressRepository())->listByUser($user->id);
        View::render('shop/checkout/index',['title'=>'Thanh toán','user'=>$user,'addresses'=>$addresses,'items'=>$this->items($cart),'total'=>$this->total($cart)]);
    }
    public function place(Request $r): void {
        Csrf::verify($r);$user=(new AuthService())->currentUser();if(!$user){Response::redirect('/login?redirect=%2Fcheckout');return;}
        $cart=Session::get('cart',[]);if(!$cart){Response::redirect('/cart');return;}
        $v=(new Validator($r->all()))->required('ship_name','Tên người nhận')->maxLength('ship_name',100,'Tên người nhận')->required('ship_phone','Số điện thoại')->phoneVn('ship_phone','Số điện thoại')->required('ship_address','Địa chỉ giao hàng')->maxLength('ship_address',500,'Địa chỉ');
        if(!$v->passes()){Session::flash('errors',$v->errors());Session::flash('old',$r->all());Response::redirect('/checkout');return;}
        $items=$this->items($cart);if(!$items){Response::redirect('/cart');return;}
        $total=array_sum(array_column($items,'line_total'));
        $id=(new OrderRepository())->create(['user_id'=>$user->id,'subtotal'=>$total,'shipping_fee'=>0,'discount_amount'=>0,'tax_amount'=>0,'total'=>$total,'ship_name'=>(string)$r->input('ship_name'),'ship_phone'=>(string)$r->input('ship_phone'),'ship_address'=>(string)$r->input('ship_address'),'delivery_option'=>'standard','payment_method'=>'cod','customer_note'=>(string)$r->input('customer_note')],$items);
        Session::set('cart',[]);$order=(new OrderRepository())->findById($id);
        Session::flash('success','Đặt hàng thành công. Mã đơn: '.$order->orderCode);Response::redirect('/account/orders');
    }
    private function items(array $cart): array {
        $repo=new ProductRepository();$out=[];
        foreach($cart as $id=>$qty){$p=$repo->findById((int)$id);if(!$p||!(int)$p->is_active)continue;$qty=max(1,(int)$qty);$price=(int)($p->sale_price?:$p->price);$out[]=['product'=>$p,'product_id'=>(int)$p->id,'product_name'=>$p->name,'unit_price'=>$price,'quantity'=>$qty,'line_total'=>$price*$qty];}
        return $out;
    }
    private function total(array $cart): int {return array_sum(array_column($this->items($cart),'line_total'));}
}
