CREATE TABLE `md_tournaments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tid` bigint(20) NOT NULL COMMENT '来源网站ID',
  `name` varchar(255) NOT NULL COMMENT '赛事名称',
  `cover_url` varchar(255) DEFAULT NULL COMMENT '赛事封面图',
  `level` varchar(50) DEFAULT NULL COMMENT '赛事级别',
  `start_date` date DEFAULT NULL COMMENT '开始日期',
  `end_date` date DEFAULT NULL COMMENT '结束日期',
  `location` varchar(100) DEFAULT NULL COMMENT '举办地点',
  `prize_money` varchar(100) DEFAULT NULL COMMENT '奖金',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_tid` (`tid`),
  KEY `idx_start_date` (`start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='赛事表';

