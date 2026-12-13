<?php
namespace Atlas\Controllers\Admin;

use Atlas\Core\{Csrf, Paginator, Request, Response, Session, Validator, View};
use Atlas\Repositories\ProductRepository;
use Atlas\Services\{AuthService, InventoryService};

final class InventoryController
{
    public function index(Request $r): void
    {
        $filters = array_intersect_key($_GET, array_flip(['q', 'stock']));
        $page = max(1, (int)$r->query('page', 1));
        $result = (new ProductRepository())->adminSearch($filters, $page);
        View::render('admin/inventory/index', [
            'products' => $result['items'], 'filters' => $filters, 'paginator' => new Paginator($result['total'], $page, 20),
        ], 'admin');
    }

    public function adjust(Request $r): void
    {
        Csrf::verify($r);
        $pid = (int)$r->param('productId');
        $v = (new Validator($r->all()))->required('delta', 'Change')->integer('delta', 'Change')->maxLength('note', 255, 'Note');
        if (!$v->passes() || (int)$r->input('delta') === 0) {
            Session::flash('error', $v->errors()['delta'] ?? 'Change must not be 0.');
            Response::redirect('/admin/inventory');
        }
        try {
            $new = (new InventoryService())->adjust($pid, (int)$r->input('delta'), (new AuthService())->currentUser()->id, (string)$r->input('note'));
            Session::flash('success', "Stock updated to $new.");
        } catch (\DomainException $e) {
            Session::flash('error', error_message($e->getMessage()));
        }
        Response::redirect('/admin/inventory');
    }

    public function history(Request $r): void
    {
        $product = (new ProductRepository())->findById((int)$r->param('productId')) ?? Response::notFound();
        View::render('admin/inventory/history', [
            'product' => $product, 'movements' => (new InventoryService())->history($product->id),
        ], 'admin');
    }
}
