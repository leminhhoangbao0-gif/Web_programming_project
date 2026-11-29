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

final class CategoryController
{
    private CategoryRepository $categories;

    public function __construct()
    {
        $this->categories = new CategoryRepository();
    }

    public function index(Request $req): void
    {
        $editId  = (int) $req->query('edit', 0);
        $editing = $editId > 0 ? $this->categories->findById($editId) : null;

        View::render('admin/categories/index', [
            'title'              => 'Quản lý danh mục',
            'categories'         => $this->categories->flat(),
            'editing'            => $editing,
            'editingHasChildren' => $editing !== null && $this->categories->countChildren($editing->id) > 0,
            'parentOptions'      => $this->categories->rootOptions($editing?->id),
        ]);
    }

    public function store(Request $req): void
    {
        Csrf::verify($req);

        [$data, $errors] = $this->validated($req->all(), null);
        if ($errors !== []) {
            $this->fail($errors, $req->all(), '/admin/categories');
        }

        $this->categories->create($data);

        Session::flash('success', 'Đã thêm danh mục.');
        Response::redirect('/admin/categories');
    }

    public function update(Request $req): void
    {
        Csrf::verify($req);

        $id = (int) $req->param('id');
        if ($this->categories->findById($id) === null) {
            Response::notFound();
        }

        [$data, $errors] = $this->validated($req->all(), $id);
        if ($errors !== []) {
            $this->fail($errors, $req->all(), '/admin/categories?edit=' . $id);
        }

        $this->categories->update($id, $data);

        Session::flash('success', 'Đã cập nhật danh mục.');
        Response::redirect('/admin/categories');
    }

    public function destroy(Request $req): void
    {
        Csrf::verify($req);

        $id       = (int) $req->param('id');
        $category = $this->categories->findById($id);
        if ($category === null) {
            Response::notFound();
        }

        $children = $this->categories->countChildren($id);
        $products = $this->categories->countProducts($id);

        if ($children > 0) {
            Session::flash('error', "Không thể xóa \"{$category->name}\": còn {$children} danh mục con.");
            Response::redirect('/admin/categories');
        }
        if ($products > 0) {
            Session::flash('error', "Không thể xóa \"{$category->name}\": còn {$products} sản phẩm thuộc danh mục này. Hãy chuyển sản phẩm sang danh mục khác trước (hoặc chuyển danh mục sang trạng thái Ẩn).");
            Response::redirect('/admin/categories');
        }

        $this->categories->delete($id);

        Session::flash('success', 'Đã xóa danh mục.');
        Response::redirect('/admin/categories');
    }

    /**
     * @return array{0: array<string,mixed>, 1: string[]}
     */
    private function validated(array $input, ?int $selfId): array
    {
        $v = (new Validator($input))
            ->required('name', 'Tên danh mục')->maxLength('name', 100, 'Tên danh mục')
            ->maxLength('slug', 120, 'Slug')
            ->integer('parent_id', 'Danh mục cha', 1)
            ->integer('sort_order', 'Thứ tự', 0, 9999)
            ->required('status', 'Trạng thái')->in('status', ['active', 'hidden'], 'Trạng thái');

        $errors = array_values($v->errors());
        $data   = $v->validated();

        $parentId = ($data['parent_id'] ?? '') !== '' && $data['parent_id'] !== null ? (int) $data['parent_id'] : null;

        if ($parentId !== null && $errors === []) {
            $parent = $this->categories->findById($parentId);

            if ($parent === null) {
                $errors[] = 'Danh mục cha không tồn tại.';
            } elseif ($selfId !== null && $parentId === $selfId) {
                $errors[] = 'Một danh mục không thể là cha của chính nó.';
            } elseif ($parent->parentId !== null) {
                $errors[] = 'Chỉ hỗ trợ tối đa 2 cấp danh mục: hãy chọn một danh mục gốc làm cha.';
            } elseif ($selfId !== null && $this->categories->countChildren($selfId) > 0) {
                $errors[] = 'Danh mục này đang có danh mục con nên không thể chuyển thành danh mục con của danh mục khác.';
            }
        }

        $data['parent_id']  = $parentId;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return [$data, $errors];
    }

    /** @param string[] $errors */
    private function fail(array $errors, array $input, string $redirect): never
    {
        Session::flash('errors', $errors);
        unset($input['_csrf']);
        Session::flash('old', $input);
        Response::redirect($redirect);
    }
}
