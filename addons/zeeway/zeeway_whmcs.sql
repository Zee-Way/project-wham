-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Sep 03, 2025 at 05:45 PM
-- Server version: 10.6.18-MariaDB
-- PHP Version: 8.1.31

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `zeeway_whmcs`
--

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_acl_roles`
--

CREATE TABLE `mod_zw_acl_roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `perm_key` varchar(255) NOT NULL,
  `label` varchar(255) NOT NULL,
  `default_enabled` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `mod_zw_acl_roles`
--

INSERT INTO `mod_zw_acl_roles` (`id`, `perm_key`, `label`, `default_enabled`, `created_at`, `updated_at`) VALUES
(1, 'zeeway.manageAccounts', 'Manage LB Accounts', 1, '2025-09-03 02:29:03', '2025-09-03 02:29:03'),
(2, 'zeeway.managePricing', 'Manage Pricing Rules', 1, '2025-09-03 02:29:03', '2025-09-03 02:29:03'),
(3, 'zeeway.runImports', 'Run Order Imports', 0, '2025-09-03 02:29:03', '2025-09-03 02:29:03'),
(4, 'zeeway.runHealth', 'Run Health Checks', 1, '2025-09-03 02:29:03', '2025-09-03 02:29:03'),
(5, 'zeeway.viewSecrets', 'View Secrets', 0, '2025-09-03 02:29:03', '2025-09-03 02:29:03'),
(6, 'zeeway.useSnippets', 'Use Smart Snippets', 1, NULL, NULL),
(7, 'zeeway.editSnippets', 'Edit Smart Snippets', 1, NULL, NULL),
(8, 'zeeway.editSecrets', 'Edit Secrets', 0, NULL, NULL),
(9, 'zeeway.viewWordPress', 'View WordPress Connections', 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_backups_status`
--

CREATE TABLE `mod_zw_backups_status` (
  `id` int(10) UNSIGNED NOT NULL,
  `service_id` int(11) NOT NULL,
  `domain` varchar(255) NOT NULL,
  `has_backup` tinyint(4) NOT NULL DEFAULT 0,
  `provider` enum('codeguard','native','none') NOT NULL,
  `last_snapshot_at` timestamp NULL DEFAULT NULL,
  `last_checked_at` timestamp NULL DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_diagnose_runs`
--

CREATE TABLE `mod_zw_diagnose_runs` (
  `id` int(10) UNSIGNED NOT NULL,
  `service_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `ran_by` enum('client','admin') NOT NULL,
  `result_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`result_json`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_health_checks`
--

CREATE TABLE `mod_zw_health_checks` (
  `id` int(10) UNSIGNED NOT NULL,
  `check_type` enum('lb_api','panel_sso') NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `status` enum('ok','warn','fail') NOT NULL,
  `latency_ms` int(11) DEFAULT NULL,
  `message` varchar(500) DEFAULT NULL,
  `checked_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_lb_accounts`
--

CREATE TABLE `mod_zw_lb_accounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `label` varchar(255) NOT NULL,
  `reseller_id` varchar(255) NOT NULL,
  `api_key_secret_id` int(10) UNSIGNED NOT NULL,
  `egress_ip` varchar(255) DEFAULT NULL,
  `last_ip_check_at` timestamp NULL DEFAULT NULL,
  `is_default` tinyint(4) NOT NULL DEFAULT 0,
  `status` enum('active','inactive','deleted') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `mod_zw_lb_accounts`
--

INSERT INTO `mod_zw_lb_accounts` (`id`, `label`, `reseller_id`, `api_key_secret_id`, `egress_ip`, `last_ip_check_at`, `is_default`, `status`, `created_at`, `updated_at`) VALUES
(2, 'ZW Prod RC', '666099', 3, NULL, NULL, 1, 'active', '2025-09-03 02:49:28', '2025-09-03 02:49:28'),
(3, 'Demo Account', '12345', 5, NULL, NULL, 1, 'active', '2025-09-03 05:17:31', '2025-09-03 05:17:31');

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_price_audit`
--

CREATE TABLE `mod_zw_price_audit` (
  `id` int(10) UNSIGNED NOT NULL,
  `whmcs_product_id` int(11) NOT NULL,
  `old_price` decimal(10,2) NOT NULL,
  `new_price` decimal(10,2) NOT NULL,
  `rule_id` int(10) UNSIGNED DEFAULT NULL,
  `simulated` tinyint(4) NOT NULL DEFAULT 0,
  `changed_by` int(11) NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_price_cache`
--

CREATE TABLE `mod_zw_price_cache` (
  `id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `plan_code` varchar(255) NOT NULL,
  `term_months` int(11) NOT NULL,
  `cost_price` decimal(10,2) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `fetched_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_price_rules`
--

CREATE TABLE `mod_zw_price_rules` (
  `id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `product_group` varchar(255) NOT NULL,
  `target_margin_pct` decimal(5,2) NOT NULL,
  `min_margin_pct` decimal(5,2) NOT NULL,
  `max_margin_pct` decimal(5,2) NOT NULL,
  `rounding_mode` enum('none','up','down','nearest') NOT NULL DEFAULT 'none',
  `floor_price` decimal(10,2) DEFAULT NULL,
  `ceil_price` decimal(10,2) DEFAULT NULL,
  `enabled` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_secrets`
--

CREATE TABLE `mod_zw_secrets` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(191) NOT NULL,
  `value_encrypted` text NOT NULL,
  `last_rotated_at` timestamp NULL DEFAULT NULL,
  `rotation_days` int(11) NOT NULL DEFAULT 90,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `mod_zw_secrets`
--

INSERT INTO `mod_zw_secrets` (`id`, `name`, `value_encrypted`, `last_rotated_at`, `rotation_days`, `created_at`, `updated_at`) VALUES
(4, 'ZW RC Prod API Key', 'MT/JWJno4rrfRQgeZdeTZG+3tRD0Gyt3gjxe3Y9C9FR9etTD6uchY/c+doif1cFJe/aLdQ==', '2025-09-03 02:53:50', 90, NULL, NULL),
(5, 'default_api_key', 'eW91cl9hcGlfa2V5X2hlcmV8emVld2F5X3NhbHQ=', NULL, 90, '2025-09-03 05:17:31', '2025-09-03 05:17:31');

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_snippets`
--

CREATE TABLE `mod_zw_snippets` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `label` varchar(255) NOT NULL,
  `template_markdown` text NOT NULL,
  `enabled` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- Table structure for table `mod_zw_cron_log`
CREATE TABLE `mod_zw_cron_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `job` VARCHAR(64) NOT NULL,
  `run_at` DATETIME NOT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 1,
  `output` TEXT,
  INDEX (`job`),
  INDEX (`run_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `mod_zw_snippets`
--

INSERT INTO `mod_zw_snippets` (`id`, `name`, `slug`, `label`, `template_markdown`, `enabled`, `created_at`, `updated_at`) VALUES
(1, 'wordpress_setup', 'wordpress_setup', 'WordPress Setup Instructions', 'Hi {client_name},\n\nYour WordPress hosting service ({service_id}) is now ready!\n\nDomain: {domain}\nPlan: {plan_name}\nNext billing: {renewal_date}\n\nAccess your control panel: {panel_login_link}\nBackup status: {backup_status}\n\nBest regards,\nSupport Team', 1, '2025-09-03 02:29:03', '2025-09-03 02:29:03'),
(2, 'backup_reminder', 'backup_reminder', 'Backup Service Reminder', 'Hello {client_name},\n\nWe noticed your WordPress site {domain} doesn\'t have backup protection enabled.\n\nFor just $9.99/month, our automated backup service will:\n- Create daily backups of your entire site\n- Store backups securely in the cloud\n- Allow one-click restoration\n\nWould you like to add backup protection to your account?\n\nBest regards,\nSupport Team', 1, '2025-09-03 02:29:03', '2025-09-03 02:29:03');

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_wp_connections`
--

CREATE TABLE `mod_zw_wp_connections` (
  `id` int(10) UNSIGNED NOT NULL,
  `service_id` int(11) NOT NULL,
  `site_url` varchar(500) NOT NULL,
  `auth_type` enum('app_pass','connector') NOT NULL DEFAULT 'app_pass',
  `token_encrypted` text DEFAULT NULL,
  `token_hint` varchar(100) DEFAULT NULL,
  `status` enum('connected','needs_auth','revoked') NOT NULL DEFAULT 'needs_auth',
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_wp_events`
--

CREATE TABLE `mod_zw_wp_events` (
  `id` int(10) UNSIGNED NOT NULL,
  `connection_id` int(10) UNSIGNED NOT NULL,
  `event_type` varchar(255) NOT NULL,
  `severity` enum('info','warn','high') NOT NULL,
  `payload_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload_json`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mod_zw_wp_metrics`
--

CREATE TABLE `mod_zw_wp_metrics` (
  `id` int(10) UNSIGNED NOT NULL,
  `connection_id` int(10) UNSIGNED NOT NULL,
  `core_version` varchar(20) DEFAULT NULL,
  `php_version` varchar(20) DEFAULT NULL,
  `updates_core` int(11) NOT NULL DEFAULT 0,
  `updates_plugins` int(11) NOT NULL DEFAULT 0,
  `updates_themes` int(11) NOT NULL DEFAULT 0,
  `vuln_count_high` int(11) NOT NULL DEFAULT 0,
  `cron_last_run_at` timestamp NULL DEFAULT NULL,
  `search_visible` tinyint(4) NOT NULL DEFAULT 1,
  `cache_detected` tinyint(4) NOT NULL DEFAULT 0,
  `xmlrpc_enabled` tinyint(4) NOT NULL DEFAULT 0,
  `tls_days_left` int(11) DEFAULT NULL,
  `last_check_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `mod_zw_acl_roles`
--
ALTER TABLE `mod_zw_acl_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mod_zw_acl_roles_perm_key_unique` (`perm_key`);

--
-- Indexes for table `mod_zw_backups_status`
--
ALTER TABLE `mod_zw_backups_status`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mod_zw_backups_status_service_id_unique` (`service_id`);

--
-- Indexes for table `mod_zw_diagnose_runs`
--
ALTER TABLE `mod_zw_diagnose_runs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mod_zw_diagnose_runs_service_id_created_at_index` (`service_id`,`created_at`);

--
-- Indexes for table `mod_zw_health_checks`
--
ALTER TABLE `mod_zw_health_checks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mod_zw_health_checks_account_id_check_type_checked_at_index` (`account_id`,`check_type`,`checked_at`);

--
-- Indexes for table `mod_zw_lb_accounts`
--
ALTER TABLE `mod_zw_lb_accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mod_zw_lb_accounts_api_key_secret_id_foreign` (`api_key_secret_id`),
  ADD KEY `mod_zw_lb_accounts_is_default_created_at_index` (`is_default`,`created_at`);

--
-- Indexes for table `mod_zw_price_audit`
--
ALTER TABLE `mod_zw_price_audit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mod_zw_price_audit_rule_id_foreign` (`rule_id`),
  ADD KEY `mod_zw_price_audit_whmcs_product_id_changed_at_index` (`whmcs_product_id`,`changed_at`),
  ADD KEY `mod_zw_price_audit_changed_by_changed_at_index` (`changed_by`,`changed_at`);

--
-- Indexes for table `mod_zw_price_cache`
--
ALTER TABLE `mod_zw_price_cache`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mod_zw_price_cache_account_id_plan_code_term_months_index` (`account_id`,`plan_code`,`term_months`),
  ADD KEY `mod_zw_price_cache_fetched_at_index` (`fetched_at`);

--
-- Indexes for table `mod_zw_price_rules`
--
ALTER TABLE `mod_zw_price_rules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mod_zw_price_rules_account_id_product_group_enabled_index` (`account_id`,`product_group`,`enabled`);

--
-- Indexes for table `mod_zw_secrets`
--
ALTER TABLE `mod_zw_secrets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mod_zw_secrets_name_unique` (`name`);

--
-- Indexes for table `mod_zw_snippets`
--
ALTER TABLE `mod_zw_snippets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mod_zw_snippets_slug_unique` (`slug`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `mod_zw_snippets_enabled_label_index` (`enabled`,`label`);

--
-- Indexes for table `mod_zw_wp_connections`
--
ALTER TABLE `mod_zw_wp_connections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mod_zw_wp_connections_service_id_unique` (`service_id`),
  ADD KEY `mod_zw_wp_connections_status_last_seen_at_index` (`status`,`last_seen_at`);

--
-- Indexes for table `mod_zw_wp_events`
--
ALTER TABLE `mod_zw_wp_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mod_zw_wp_events_connection_id_created_at_index` (`connection_id`,`created_at`),
  ADD KEY `mod_zw_wp_events_event_type_severity_index` (`event_type`,`severity`);

--
-- Indexes for table `mod_zw_wp_metrics`
--
ALTER TABLE `mod_zw_wp_metrics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mod_zw_wp_metrics_connection_id_last_check_at_index` (`connection_id`,`last_check_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `mod_zw_acl_roles`
--
ALTER TABLE `mod_zw_acl_roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `mod_zw_backups_status`
--
ALTER TABLE `mod_zw_backups_status`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mod_zw_diagnose_runs`
--
ALTER TABLE `mod_zw_diagnose_runs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mod_zw_health_checks`
--
ALTER TABLE `mod_zw_health_checks`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mod_zw_lb_accounts`
--
ALTER TABLE `mod_zw_lb_accounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `mod_zw_price_audit`
--
ALTER TABLE `mod_zw_price_audit`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mod_zw_price_cache`
--
ALTER TABLE `mod_zw_price_cache`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mod_zw_price_rules`
--
ALTER TABLE `mod_zw_price_rules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mod_zw_secrets`
--
ALTER TABLE `mod_zw_secrets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `mod_zw_snippets`
--
ALTER TABLE `mod_zw_snippets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `mod_zw_wp_connections`
--
ALTER TABLE `mod_zw_wp_connections`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mod_zw_wp_events`
--
ALTER TABLE `mod_zw_wp_events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mod_zw_wp_metrics`
--
ALTER TABLE `mod_zw_wp_metrics`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

