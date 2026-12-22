-- FM Ad Server: daily impression and click counts for each ad.
-- Run once on an existing Dolphin database, then clear the cache.
-- Safe to run again: the table is kept, and counts are rebuilt from ad_events.

SET SESSION sql_mode = '';

CREATE TABLE IF NOT EXISTS `bx_fmadserver_ad_daily_stats` (
  `ad_id` BIGINT UNSIGNED NOT NULL,
  `stat_date` DATE NOT NULL,
  `impressions` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `clicks` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`ad_id`, `stat_date`),
  KEY `idx_fmadserver_daily_date` (`stat_date`),
  CONSTRAINT `fk_fmadserver_daily_ad` FOREIGN KEY (`ad_id`) REFERENCES `bx_fmadserver_ads` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Fill daily totals from the events that are already stored.
INSERT INTO `bx_fmadserver_ad_daily_stats` (`ad_id`, `stat_date`, `impressions`, `clicks`)
SELECT `ad_id`, DATE(`created_at`),
       COALESCE(SUM(`event_type` = 'impression'), 0),
       COALESCE(SUM(`event_type` = 'click'), 0)
FROM `bx_fmadserver_ad_events`
GROUP BY `ad_id`, DATE(`created_at`)
ON DUPLICATE KEY UPDATE
  `impressions` = VALUES(`impressions`),
  `clicks` = VALUES(`clicks`);
