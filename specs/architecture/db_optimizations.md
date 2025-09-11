# Database Optimizations

Recommendations pulled from the technical spec.

Character set consistency:

Convert tables to utf8mb4 for Unicode support:

ALTER TABLE `mod_zw_*` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

Indexes (recommendations):

- Health checks: (`status`, `checked_at`)
- Price audit: (`simulated`, `changed_at`)
- WP connections: (`auth_type`, `status`)
- WP metrics: (`last_check_at`, `core_version`)

Foreign keys (data integrity):

Add FK constraints between secrets, accounts, rules, connections and metrics where appropriate.

Central DB service helper (example):

```php
class ZeeWayDatabaseService
{
    const TABLE_PREFIX = 'mod_zw_';

    public static function table($name)
    {
        return self::TABLE_PREFIX . $name;
    }
}
```
