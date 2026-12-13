<?php
declare(strict_types=1);

namespace Atlas\Controllers\Shop;

use Atlas\Core\Config;
use Atlas\Core\Paginator;
use Atlas\Core\Request;
use Atlas\Core\Response;
use Atlas\Core\View;
use Atlas\Repositories\CatalogQuery;
use Atlas\Repositories\CategoryRepository;
use Atlas\Repositories\ReviewRepository;
use Atlas\Services\AuthService;

final class CatalogController
{
    private CatalogQuery $catalog;
    private CategoryRepository $categories;

    public function __construct()
    {
        $this->catalog    = new CatalogQuery();
        $this->categories = new CategoryRepository();
    }

    public function index(Request $req): void
    {
        $this->renderList($req, null);
    }

    public function category(Request $req): void
    {
        $category = $this->categories->findBySlug((string) $req->param('slug'));
        if ($category === null || !$category->isActive) {
            Response::notFound();
        }
        $this->renderList($req, $category);
    }

    public function show(Request $req): void
    {
        $product = $this->catalog->findPublicBySlug((string) $req->param('slug'));
        if ($product === null) {
            Response::notFound();
        }

        $reviews = new ReviewRepository();
        $user = (new AuthService())->currentUser();
        $canReview = false;
        $hasReviewed = false;
        if ($user !== null && $user->role === 'customer') {
            $hasReviewed = $reviews->findByUserAndProduct($user->id, $product->id) !== null;
            $canReview = !$hasReviewed && $reviews->canReview($user->id, $product->id);
        }

        View::render('shop/catalog/show', [
            'title'       => $product->name,
            'product'     => $product,
            'breadcrumb'  => $this->breadcrumb($product->categoryId),
            'related'     => $this->catalog->related($product, 4),
            'reviews'     => $reviews->listVisibleForProduct($product->id),
            'reviewStats' => $reviews->stats($product->id),
            'canReview'   => $canReview,
            'hasReviewed' => $hasReviewed,
            'isLoggedIn'  => $user !== null,
            'extraCss'    => ['/assets/css/shop/catalog.css'],
            'extraJs'     => ['/assets/js/catalog.js'],
        ]);
    }

    private function breadcrumb(int $categoryId): array
    {
        $path = [];
        $guard = 0;
        while ($categoryId > 0 && $guard++ < 20) {
            $category = $this->categories->findById($categoryId);
            if ($category === null) {
                break;
            }
            array_unshift($path, $category);
            $categoryId = (int) $category->parentId;
        }
        return $path;
    }

    private function renderList(Request $req, ?object $category): void
    {
        $filters = [
            'q'         => (string) $req->query('q', ''),
            'price_min' => (string) $req->query('price_min', ''),
            'price_max' => (string) $req->query('price_max', ''),
            'sort'      => (string) $req->query('sort', 'newest'),
            'in_stock'  => $req->query('in_stock') === '1' ? '1' : '',
            'category'  => (string) $req->query('category', ''),
        ];

        $categoryId = $category?->id ?? (int) $filters['category'];
        $perPage = (int) Config::get('shop.per_page', 12);
        $page    = max(1, (int) $req->query('page', 1));
        $result  = $this->catalog->search($filters + ['category_id' => $categoryId], $page, $perPage);

        $basePath = $category ? '/category/' . $category->slug : '/products';
        $title = $category ? $category->name : ($filters['q'] !== '' ? 'Kết quả cho "' . $filters['q'] . '"' : 'Tất cả sản phẩm');

        View::render('shop/catalog/index', [
            'title'          => $title,
            'products'       => $result['items'],
            'paginator'      => new Paginator($result['total'], $page, $perPage),
            'filters'        => $filters,
            'basePath'       => $basePath,
            'category'       => $category,
            'activeCategory' => $categoryId,
            'categoryTree'   => $this->categories->tree(true),
            'breadcrumb'     => $category ? $this->breadcrumb($category->id) : [],
            'extraCss'       => ['/assets/css/shop/catalog.css'],
            'extraJs'        => ['/assets/js/catalog.js'],
        ]);
    }
}
