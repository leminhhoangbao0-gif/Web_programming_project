<?php
declare(strict_types=1);

namespace Atlas\Controllers\Admin;

use Atlas\Core\Csrf;
use Atlas\Core\Request;
use Atlas\Core\Response;
use Atlas\Core\Session;
use Atlas\Core\Validator;
use Atlas\Core\View;
use Atlas\Repositories\CategoryRepository;
use Atlas\Repositories\ProductRepository;
use Atlas\Services\ImageUploader;

final class ProductController
{
    private ProductRepository $products;
    private CategoryRepository $categories;
    private ImageUploader $uploader;

    public function __construct()
    {
        $this->categories = new CategoryRepository();
        $this->products   = new ProductRepository($this->categories);
        $this->uploader   = new ImageUploader();
    }

    // ------------------------------------------------------------ danh sách

    public function index(Request $req): void
    {
        $filters = [
            'q'           => trim((string) $req->query('q', '')),
            'category_id' => (int) $req->query('category_id', 0),
            'status'      => (string) $req->query('status', ''),
            'stock'       => (string) $req->query('stock', ''),
            'min_price'   => trim((string) $req->query('min_price', '')),
            'max_price'   => trim((string) $req->query('max_price', '')),
            'sort'        => (string) $req->query('sort', 'newest'),
        ];

        $result = $this->products->paginate($filters, (int) $req->query('page', 1), 15);

        // Giữ lại bộ lọc khi chuyển trang (bỏ giá trị rỗng)
        $query = array_filter($filters, static fn(mixed $v): bool => $v !== '' && $v !== 0 && $v !== 'newest');

        View::render('admin/products/index', [
            'title'      => 'Quản lý sản phẩm',
            'result'     => $result,
            'filters'    => $filters,
            'categories' => $this->categories->flat(),
            'pagination' => [
                'page'  => $result['page'],
                'pages' => $result['pages'],
                'path'  => '/admin/products',
                'query' => $query,
            ],
        ]);
    }

    // -------------------------------------------------------- tạo / sửa

    public function create(Request $req): void
    {
        View::render('admin/products/form', [
            'title'      => 'Thêm sản phẩm',
            'product'    => null,
            'categories' => $this->categories->flat(),
        ]);
    }

    public function store(Request $req): void
    {
        Csrf::verify($req);
        $input = $req->all();

        [$data, $errors] = $this->validated($input, null, true);
        $files           = ImageUploader::normalize($req->files()['images'] ?? null);
        $errors          = array_merge($errors, $this->uploader->validate($files));

        if ($errors !== []) {
            $this->fail($errors, $input, '/admin/products/create');
        }

        $id      = $this->products->create($data);
        $warning = $this->attachImages($id, $files);

        Session::flash('success', 'Đã thêm sản phẩm.');
        if ($warning !== null) {
            Session::flash('error', $warning);
        }
        Response::redirect('/admin/products/' . $id . '/edit');
    }

    public function edit(Request $req): void
    {
        $product = $this->products->findById((int) $req->param('id'));
        if ($product === null) {
            Response::notFound('Không tìm thấy sản phẩm.');
        }

        View::render('admin/products/form', [
            'title'      => 'Sửa sản phẩm',
            'product'    => $product,
            'categories' => $this->categories->flat(),
        ]);
    }

    public function update(Request $req): void
    {
        Csrf::verify($req);

        $id      = (int) $req->param('id');
        $product = $this->products->findById($id);
        if ($product === null) {
            Response::notFound('Không tìm thấy sản phẩm.');
        }

        $input = $req->all();
        if (trim((string) ($input['slug'] ?? '')) === '') {
            $input['slug'] = $product->slug; // để trống = giữ nguyên slug hiện tại
        }

        [$data, $errors] = $this->validated($input, $id, false);
        if ($errors !== []) {
            $this->fail($errors, $input, '/admin/products/' . $id . '/edit');
        }

        $this->products->update($id, $data);

        Session::flash('success', 'Đã cập nhật sản phẩm.');
        Response::redirect('/admin/products/' . $id . '/edit');
    }

    public function destroy(Request $req): void
    {
        Csrf::verify($req);

        $id = (int) $req->param('id');
        if ($this->products->findById($id) === null) {
            Response::notFound('Không tìm thấy sản phẩm.');
        }

        $this->products->softDelete($id);

        Session::flash('success', 'Đã xóa sản phẩm (đơn hàng cũ vẫn giữ nguyên thông tin).');
        Response::redirect('/admin/products');
    }

    // -------------------------------------------------------------- ảnh

    public function uploadImages(Request $req): void
    {
        Csrf::verify($req);

        $id = (int) $req->param('id');
        if ($this->products->findById($id) === null) {
            Response::notFound('Không tìm thấy sản phẩm.');
        }

        $files = ImageUploader::normalize($req->files()['images'] ?? null);
        if ($files === []) {
            Session::flash('errors', ['Vui lòng chọn ít nhất một ảnh.']);
            Response::redirect('/admin/products/' . $id . '/edit');
        }

        $errors = $this->uploader->validate($files);
        if ($errors !== []) {
            Session::flash('errors', $errors);
            Response::redirect('/admin/products/' . $id . '/edit');
        }

        $warning = $this->attachImages($id, $files);
        if ($warning !== null) {
            Session::flash('error', $warning);
        } else {
            Session::flash('success', 'Đã tải ảnh lên.');
        }
        Response::redirect('/admin/products/' . $id . '/edit');
    }

    public function deleteImage(Request $req): void
    {
        Csrf::verify($req);

        $id   = (int) $req->param('id');
        $path = $this->products->deleteImage((int) $req->param('imageId'), $id);
        if ($path === null) {
            Response::notFound('Không tìm thấy ảnh.');
        }

        $this->uploader->deleteFile($path);

        Session::flash('success', 'Đã xóa ảnh.');
        Response::redirect('/admin/products/' . $id . '/edit');
    }

    public function setPrimaryImage(Request $req): void
    {
        Csrf::verify($req);

        $id = (int) $req->param('id');
        if (!$this->products->setPrimaryImage((int) $req->param('imageId'), $id)) {
            Response::notFound('Không tìm thấy ảnh.');
        }

        Session::flash('success', 'Đã đặt làm ảnh đại diện.');
        Response::redirect('/admin/products/' . $id . '/edit');
    }

    // ---------------------------------------------------------- nội bộ

    /**
     * @return array{0: array<string,mixed>, 1: string[]}
     */
    private function validated(array $input, ?int $productId, bool $isCreate): array
    {
        $v = (new Validator($input))
            ->required('name', 'Tên sản phẩm')->maxLength('name', 200, 'Tên sản phẩm')
            ->maxLength('slug', 200, 'Slug')
            ->required('sku', 'SKU')->maxLength('sku', 50, 'SKU')
            ->required('category_id', 'Danh mục')->integer('category_id', 'Danh mục', 1)
            ->required('price', 'Giá bán')->integer('price', 'Giá bán', 0, 2000000000)
            ->integer('low_stock_threshold', 'Ngưỡng cảnh báo tồn kho', 0, 100000)
            ->required('status', 'Trạng thái')->in('status', ['active', 'hidden'], 'Trạng thái')
            ->maxLength('description', 5000, 'Mô tả');

        if ($isCreate) {
            $v->required('stock', 'Tồn kho ban đầu')->integer('stock', 'Tồn kho ban đầu', 0, 1000000);
        }

        $errors = array_values($v->errors());
        $data   = $v->validated();

        if ($errors === []) {
            $sku = strtoupper((string) $data['sku']);
            if (preg_match('/^[A-Z0-9][A-Z0-9._-]*$/', $sku) !== 1) {
                $errors[] = 'SKU chỉ gồm chữ, số và các ký tự . _ - (không có khoảng trắng).';
            } elseif ($this->products->skuExists($sku, $productId)) {
                $errors[] = "SKU {$sku} đã tồn tại.";
            }

            if ($this->categories->findById((int) $data['category_id']) === null) {
                $errors[] = 'Danh mục không tồn tại.';
            }
        }

        $data['is_featured'] = ($input['is_featured'] ?? '0') === '1';
        $data['stock']       = (int) ($data['stock'] ?? 0);

        return [$data, $errors];
    }

    /**
     * Lưu file + ghi DB. Trả về thông báo cảnh báo nếu có lỗi (sản phẩm vẫn được giữ).
     *
     * @param array<int, array<string,mixed>> $files
     */
    private function attachImages(int $productId, array $files): ?string
    {
        if ($files === []) {
            return null;
        }

        try {
            foreach ($this->uploader->store($files) as $path) {
                $this->products->addImage($productId, $path);
            }
        } catch (\Throwable $e) {
            error_log('Image upload failed: ' . $e->getMessage());
            return 'Sản phẩm đã được lưu nhưng tải ảnh thất bại: ' . $e->getMessage();
        }

        return null;
    }

    /** @param string[] $errors */
    private function fail(array $errors, array $input, string $redirect): never
    {
        Session::flash('errors', $errors);
        unset($input['_csrf']);
        $input['is_featured'] = ($input['is_featured'] ?? '0') === '1' ? '1' : '0'; // checkbox bỏ chọn = không gửi key
        Session::flash('old', $input);
        Response::redirect($redirect);
    }
}
