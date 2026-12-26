-- 2.1.0 -> 2.2.0: free access per business. Run once in phpMyAdmin, before uploading the new files.
ALTER TABLE `subscriptions` ADD COLUMN `is_free` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cancel_at_period_end`;
