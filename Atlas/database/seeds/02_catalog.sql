-- ATLAS Fashion Collection seed data.
-- Import after database/migrations/2026_12_13_000001_create_atlas_store.sql.
INSERT INTO categories(name,slug,sort_order,is_active) VALUES
('Áo','ao',1,1),
('Quần','quan',2,1),
('Váy','vay',3,1),
('Phụ kiện','phu-kien',4,1);

INSERT INTO products(category_id,name,slug,sku,description,price,sale_price,image_url,stock_quantity,status,is_active,is_featured) VALUES
(1,'Áo sơ mi Linen dáng rộng','ao-so-mi-linen-dang-rong','ATL-TOP-001','Áo sơ mi linen với phom dáng relaxed, chất vải thoáng nhẹ và gam màu trung tính dễ phối.',429000,399000,'https://images.unsplash.com/photo-1598554747436-c9293d6a588f?auto=format&fit=crop&w=800&q=85',30,'active',1,1),
(1,'Blazer dáng suông Modern','blazer-dang-suong-modern','ATL-TOP-002','Blazer tối giản với đường cắt thanh lịch, phù hợp cả đi làm và dạo phố.',890000,NULL,'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?auto=format&fit=crop&w=800&q=85',15,'active',1,1),
(2,'Quần suông Everyday','quan-suong-everyday','ATL-BTM-001','Quần suông cạp cao giúp tôn dáng, dễ kết hợp cùng áo sơ mi hoặc áo thun.',590000,550000,'https://images.unsplash.com/photo-1509551388413-e18d0ac5d495?auto=format&fit=crop&w=800&q=85',20,'active',1,1),
(3,'Váy Midi Soft Muse','vay-midi-soft-muse','ATL-DRS-001','Thiết kế midi nữ tính, chuyển động mềm mại cùng chất liệu nhẹ nhàng.',750000,NULL,'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=85',12,'active',1,1),
(1,'Áo thun Cotton Essential','ao-thun-cotton-essential','ATL-TOP-003','Áo thun cotton mềm mại, phom vừa vặn cho những ngày cần sự thoải mái.',299000,279000,'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=800&q=85',40,'active',1,1),
(3,'Chân váy chữ A Classic','chan-vay-chu-a-classic','ATL-DRS-002','Chân váy chữ A thanh lịch, dễ phối đồ và phù hợp nhiều dịp.',479000,NULL,'https://images.unsplash.com/photo-1583496661160-fb5886a0aaaa?auto=format&fit=crop&w=800&q=85',18,'active',1,0),
(4,'Túi đeo vai Mini Muse','tui-deo-vai-mini-muse','ATL-ACC-001','Chiếc túi nhỏ gọn với phom dáng hiện đại, hoàn thiện outfit hằng ngày.',620000,590000,'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=800&q=85',10,'active',1,1),
(2,'Quần Jeans Straight Fit','quan-jeans-straight-fit','ATL-BTM-002','Jeans ống đứng kinh điển, dễ mặc và không lỗi mốt.',650000,NULL,'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?auto=format&fit=crop&w=800&q=85',22,'active',1,0);
