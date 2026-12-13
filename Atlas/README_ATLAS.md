# ATLAS — Team 06

Website bán hàng thời trang ATLAS, giao diện lấy cảm hứng từ mẫu Olivia Fashion Store; đã đổi nhận diện thành ATLAS và tích hợp backend PHP MVC-lite, không sử dụng Laravel.

## Công nghệ
- PHP 8.1+
- MySQL 8+
- PDO + `pdo_mysql`
- PHP extensions: `mbstring`, `fileinfo`, `iconv`
- HTML/CSS/JavaScript thuần

## Chạy local bằng Herd / PHP built-in server
1. Giải nén thư mục `Atlas`.
2. Tạo database MySQL tên `atlas`.
3. Import theo đúng thứ tự:
   - `database/migrations/2026_12_13_000001_create_atlas_store.sql`
   - `database/seeds/01_users.sql`
   - `database/seeds/02_catalog.sql`
4. Copy `config/config.local.example.php` thành `config/config.local.php`, sau đó điền username/password MySQL trên máy.
5. Mở terminal tại thư mục `Atlas` và chạy:

   ```powershell
   php -S 127.0.0.1:8000 -t public public/router.php
   ```

6. Mở `http://127.0.0.1:8000`.

## Tài khoản demo
- Quản trị: `admin@atlas.test` / `Atlas@2026`
- Khách hàng: `customer@atlas.test` / `Atlas@2026`

Đổi mật khẩu demo trước khi triển khai công khai.

## Chức năng hiện có
### Khách hàng
- Trang chủ theo mẫu Olivia, trang giới thiệu, danh sách sản phẩm, tìm kiếm, lọc danh mục, sắp xếp giá, chi tiết sản phẩm.
- Giỏ hàng session: thêm, cập nhật, xóa.
- Đặt hàng COD, xem tóm tắt đơn hàng và xác nhận đặt hàng.
- Đăng ký nhận tin newsletter (lưu email vào MySQL).
- Đăng ký, đăng nhập, đăng xuất.
- Hồ sơ, đổi mật khẩu, sổ địa chỉ.
- Xem đơn hàng và hủy đơn đang chờ.

### Quản trị
- Đăng nhập admin và dashboard thống kê.
- Thêm/sửa/ẩn/hiện sản phẩm, upload ảnh JPG/PNG/WEBP.
- Thêm/ẩn/hiện danh mục.
- Theo dõi đơn hàng và cập nhật trạng thái.
- Điều chỉnh tồn kho và xem lịch sử kho.

## Ghi chú
- Thanh toán trong bản này là COD. Stripe chưa được kết nối hoặc kiểm thử.
- Cần MySQL để kiểm thử các trang có dữ liệu. Trang chủ và trang giới thiệu vẫn hiển thị được khi database chưa kết nối.
- Ảnh mẫu lấy từ Unsplash nên cần Internet; quản trị viên có thể thay bằng ảnh tải lên trong trang quản trị.
- Mẫu giao diện gốc dùng localStorage để demo; bản ATLAS dùng session, PHP và MySQL cho giỏ hàng, tài khoản, đơn hàng và quản trị.
- Các file trong `database/legacy` là schema/seed Stripe cũ, không import vào database hiện tại.
- Ảnh tải lên được lưu tại `public/uploads/products`.
