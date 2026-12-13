<?php
declare(strict_types=1);
namespace Atlas\Controllers\Shop;

use Atlas\Core\{Paginator,Request,Response,Session,View};
use Atlas\Repositories\{CategoryRepository,ProductRepository};

final class ProductController
{
    public function index(Request $r): void
    {
        $filters = [
            'q' => trim((string)$r->query('q','')),
            'category_id' => (int)$r->query('category_id',0),
            'sort' => (string)$r->query('sort','featured'),
        ];
        $page = max(1,(int)$r->query('page',1));
        try {
            $result = (new ProductRepository())->search($filters,$page);
            $categories = (new CategoryRepository())->tree(true);
            View::render('shop/products/index',[
                'title'=>'Sản phẩm','products'=>$result['items'],'filters'=>$filters,
                'paginator'=>new Paginator($result['total'],$page,12),'categories'=>$categories,
            ]);
        } catch (\Throwable $e) {
            View::render('shop/products/index',[
                'title'=>'Sản phẩm','products'=>[],'filters'=>$filters,
                'paginator'=>new Paginator(0,$page,12),'categories'=>[],
                'dbError'=>true,
            ]);
        }
    }

    public function category(Request $r): void
    {
        $slug = (string)$r->param('slug');
        try {
            $category = (new CategoryRepository())->findBySlug($slug);
            if (!$category) { Response::notFound(); return; }
            $filters = ['category_id'=>(int)$category->id,'q'=>'','sort'=>(string)$r->query('sort','featured')];
            $page = max(1,(int)$r->query('page',1));
            $result = (new ProductRepository())->search($filters,$page);
            View::render('shop/products/index',[
                'title'=>$category->name,'products'=>$result['items'],'filters'=>$filters,
                'paginator'=>new Paginator($result['total'],$page,12),'category'=>$category,
                'categories'=>(new CategoryRepository())->tree(true),
            ]);
        } catch (\Throwable $e) {
            View::render('shop/products/index',[
                'title'=>'Danh mục','products'=>[],'filters'=>['category_id'=>0,'q'=>'','sort'=>'featured'],
                'paginator'=>new Paginator(0,1,12),'categories'=>[],'dbError'=>true,
            ]);
        }
    }

    public function show(Request $r): void
    {
        try {
            $product = (new ProductRepository())->findBySlug((string)$r->param('slug'));
            if (!$product) { Response::notFound(); return; }
            View::render('shop/products/show',['title'=>$product->name,'product'=>$product]);
        } catch (\Throwable $e) {
            Session::flash('error','Không thể tải sản phẩm. Vui lòng kiểm tra kết nối cơ sở dữ liệu.');
            Response::redirect('/products');
        }
    }
}
