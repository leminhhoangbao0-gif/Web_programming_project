SET NAMES utf8mb4;
INSERT INTO orders (id, order_code, user_id, status, subtotal, shipping_fee, total, ship_name, ship_phone, ship_address, payment_method, payment_status, created_at) VALUES
(1, 'ATL0000000001', 2, 'pending', 500000, 30000, 530000, 'Nguyen Van A', '0900000002', '1 Dai Co Viet, Bach Khoa, Hai Ba Trung, Ha Noi', 'cod', 'unpaid', NOW() - INTERVAL 2 DAY),
(2, 'ATL0000000002', 2, 'pending', 1606000, 30000, 1636000, 'Nguyen Van A', '0900000002', '1 Dai Co Viet, Bach Khoa, Hai Ba Trung, Ha Noi', 'bank_qr', 'paid', NOW() - INTERVAL 1 DAY);
INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total) VALUES
(1, 8, 'Wireless Mouse M2', 250000, 2, 500000),
(2, 13, 'Basic Cotton T-Shirt', 199000, 2, 398000),
(2, 14, 'Slim Fit Jeans', 599000, 1, 599000),
(2, 21, 'Canvas Tote Bag', 259000, 1, 259000),
(2, 30, 'Indoor Plant Pot Set', 350000, 1, 350000);
INSERT INTO order_status_history (order_id, from_status, to_status, changed_by, note) VALUES
(1, NULL, 'pending', 2, 'Order placed'), (2, NULL, 'pending', 2, 'Order placed');
INSERT INTO payments (order_id, method, amount, status, transaction_ref) VALUES
(1, 'cod', 530000, 'pending', NULL), (2, 'bank_qr', 1636000, 'success', 'SIM-SEED-000002');
