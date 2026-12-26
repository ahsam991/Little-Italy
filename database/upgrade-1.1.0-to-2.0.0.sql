-- Upgrade an existing v1.1.0 install to SaaS v2.0.0 (MySQL/MariaDB).
-- BACK UP your database first (phpMyAdmin > Export). Run once in phpMyAdmin > SQL.
-- After this, your existing organisation becomes a tenant on a Pro subscription
-- (30 days) so nobody is locked out; review it in Platform Admin.
-- NOTE: the v1.1.0 super admin becomes platform admin (metadata only).
-- Make sure each tenant business has its own Organisation Owner login.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

ALTER TABLE `organisations`
  ADD COLUMN `slug` VARCHAR(255) NULL,
  ADD COLUMN `is_platform` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN `closure_status` VARCHAR(255) NULL;

ALTER TABLE `users`
  ADD COLUMN `email_verified_at` DATETIME NULL;

CREATE TABLE IF NOT EXISTS `plans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisation_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(255) NULL,
  `slug` VARCHAR(255) NULL,
  `description` TEXT NULL,
  `price_monthly` DECIMAL(14,2) NULL,
  `price_annual` DECIMAL(14,2) NULL,
  `currency` VARCHAR(255) NULL,
  `employee_limit` INT NULL,
  `company_limit` INT NULL,
  `branch_limit` INT NULL,
  `stripe_price_monthly` VARCHAR(255) NULL,
  `stripe_price_annual` VARCHAR(255) NULL,
  `sort_order` INT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NULL,
  `created_at` DATETIME NULL NOT NULL,
  `updated_at` DATETIME NULL NOT NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_plans_organisation_id` (`organisation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisation_id` BIGINT UNSIGNED NULL,
  `plan_id` BIGINT UNSIGNED NULL,
  `status` VARCHAR(255) NULL,
  `billing_interval` VARCHAR(255) NULL,
  `trial_ends_at` DATETIME NULL,
  `current_period_start` DATETIME NULL,
  `current_period_end` DATETIME NULL,
  `cancel_at_period_end` TINYINT(1) NOT NULL DEFAULT 0,
  `cancelled_at` DATETIME NULL,
  `past_due_since` DATETIME NULL,
  `suspended_at` DATETIME NULL,
  `stripe_customer_id` VARCHAR(255) NULL,
  `stripe_subscription_id` VARCHAR(255) NULL,
  `last_payment_at` DATETIME NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME NULL NOT NULL,
  `updated_at` DATETIME NULL NOT NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_subscriptions_organisation_id` (`organisation_id`),
  KEY `idx_subscriptions_plan_id` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `billing_invoices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisation_id` BIGINT UNSIGNED NULL,
  `subscription_id` BIGINT UNSIGNED NULL,
  `invoice_number` VARCHAR(255) NULL,
  `amount` DECIMAL(14,2) NULL,
  `currency` VARCHAR(255) NULL,
  `status` VARCHAR(255) NULL,
  `provider` VARCHAR(255) NULL,
  `provider_invoice_id` VARCHAR(255) NULL,
  `period_start` DATETIME NULL,
  `period_end` DATETIME NULL,
  `due_at` DATETIME NULL,
  `paid_at` DATETIME NULL,
  `hosted_invoice_url` TEXT NULL,
  `created_at` DATETIME NULL NOT NULL,
  `updated_at` DATETIME NULL NOT NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_billing_invoices_organisation_id` (`organisation_id`),
  KEY `idx_billing_invoices_subscription_id` (`subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `billing_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisation_id` BIGINT UNSIGNED NULL,
  `subscription_id` BIGINT UNSIGNED NULL,
  `provider` VARCHAR(255) NULL,
  `event_type` VARCHAR(255) NULL,
  `provider_event_id` VARCHAR(255) NULL,
  `payload` TEXT NULL,
  `processed_at` DATETIME NULL,
  `created_at` DATETIME NULL NOT NULL,
  `updated_at` DATETIME NULL NOT NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_billing_events_organisation_id` (`organisation_id`),
  KEY `idx_billing_events_subscription_id` (`subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_verifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisation_id` BIGINT UNSIGNED NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `email` VARCHAR(255) NULL,
  `token_hash` VARCHAR(255) NULL,
  `expires_at` DATETIME NULL,
  `verified_at` DATETIME NULL,
  `created_at` DATETIME NULL NOT NULL,
  `updated_at` DATETIME NULL NOT NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_email_verifications_organisation_id` (`organisation_id`),
  KEY `idx_email_verifications_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `account_closure_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisation_id` BIGINT UNSIGNED NULL,
  `requested_by` BIGINT UNSIGNED NULL,
  `reason` TEXT NULL,
  `status` VARCHAR(255) NULL,
  `confirmed_by` BIGINT UNSIGNED NULL,
  `confirmed_at` DATETIME NULL,
  `retention_note` TEXT NULL,
  `created_at` DATETIME NULL NOT NULL,
  `updated_at` DATETIME NULL NOT NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_account_closure_requests_organisation_id` (`organisation_id`),
  KEY `idx_account_closure_requests_requested_by` (`requested_by`),
  KEY `idx_account_closure_requests_confirmed_by` (`confirmed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `signup_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisation_id` BIGINT UNSIGNED NULL,
  `email` VARCHAR(255) NULL,
  `ip_address` VARCHAR(255) NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` DATETIME NULL,
  `created_at` DATETIME NULL NOT NULL,
  `updated_at` DATETIME NULL NOT NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_signup_attempts_organisation_id` (`organisation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `plans` (`name`,`slug`,`description`,`price_monthly`,`price_annual`,`currency`,`employee_limit`,`company_limit`,`branch_limit`,`sort_order`,`is_active`,`status`,`created_at`,`updated_at`) VALUES
('Starter','starter','For a single small team getting organised.',19,190,'GBP',10,1,1,1,1,'active',NOW(),NOW()),
('Growth','growth','For growing businesses with more than one site.',39,390,'GBP',30,2,3,2,1,'active',NOW(),NOW()),
('Pro','pro','For multi-company groups that need room to scale.',79,790,'GBP',100,5,10,3,1,'active',NOW(),NOW());

-- Existing organisations get a Pro subscription for 30 days (review in Platform Admin).
INSERT INTO `subscriptions` (`organisation_id`,`plan_id`,`status`,`billing_interval`,`current_period_start`,`current_period_end`,`notes`,`created_at`,`updated_at`)
SELECT o.id, (SELECT id FROM `plans` WHERE slug='pro' LIMIT 1), 'active', 'monthly', NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY),
       'Created by v1.1.0 to v2.0.0 upgrade — review in Platform Admin.', NOW(), NOW()
FROM `organisations` o WHERE o.deleted_at IS NULL;

SET FOREIGN_KEY_CHECKS=1;
