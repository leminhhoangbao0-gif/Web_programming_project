<?php
declare(strict_types=1);
namespace Atlas\Controllers\Shop;
use Atlas\Core\{Request,Response,View,Csrf,Session};
use Atlas\Repositories\OrderRepository;
use Atlas\Services\{AuthService,OrderService};
final class AccountOrdersController {
    public function index(Request $r): void {
        $u=(new AuthService())->currentUser(); if(!$u){Response::redirect('/login');return;}
        $page=max(1,(int)$r->query('page',1)); $result=(new OrderRepository())->listByUser($u->id,$page);
        View::render('shop/account/orders',['title'=>'Đơn hàng của tôi','orders'=>$result['items'],'total'=>$result['total'],'page'=>$page]);
    }
    public function cancel(Request $r): void {
        Csrf::verify($r); $u=(new AuthService())->currentUser(); if(!$u){Response::redirect('/login');return;}
        try {(new OrderService())->cancelByCustomer((string)$r->param('code'),$u->id); Session::flash('success','Đã hủy đơn hàng.');}
        catch(\DomainException $e){Session::flash('error','Không thể hủy đơn hàng này.');}
        Response::redirect('/account/orders');
    }
}
