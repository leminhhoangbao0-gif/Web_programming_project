THIẾT LẬP DATABASE ATLAS
1. Tạo database tên atlas trong MySQL.
2. Import database/migrations/2026_12_13_000001_create_atlas_store.sql.
3. Import database/seeds/01_users.sql.
4. Import database/seeds/02_catalog.sql.
Không import các file trong database/legacy: đó là schema/seed Stripe và đơn hàng cũ, không tương thích với bộ chức năng cửa hàng hiện tại.

Tài khoản demo:
- Admin: admin@atlas.test / Atlas@2026
- Customer: customer@atlas.test / Atlas@2026
Đổi mật khẩu demo ngay khi triển khai thật.
Thanh toán hiện hỗ trợ COD. Stripe chưa được cấu hình/kiểm thử trong bản này.
