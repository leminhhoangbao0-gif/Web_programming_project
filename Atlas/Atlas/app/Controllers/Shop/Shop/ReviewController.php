<?php
declare(strict_types=1);

namespace Atlas\Controllers\Shop;

use Atlas\Core\Csrf;
use Atlas\Core\Request;
use Atlas\Core\Response;
use Atlas\Core\Session;
use Atlas\Core\Validator;
use Atlas\Repositories\CatalogQuery;
use Atlas\Repositories\ReviewRepository;
use Atlas\Services\AuthService;

final class ReviewController
{
    public function store(Request $req): void
    {
        Csrf::verify($req);
        $slug    = (string) $req->param('slug');
        $product = (new CatalogQuery())->findPublicBySlug($slug);
        if ($product === null) {
            Response::notFound();
        }

        $back = '/product/' . $slug . '#reviews';
        $user = (new AuthService())->currentUser();
        $reviews = new ReviewRepository();

        if (!$reviews->canReview($user->id, $product->id)) {
            Session::flash('error', 'Bạn chỉ có thể đánh giá sản phẩm đã mua và đã được giao.');
            Response::redirect($back);
        }
        if ($reviews->findByUserAndProduct($user->id, $product->id) !== null) {
            Session::flash('error', 'Bạn đã đánh giá sản phẩm này rồi.');
            Response::redirect($back);
        }

        $v = (new Validator($req->all()))
            ->required('rating', 'Số sao')->integer('rating', 'Số sao', 1, 5)
            ->maxLength('comment', 2000, 'Nội dung');
        if (!$v->passes()) {
            Session::flash('errors', $v->errors());
            Session::flash('old', $req->all());
            Response::redirect($back);
        }

        $reviews->create($product->id, $user->id, (int) $req->input('rating'), (string) $req->input('comment', ''));
        Session::flash('success', 'Cảm ơn bạn đã đánh giá sản phẩm!');
        Response::redirect($back);
    }
}
