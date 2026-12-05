# Dev4 – Customer B: Cửa hàng và theo dõi đơn

## Các file
| File | Giải thích |
|---|---|
| `app/Core/Paginator.php` | Tính phân trang: `page()` (tự kẹp trong khoảng hợp lệ), `pages()`, `offset()`, `perPage()`. `render($path, $query)` sinh link 1, 2, 3… và **giữ nguyên bộ lọc** trên URL. Dev1, Dev2 cũng dùng. |
| `app/Repositories/CatalogQuery.php` | Truy vấn chỉ-đọc cho cửa hàng: chỉ lấy SP `active`, chưa xóa, danh mục đang bật. Tách khỏi `ProductRepository` (Dev1) để 2 người không sửa chung file. `search()`: từ khóa (tên + mô tả), danh mục **kèm mọi danh mục con** (dùng `descendantIds` của Dev1), khoảng giá, chỉ còn hàng, sắp xếp mới nhất / giá tăng / giá giảm, 12 SP/trang. `findPublicBySlug()`, `featured()` (SP nổi bật cho slider), `newest()`, `related()` (cùng danh mục, ngẫu nhiên). |
| `app/Controllers/Shop/HomeController.php` | Trang chủ: slider 5 SP nổi bật, lối tắt danh mục, 8 SP mới. |
| `app/Controllers/Shop/CatalogController.php` | `index` (`/products`) và `category` (`/category/{slug}`) dùng chung hàm `listing()`; trang danh mục tự gắn `category_id`. `show` (`/product/{slug}`): SP ẩn/đã xóa → 404. |
| `app/Controllers/Shop/OrderHistoryController.php` | `index` danh sách đơn của khách (10/trang), `show` chi tiết đơn – dùng `findForUser` để **khách chỉ xem được đơn của mình**, `cancel` [Should] khách hủy đơn pending qua `OrderService::cancelByCustomer` của Dev2. |
| `routes/shop_catalog.php` | `/`, `/products`, `/category/{slug}`, `/product/{slug}`, `/account/orders…` (có `CustomerMiddleware`). |
| `views/partials/product_card.php` | Thẻ SP: ảnh, tên, giá, nhãn tồn kho, nút `data-add-to-cart data-product-id="…"` (hết hàng thì tắt nút). JS của Dev5 tự bắt sự kiện bấm. |
| `views/partials/pagination.php` | Gọi `$paginator->render()`. |
| `views/shop/home/index.php` | Slider, danh mục, lưới SP mới. |
| `views/shop/catalog/index.php` | Cột lọc bên trái (danh mục – chỉ hiện ở `/products`, giá, còn hàng, sắp xếp) + lưới SP + phân trang. |
| `views/shop/catalog/show.php` | Trang chi tiết: ảnh, giá, nhãn kho, ô số lượng (tối đa = tồn kho), nút thêm giỏ dùng `data-qty-input="#pdp-qty"` để lấy số lượng, mô tả, thông số, SP liên quan. |
| `views/shop/orders/index.php` | Bảng đơn của khách. |
| `views/shop/orders/show.php` | Thanh tiến trình Pending → Confirmed → Shipping → Delivered (bước nào đã qua thì tô màu, lấy thời gian từ `OrderRepository::history`), thông tin giao hàng, thanh toán (nút "Pay now" nếu chuyển khoản/ví chưa trả), hóa đơn chi tiết, nút hủy khi còn pending. |
| `public/assets/css/shop/catalog.css` | Lưới SP, thẻ SP, slider, trang chi tiết, thanh tiến trình. |
| `public/assets/js/catalog.js` | Ô số lượng tự kẹp trong 1…tồn kho; slider tự chuyển ảnh mỗi 4 giây. |

## Cách test nhanh
Tìm "phone" → sắp xếp giá tăng; mở danh mục Electronics thấy SP của Phones/Laptops/Accessories; đặt 1 đơn rồi xem tiến trình ở My orders.
