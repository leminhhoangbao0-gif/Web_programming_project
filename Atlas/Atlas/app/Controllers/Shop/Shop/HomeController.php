<?php
declare(strict_types=1);

namespace Atlas\Controllers\Shop;

use Atlas\Core\Request;
use Atlas\Core\View;
use Atlas\Repositories\CatalogQuery;
use Atlas\Repositories\CategoryRepository;

final class HomeController
{
    public function index(Request $req): void
    {
        $catalog = new CatalogQuery();

        View::render('shop/home/index', [
            'title'      => 'Trang chủ',
            'featured'   => $catalog->featured(5),
            'newest'     => $catalog->newest(8),
            'categories' => (new CategoryRepository())->tree(true),
            'extraCss'   => ['/assets/css/shop/catalog.css'],
            'extraJs'    => ['/assets/js/catalog.js'],
        ]);
    }
}
