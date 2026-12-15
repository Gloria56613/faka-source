-- 发卡网源码 · 数据库结构（MySQL 8.0+，对应应用版本 1.0.3）
-- 不包含任何演示/真实数据；首次部署后访问 /register 创建第一位平台管理员。
-- 已有站点升级到 1.0.3 请执行 migrations/1.0.3.sql，不要删除旧表。
CREATE TABLE `ann_reads` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ann_id` int NOT NULL,
  `merchant_id` int NOT NULL,
  `read_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk` (`ann_id`,`merchant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `announcements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(120) NOT NULL,
  `body` mediumtext NOT NULL,
  `level` enum('info','warn','danger') DEFAULT 'info',
  `force_sec` int DEFAULT '2',
  `audience` enum('all','merchants','super') DEFAULT 'merchants',
  `enabled` tinyint DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `merchant_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_en` (`enabled`,`created_at`),
  KEY `idx_mid` (`merchant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `cards` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int DEFAULT NULL,
  `content` text COLLATE utf8mb4_unicode_ci,
  `status` tinyint DEFAULT '0',
  `order_id` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `merchant_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx` (`product_id`,`status`),
  KEY `idx_mid` (`merchant_id`),
  KEY `idx_mid_product_status` (`merchant_id`,`product_id`,`status`),
  KEY `idx_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort` int DEFAULT '0',
  `hidden` tinyint DEFAULT '0',
  `merchant_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_mid` (`merchant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `coupons` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` enum('discount','reduce') COLLATE utf8mb4_unicode_ci DEFAULT 'reduce',
  `value` decimal(10,2) DEFAULT '0.00',
  `min_amount` decimal(10,2) DEFAULT '0.00',
  `stock` int DEFAULT '0',
  `used` int DEFAULT '0',
  `expires_at` datetime DEFAULT NULL,
  `enabled` tinyint DEFAULT '1',
  `merchant_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `idx_mid` (`merchant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `deleted_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kind` varchar(20) NOT NULL,
  `ref_id` int NOT NULL,
  `data` mediumtext NOT NULL,
  `by_admin` varchar(64) DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kind_time` (`kind`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `disclaimer_ok` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sid` varchar(64) NOT NULL,
  `ip` varchar(64) DEFAULT '',
  `ua` varchar(255) DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sid` (`sid`),
  KEY `idx_ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `email_codes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `code` varchar(8) NOT NULL,
  `purpose` varchar(24) DEFAULT 'reg',
  `tries` int DEFAULT '0',
  `used` tinyint DEFAULT '0',
  `ip` varchar(64) DEFAULT '',
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ec` (`email`,`code`,`purpose`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `ip_blocks` (
  `ip` varchar(64) NOT NULL,
  `reason` varchar(200) NOT NULL DEFAULT '',
  `hits` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime DEFAULT NULL,
  `unblocked` tinyint NOT NULL DEFAULT '0',
  `unblocked_at` datetime DEFAULT NULL,
  `level` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`ip`),
  KEY `idx_exp` (`expires_at`),
  KEY `idx_un` (`unblocked`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `ip_offense` (
  `ip` varchar(64) NOT NULL,
  `fails` int NOT NULL DEFAULT '0',
  `blocks` int NOT NULL DEFAULT '0',
  `first_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `last_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ip`),
  KEY `idx_fails` (`fails`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `login_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `merchant_id` int NOT NULL DEFAULT '0',
  `username` varchar(64) DEFAULT '',
  `ip` varchar(64) DEFAULT '',
  `ip_region` varchar(120) DEFAULT '',
  `ua` varchar(255) DEFAULT '',
  `device` varchar(40) DEFAULT '',
  `ok` tinyint DEFAULT '1',
  `reason` varchar(60) DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mid_time` (`merchant_id`,`created_at`),
  KEY `idx_ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `merchants` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(64) NOT NULL,
  `pass_hash` varchar(255) NOT NULL,
  `email` varchar(191) NOT NULL,
  `email_verified` tinyint DEFAULT '0',
  `shop_name` varchar(100) DEFAULT '',
  `slug` varchar(64) DEFAULT NULL,
  `logo` varchar(255) DEFAULT '',
  `notice` text,
  `status` tinyint DEFAULT '1',
  `is_admin` tinyint DEFAULT '0',
  -- 收款方式：merchant=商户自行配置收款；platform=平台统一收款（仅平台管理员可切换）
  `pay_mode` enum('merchant','platform') NOT NULL DEFAULT 'merchant',
  `reg_ip` varchar(64) DEFAULT '',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_slug` (`slug`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int DEFAULT NULL,
  `product_id` int DEFAULT NULL,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty` int DEFAULT '1',
  `price` decimal(10,2) DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `idx` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `no` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `query_pw` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `amount` decimal(10,2) DEFAULT '0.00',
  `discount` decimal(10,2) DEFAULT '0.00',
  `fee` decimal(10,2) DEFAULT '0.00',
  `pay_method` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `trade_no` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `status` tinyint DEFAULT '0',
  `contact` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `coupon_code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `result_html` text COLLATE utf8mb4_unicode_ci,
  `created_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `paid_at` datetime DEFAULT NULL,
  `closed_reason` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `mail_sent` tinyint DEFAULT '0',
  `notified_mail` tinyint DEFAULT '0',
  `merchant_id` int NOT NULL DEFAULT '0',
  -- 平台统一收款快照：下单时确定，之后切换商户收款方式不会影响历史订单
  `collect_mode` tinyint NOT NULL DEFAULT '0',          -- 0=商户自收 1=平台代收
  `pay_owner_id` int NOT NULL DEFAULT '0',              -- 实际收款通道所属商户（平台代收时为平台管理员）
  `platform_fee` decimal(10,2) NOT NULL DEFAULT '0.00', -- 平台手续费（平台留存）
  `settle_amount` decimal(10,2) NOT NULL DEFAULT '0.00',-- 应结算给商户的金额（仅平台代收订单）
  `paid_verified` tinyint NOT NULL DEFAULT 0,           -- 1=已由支付回调/平台管理员确认收款；平台余额只统计此类订单
  PRIMARY KEY (`id`),
  UNIQUE KEY `no` (`no`),
  KEY `idx_s` (`status`),
  KEY `idx_t` (`trade_no`),
  KEY `idx_mid` (`merchant_id`),
  KEY `idx_mid_status_paid` (`merchant_id`,`status`,`paid_at`),
  KEY `idx_status_created` (`status`,`created_at`),
  KEY `idx_mid_collect_status` (`merchant_id`,`collect_mode`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cat_id` int DEFAULT '0',
  `title` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtitle` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `price` decimal(10,2) DEFAULT '0.00',
  `orig_price` decimal(10,2) DEFAULT '0.00',
  `delivery_type` enum('card','template','manual') COLLATE utf8mb4_unicode_ci DEFAULT 'card',
  `template_text` text COLLATE utf8mb4_unicode_ci,
  `delivery_text` text COLLATE utf8mb4_unicode_ci,
  `fee_mode` enum('buyer','shop') COLLATE utf8mb4_unicode_ci DEFAULT 'buyer',
  `limit_total` int DEFAULT '0',
  `limit_daily` int DEFAULT '0',
  `contact_type` enum('none','phone','email') COLLATE utf8mb4_unicode_ci DEFAULT 'none',
  `need_query_pw` tinyint DEFAULT '1',
  `status` tinyint DEFAULT '1',
  `sales` int DEFAULT '0',
  `sort` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `merchant_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_mid` (`merchant_id`),
  KEY `idx_mid_status_sort` (`merchant_id`,`status`,`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `rate` (
  `rk` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `n` int DEFAULT '0',
  `ts` datetime DEFAULT NULL,
  PRIMARY KEY (`rk`),
  KEY `idx_ts` (`ts`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `settings` (
  `k` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `v` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `withdraws` (
  `id` int NOT NULL AUTO_INCREMENT,
  `out_biz_no` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `type` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT 'alipay',
  `account` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remark` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT '',
  -- auto=平台管理员自动代付；manual=商户自收台账；platform=平台代收余额提现申请
  `mode` enum('auto','manual','platform') COLLATE utf8mb4_unicode_ci DEFAULT 'manual',
  `biz_no` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `status` tinyint DEFAULT '0',
  `err` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `done_at` datetime DEFAULT NULL,
  `merchant_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `out_biz_no` (`out_biz_no`),
  KEY `idx_mid_mode_status` (`merchant_id`,`mode`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
