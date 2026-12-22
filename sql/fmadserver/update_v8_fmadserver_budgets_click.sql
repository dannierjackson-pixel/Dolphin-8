-- FM Ad Server: ad budgets and daily ad spend.
-- Run once on an existing Dolphin database, then clear the cache.
-- Safe to run again: existing columns are kept.

SET SESSION sql_mode = '';

ALTER TABLE `bx_fmadserver_ads`
  ADD COLUMN IF NOT EXISTS `daily_budget_cents` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `duration_seconds`,
  ADD COLUMN IF NOT EXISTS `total_budget_cents` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `daily_budget_cents`;

ALTER TABLE `bx_fmadserver_ad_daily_stats`
  ADD COLUMN IF NOT EXISTS `spend_cents` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `clicks`;
