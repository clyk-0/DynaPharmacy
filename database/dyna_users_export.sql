-- DynaPharmacy users export (users + user_roles)
-- Source: database/dyna_pharmacy.sql (2026-05-12)

START TRANSACTION;

INSERT IGNORE INTO `users` (`id`, `username`, `password_hash`, `full_name`, `status`, `branch_id`, `archived_at`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$CL3u6igZ3Bv2w9KegAsG2Od2zs/lBGevTrWC2CIMmFR6ptrHFCNYu', 'System Admin', 'active', 1, NULL, '2026-05-09 21:31:27', '2026-05-09 21:38:49'),
(2, 'Jessa', '$2y$10$HQoJUJoP7GB8ArpbmOEUR.ILZHqMqRf7T0Uci1QRsMvHA9RnaBkcm', 'Jessa May Casuga', 'active', 1, NULL, '2026-05-09 21:36:05', NULL);

INSERT IGNORE INTO `user_roles` (`user_id`, `role_id`) VALUES
(1, 1),
(2, 2);

COMMIT;
