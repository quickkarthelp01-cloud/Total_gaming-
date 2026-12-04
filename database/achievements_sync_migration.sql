-- ============================================================
-- Achievements Sync Migration
-- Add show_on_home column to achievements table
-- ============================================================

ALTER TABLE `achievements` 
ADD COLUMN `show_on_home` TINYINT(1) NOT NULL DEFAULT 1 AFTER `sort_order`;
