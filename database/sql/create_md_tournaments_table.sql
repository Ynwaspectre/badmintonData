CREATE TABLE `md_tournaments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tid` bigint(20) UNSIGNED NOT NULL COMMENT '来源ID',
  `name` varchar(255) NOT NULL COMMENT '赛事名称',
  `logo_url` varchar(255) DEFAULT NULL COMMENT '赛事Logo',
  `grade` varchar(100) DEFAULT NULL COMMENT '赛事级别',
  `start_date` date DEFAULT NULL COMMENT '开始日期',
  `end_date` date DEFAULT NULL COMMENT '结束日期',
  `location` varchar(255) DEFAULT NULL COMMENT '举办地点',
  `prize_money` varchar(100) DEFAULT NULL COMMENT '奖金',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tid` (`tid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='赛事表';

