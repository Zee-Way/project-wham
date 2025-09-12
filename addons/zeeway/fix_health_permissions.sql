-- Grant health permissions to super admin (ID 1)
-- This fixes the "Access denied. Required permission: zw.health.run" error

INSERT IGNORE INTO `mod_zw_acl_permissions` 
(`admin_id`, `perm_key`, `granted`, `granted_by`, `granted_at`, `created_at`, `updated_at`) 
VALUES 
(1, 'zw.health.view', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.health.manage', 1, 1, NOW(), NOW(), NOW());

-- Also grant other essential permissions to super admin
INSERT IGNORE INTO `mod_zw_acl_permissions` 
(`admin_id`, `perm_key`, `granted`, `granted_by`, `granted_at`, `created_at`, `updated_at`) 
VALUES 
(1, 'zw.settings.view', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.settings.manage', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.diagnostics.view', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.diagnostics.run', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.backups.view', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.backups.manage', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.pricing.view', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.pricing.manage', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.accounts.view', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.accounts.manage', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.wp.view', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.wp.manage', 1, 1, NOW(), NOW(), NOW()),
(1, 'zw.sso.access', 1, 1, NOW(), NOW(), NOW());

-- Verify the permissions were added
SELECT * FROM `mod_zw_acl_permissions` WHERE `admin_id` = 1;
