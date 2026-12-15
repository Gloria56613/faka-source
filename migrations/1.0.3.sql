-- ============================================================
-- 发卡网源码 1.0.2 -> 1.0.3 数据库升级脚本
-- 适用：MySQL 8.0+；执行前请完整备份数据库。
-- 执行一次即可（请勿重复执行；重复执行会因列/索引已存在而报错）。
-- ============================================================

-- 1) 商户收款方式：merchant=商户自收；platform=平台统一收款（由平台管理员在 "商户管理" 中切换）
ALTER TABLE `merchants`
  ADD COLUMN `pay_mode` ENUM('merchant','platform') NOT NULL DEFAULT 'merchant' AFTER `is_admin`;

-- 2) 订单收款归属、平台手续费快照与收款确认标记
--    paid_verified=1 只会由验签成功的支付入账，或平台管理员在「平台代收订单」中确认线下收款时写入；
--    商户自收订单的手工发货也会标记，但平台余额只统计 collect_mode=1 的订单。
ALTER TABLE `orders`
  ADD COLUMN `collect_mode` TINYINT NOT NULL DEFAULT 0 AFTER `merchant_id`,
  ADD COLUMN `pay_owner_id` INT NOT NULL DEFAULT 0 AFTER `collect_mode`,
  ADD COLUMN `platform_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `pay_owner_id`,
  ADD COLUMN `settle_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `platform_fee`,
  ADD COLUMN `paid_verified` TINYINT NOT NULL DEFAULT 0 AFTER `settle_amount`,
  ADD KEY `idx_mid_collect_status` (`merchant_id`,`collect_mode`,`status`);

-- 3) 提现记录增加"平台代收余额提现申请"模式；已有 auto/manual 记录保持不变
ALTER TABLE `withdraws`
  MODIFY COLUMN `mode` ENUM('auto','manual','platform') COLLATE utf8mb4_unicode_ci DEFAULT 'manual',
  ADD KEY `idx_mid_mode_status` (`merchant_id`,`mode`,`status`);

-- 说明：
--   * 历史订单默认 collect_mode=0、pay_owner_id=0（按原商户归属处理），不会自动变成平台代收；
--     因此升级不会给旧订单补记余额，也不会影响旧订单的支付回调与查单。
--   * 升级后旧商户默认 pay_mode='merchant'，仍按原方式自行配置收款。
--   * 平台统一收款由平台管理员在后台按商户选择；平台手续费在后台"支付与店铺 → 平台手续费"中设置。
--   * 平台代收订单列表（仅平台管理员）：/admin/orders?scope=platform；线下收款需在该页确认收款后才会进入商户余额。
