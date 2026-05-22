-- DynaPharmacy roles export (roles + role_permissions + user_roles)
-- Source: database/dyna_pharmacy.sql (2026-05-12)

START TRANSACTION;

INSERT INTO `roles` (`id`, `role_key`, `label`) VALUES
(1, 'admin', 'Administrator'),
(2, 'cashier', 'Cashier');

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(2, 8),
(2, 9);

INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES
(1, 1),
(2, 2);

COMMIT;
