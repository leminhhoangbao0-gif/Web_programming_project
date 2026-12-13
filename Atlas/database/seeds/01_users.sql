-- Local demo accounts. Password for both: Atlas@2026
INSERT INTO users (role, full_name, email, phone, password_hash, status) VALUES
('admin', 'Atlas Administrator', 'admin@atlas.test', '0901234567', '$2y$12$nwlewLWesTRBgzdZgigHPO9/Jk12jf/TvomgHq3H9tHtsIaOCewEW', 'active'),
('customer', 'Atlas Customer', 'customer@atlas.test', '0900000000', '$2y$12$nwlewLWesTRBgzdZgigHPO9/Jk12jf/TvomgHq3H9tHtsIaOCewEW', 'active');
