USE dyna_pharmacy;

INSERT INTO roles (role_key, label) VALUES
('admin', 'Administrator'),
('cashier', 'Cashier');

INSERT INTO permissions (perm_key, description) VALUES
('dashboard:view', 'View dashboard'),
('inventory:read', 'Read inventory'),
('inventory:write', 'Manage inventory'),
('content:manage', 'Manage landing content'),
('reports:view', 'View reports'),
('users:manage', 'Manage users'),
('branches:manage', 'Manage branches'),
('pos:use', 'Use POS terminal'),
('transactions:view', 'View transactions');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON (
    (r.role_key = 'admin' AND p.perm_key IN ('dashboard:view', 'inventory:read', 'inventory:write', 'content:manage', 'reports:view', 'users:manage', 'branches:manage'))
    OR (r.role_key = 'cashier' AND p.perm_key IN ('pos:use', 'transactions:view'))
);

INSERT INTO branches (name, location, contact) VALUES
('Main Branch', 'Bongabong, Oriental Mindoro', '0917-000-0000');

-- Content samples
INSERT INTO content (type, title, body, publish_date, status)
VALUES
('announcement', 'System Launch', 'The inventory availability system is now live for all branches.', CURDATE(), 'published'),
('promo', 'Vitamin Week', 'Get 10 percent off vitamin supplements this week.', CURDATE(), 'published');

INSERT INTO site_settings (setting_group, setting_key, setting_value) VALUES
('landing', 'logo_url', ''),
('landing', 'store_name', 'Dynamic Pharmacy'),
('landing', 'header_subtitle', 'Inventory and Availability System'),
('landing', 'contact_phone', '0917-000-0000'),
('landing', 'contact_email', 'support@dynapharmacy.local'),
('landing', 'contact_address', 'Bongabong, Oriental Mindoro'),
('landing', 'store_hours', 'Mon-Sat 8:00 AM - 7:00 PM'),
('landing', 'hero_title', 'Dynamic Pharmacy Care, Delivered Daily'),
('landing', 'hero_subtitle', 'Your trusted partner for everyday wellness, preventive care, and fast access to essential medicines.'),
('landing', 'hero_tagline', 'Real-time inventory. Multi-branch readiness.'),
('landing', 'announcement_1_title', 'New Services'),
('landing', 'announcement_1_body', 'Free blood pressure screening every Friday, 9AM-4PM.'),
('landing', 'announcement_2_title', 'Holiday Hours'),
('landing', 'announcement_2_body', 'Open 8AM-6PM on weekdays. Closed Sundays.'),
('theme', 'accent', '#3b82f6'),
('theme', 'accent_warm', '#22c55e'),
('theme', 'accent_soft', '#e0f2fe'),
('theme', 'text_ink', '#0f172a'),
('theme', 'muted_text', '#475569'),
('theme', 'card_surface', '#ffffff'),
('theme', 'background_paper', '#f1f5f9'),
('theme', 'sidebar_background', '#0f172a'),
('theme', 'sidebar_text', '#e2e8f0');

-- PRODUCTS & INVENTORY SEED DATA MOVED TO seed_pharmacy_products.sql
-- To load products: Import seed.sql first, then seed_pharmacy_products.sql
