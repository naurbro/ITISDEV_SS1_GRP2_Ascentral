-- =====================================================================
-- Ascentral: starter data (lookups + one admin account)
-- Run AFTER schema.sql
-- Default admin login: admin@ascentral.local / Admin@123  (change after first login)
-- =====================================================================
USE ascentral;

INSERT INTO branches (branch_name) VALUES
('Human Resources'), ('Finance'), ('Operations'), ('Marketing'), ('Relations');

INSERT INTO roles (role_name, branch_id) VALUES
('Admin', NULL),
('HR Officer', 1),
('Finance Officer', 2),
('Operations Officer', 3),
('Marketing Officer', 4),
('Relations Officer', 5),
('Member', NULL);

-- Module access per role
INSERT INTO role_permissions (role_id, module_key) VALUES
(1,'dashboard'),(1,'members'),(1,'finance'),(1,'documents'),(1,'events'),(1,'partners'),(1,'announcements'),(1,'admin'),
(2,'dashboard'),(2,'members'),(2,'events'),(2,'announcements'),
(3,'dashboard'),(3,'finance'),(3,'documents'),(3,'announcements'),
(4,'dashboard'),(4,'events'),(4,'documents'),(4,'announcements'),
(5,'dashboard'),(5,'events'),(5,'announcements'),
(6,'dashboard'),(6,'partners'),(6,'documents'),(6,'announcements'),
(7,'self_service'),(7,'announcements');

INSERT INTO expense_categories (category_name) VALUES
('Gym and Wall Fees'), ('Equipment'), ('Transportation'), ('Food'), ('Printing'), ('Marketing Materials'), ('Others');

INSERT INTO terms (academic_year, term_no, start_date, end_date, membership_fee) VALUES
('2026-2027', 1, '2026-09-01', '2026-12-15', 0.00);

INSERT INTO users (email, password_hash, role_id) VALUES
('admin@ascentral.local', '$2y$10$y45l/yPQsHftOASw0Lb6XOLLVRZyDJ/wGdyNoghLYOZgXaihu/.Ny', 1);
