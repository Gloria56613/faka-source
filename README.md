# 发卡网源码

> 轻量级多商户发卡 / 卡密自动发货系统 · PHP 8 + MySQL 8 · 无框架、无 Composer 依赖
>
> **当前版本：1.0.3（需要部署实测）** · **作者：眠梦** · 开源协议：[MIT](LICENSE)
> 仓库地址：[Gloria56613/faka-source](https://github.com/Gloria56613/faka-source)
> GitHub Topics：`faka`（发卡） · `web-source`（网页源码） · `self-service-delivery`（自助发货）

一个自建的数字商品自动发卡站：支持多商户独立店铺、商品/分类/优惠券、卡密库存、模板/人工发货、邮箱交付、订单查询、易支付 / 虎皮椒 / 支付宝官方 / 微信支付官方 / 线下转账、商户入驻、平台统一收款与余额提现、平台公告与后台管理。

> ⚠️ **1.0.3 更新提醒：本版本改动了数据库结构、支付路由和提现资金流程，需要在部署环境中实测。**
> 1.0.2 版本已保留在 GitHub tag/release `v1.0.2`，不会被覆盖；1.0.3 的完整更新内容、数据库升级脚本和部署实测清单见 [CHANGELOG.md](CHANGELOG.md) 与 [`docs/PLATFORM_COLLECTION.md`](docs/PLATFORM_COLLECTION.md)。
> 升级前请先备份数据库和 `app/config.local.php`，执行 `migrations/1.0.3.sql`，并在测试商户/沙箱金额下验证通过后再开放真实交易。

> **重要：本仓库是脱敏后的开源版本。**
> 已移除原生产包中的数据库备份（`database/*.sql.gz`）、运行数据（`data/uploads`、`data/cache`、`data/music`）、历史迁移 SQL（`server_scripts/`）与全部真实密钥。
> 旧备份中曾包含真实数据库密码、SMTP 授权码、支付商户密钥、用户邮箱、订单和卡密。**如果你拿到过旧包，请立刻轮换这些密钥与密码，并让旧卡密作废。**

---

## 可替换项一览（部署前先看这里）

下表列出所有和作者个人环境绑定的内容。配置示例与部署示例文件中也有对应注释，Fork 或部署时按需修改即可。

| 类别 | 位置 / 配置项 | 说明 |
|---|---|---|
| 作者署名 **眠梦** | `README.md`、`LICENSE`、`app/bootstrap.php` 等文件头 | 开源署名；Fork 时可保留或替换，请遵守 MIT 许可 |
| 项目名 **发卡网源码** / 默认店铺名 **梦璃发卡网** | `README.md`、`CHANGELOG.md`、后台「支付与店铺」的店铺名称；代码中默认值（搜索 `梦璃发卡网`） | **【可替换】** 项目名与站点品牌文案，改成自己的站名即可 |
| 数据库连接 | `app/config.local.php`（`db_host` / `db_port` / `db_name` / `db_user` / `db_pass`）；或 `FK_DB_*` 环境变量 | **【必须替换】** 源码中不再硬编码数据库密码 |
| 对外访问地址 | `app/config.local.php` 的 `app_url`（或 `FK_APP_URL`） | **【强烈建议替换】** 用于支付回调、邮件链接；不填则按请求 Host 推导，可能受 Host 头影响 |
| 时区 | `app/config.local.php` 的 `app_timezone`（默认 `Asia/Shanghai`） | **【可替换】** 统一 PHP 时区 |
| 调试开关 | `app/config.local.php` 的 `debug`（生产必须 `false`） | 关闭时不再通过 `?debug=1` 输出堆栈 |
| 第一位平台管理员 | 安装后访问 `/register` 创建；或 `php bin/admin.php create-admin`、`promote`、`reset-password` | **【无默认账号/密码】** 第一个注册账号自动成为管理员，无需邮箱验证码；之后商户注册需验证码 |
| 发信服务 SMTP | 后台「支付与店铺 → 邮件通知」；`settings` 表 `mail_cfg` | **【必须配置】** 首次安装默认关闭；不配置 SMTP 时普通商户无法注册，买家也收不到交付邮件 |
| 支付通道 | 后台「支付与店铺 → 收款通道」；`settings` 表 `m{id}_pay_channels` 等 | **【必须配置】** 商户自收模式下各商户配置自己的易支付/虎皮椒/支付宝/微信/线下收款；平台管理员另有全网兜底配置 |
| 平台统一收款开关 | 后台「商户管理」每个商户的收款方式（`merchants.pay_mode` = `platform` / `merchant`） | **【可替换/可选】** 仅平台管理员可切换；选为平台代收的商户使用平台管理员的收款通道，且不能自行修改支付配置 |
| 平台手续费 | 后台「支付与店铺 → 平台手续费（仅平台管理员可配置）」：`platform_fee_pct`、`platform_fee_side`（买家/商家承担） | **【可替换】** 仅对平台代收订单生效；按优惠后商品金额计算；目前为全局费率 |
| 支付网关地址 | 后台通道配置里的「接口地址」；代码内 `app/lib/channels.php`、`app/lib/gateways.php` | **【可替换】** 只允许 `https://`，并已拦截内网/回环地址以防 SSRF |
| 默认音乐歌单与外部曲库 | `app/extend.php` 的默认歌单、`app/lib/music.php` 的外部 API | **【建议替换/关闭】** 默认歌单引用了第三方歌曲，公开部署请换成无版权内容或关闭音乐模块 |
| IP 归属地服务 | `app/loginlog.php`（pconline / ip-api / ipapi.co） | **【可替换】** 登录日志的 IP 属地区查询；可改为自建/关闭 |
| Nginx 域名与证书 | `deploy/nginx/faka.conf`：`example.com`、`/var/www/faka`、`/etc/nginx/ssl/faka`、`php8.1-fpm.sock` | **【必须替换】** 示例配置，按实际域名/路径/PHP 版本修改 |
| PHP / 上传限制 | `deploy/php/99-faka-upload.ini`、`deploy/php/99-opcache-faka.ini`、Nginx 的 `client_max_body_size` | **【可替换】** 已按 20MB 音频上传对齐（建议 25m / 20M / 24M） |
| 定时任务 | `deploy/cron/faka`、`deploy/cron/faka-backup` 中的 `/var/www/faka`、`www-data`、`/usr/bin/php` | **【可替换】** 关单/补单/补发任务与备份任务 |
| 备份路径与数据库凭据 | `deploy/backup/backup.sh`、`/etc/faka/mysql-backup.cnf`（见 `docs/BACKUP.md`） | **【必须替换】** 备份目录、保留天数、只读备份账号 |
| 默认主题与样式 | `app/views/shop.css` | **【可替换】** 品牌色、圆角、字体等 |
| 仓库 URL | 本 README 顶部与「作者与许可」 | **【可替换】** 当前为 `https://github.com/Gloria56613/faka-source`；Fork 后改成自己的地址 |

> 想省事：先把 `config.local.php`、SMTP、收款通道这三项弄好，站点就能跑。品牌/文案/主题可以之后再改。

---

## 1.0.3 重点更新（需要部署实测）

### 平台统一收款（平台管理员收取手续费）

- 平台管理员可在「商户管理」中**逐个商户**切换收款方式：
  - `平台代收`：该商户所有新订单使用平台管理员自己的收款通道，款项进入平台账户，由平台管理员统一结算给商户；
  - `商户自收`：保持原方式，商户自行配置收款通道，货款直接进商户自己的账户。
- 平台代收商户**不能自行修改收款配置**（后台隐藏支付设置，服务端拒绝保存/测试收款通道，收款密钥不会下发给商户）；只有平台管理员能修改平台通道和平台手续费。
- 平台管理员可在「支付与店铺」配置**平台手续费率**（0–100%，按优惠后商品金额）及承担方：
  - 买家承担：下单时加收，计入买家实付；
  - 商家承担：从商户结算金额中扣除。
- 订单保存收款归属和手续费快照（`collect_mode` / `pay_owner_id` / `platform_fee` / `settle_amount` / `paid_verified`）；后续切换收款方式或修改费率，不影响已下单订单。
- 下单页、`/api/calc`、支付跳转、支付回调、主动查单、旧版易支付/支付宝/微信/虎皮椒通道全部按订单收款归属取配置。
- 平台管理员可在「商户管理」开启平台代收，并在订单管理中查看**平台代收订单**：显示所属商户、平台手续费、结算金额；线下转账订单需平台管理员确认收款（`paid_verified=1`）后才计入商户余额。普通商户不能自行把平台代收订单标记为已付款，防止自造余额。

### 平台代收余额与提现申请

- 平台代收商户新增可用余额 = 已确认平台代收订单的结算金额 − 待处理/处理中/已到账的提现申请金额。
- 提现改为**申请表**：申请金额不能超过当前可用余额（并发申请有锁保护），可由平台管理员**自动打款 / 线下已付 / 拒绝**。
- 提现队列、余额和操作权限均按平台管理员 / 平台代收商户 / 自收商户隔离；商户不能把自己的平台代收申请标记为已打款。
- 商户自收模式保留原「手动记账」台账；平台代收商户只能走余额申请。
- 数据库升级脚本：`migrations/1.0.3.sql`（旧订单不会追溯计入平台余额）。
- 详细说明：[`docs/PLATFORM_COLLECTION.md`](docs/PLATFORM_COLLECTION.md)；完整更新清单与实测清单：[CHANGELOG.md](CHANGELOG.md)。

> ⚠️ 1.0.3 涉及资金流程，**上线前必须在测试环境逐项实测**：平台代收/自收两种模式、买家/商家承担手续费、回调入账、平台代收订单确认、余额计算、并发提现申请、管理员打款/拒绝、旧订单兼容。作者未在真实资金环境中完成这些联调。

---

## 相比原始生产包的优化

本次整理重点处理了安全、资金和可用性问题，主要改动如下（更细的审计记录留在维护者本地，不随仓库公开）：

- **订单卡密访问控制**：`/shop/done` 不再仅凭订单号显示卡密；下单/查单成功后写入会话访问授权（7 天），丢失会话需通过「订单查询」输入查单密码或下单邮箱。订单号随机部分由 6 位提升到 12 位。
- **支付安全**：四类支付回调都校验实付金额与商户身份；修复支付宝异步通知被易支付分支提前拦截的问题；主动查单会校验签名（在网关支持范围内）；修复支付超时后到账无法补发的问题；支付配置二次校验支持旧版支付宝/微信/线下通道。
- **提现越权（1.0.2 基线）**：普通商户不能再调用自动代付 `run/poll`，也不能修改全局提现模式/限额；创建、查单、手动完成、删除都会校验归属或超管权限。1.0.3 进一步加入平台代收余额申请与管理员审批队列，见上方 1.0.3 说明。
- **跨租户修复**：`mset_setting()` 不再被 `?s=<slug>` 污染，商户保存设置不会写到主站；回收站仅平台管理员可见；分类管理不跨租户，修复由此导致的存储型 XSS；修复支付宝/微信密钥在留空保存时错误回退到平台密钥的问题。
- **权限与输入**：修复优惠券保存的绑定错位、回收站恢复丢失归属、后台改密写错表、关闭注册仍能 POST、后台诊断与自检越权、上传/展示类 XSS、页脚 XSS、JS 属性内引号注入等。
- **配置与部署**：移除硬编码数据库密码与个人邮箱；支持 `config.local.php` / 环境变量；首个管理员改为「首次注册自动成为管理员」，不再需要默认账号；移除网页版 `install.php`，改为 CLI 安装与管理员工具；出站 HTTPS 与 SMTP 恢复证书校验；补全可复现的 schema（不再依赖 40 多份演进 SQL）；提供 Nginx/PHP-FPM/cron/备份示例与文档。
- **工程化**：补齐 `.gitignore`、`README`、`LICENSE`、部署与备份文档；增加常用索引（原生产库结构基础上）。

> 说明：这是静态整理与功能升级版本，原项目没有自动化测试，支付渠道和资金流程也无法在本地直接联调；1.0.3 上线前请务必用测试商户/沙箱金额走一遍「1.0.3 部署实测清单」。

---

## 功能

- 多商户：`/s/{slug}` 独立店铺，商品、分类、卡密、优惠券、订单、收款通道隔离
- 商品：卡密自动发货、固定模板发货、人工发货；限购、排序、维护状态、图片上传
- 卡密：批量导入、自动去重、售出锁定、库存不足转待补发、定时补发、删除留档恢复
- 支付：易支付 V1/V2、虎皮椒、支付宝官方（当面付/电脑网站）、微信 V2、线下转账；平台管理员可为部分商户开启「平台统一收款」
- 订单：下单留邮箱、查单密码、订单查询、交付邮件、店主新单通知、超时关单；平台代收订单保存收款归属、平台手续费与结算金额快照
- 商户：自助注册（邮箱验证码）、独立店铺；商户自收保留提现台账，平台代收商户使用可用余额 + 提现申请，由平台管理员统一打款
- 平台：公告、商户管理、登录日志、IP 拉黑/白名单、环境诊断、回收站、扩展中心（公告/客服/音乐/特效等）
- 运营：后台看板、优惠券、邮件通知、备份与 cron 示例

## 环境要求

- PHP **8.1+**（建议 8.2/8.3；PHP 8.1 已接近/结束官方支持）
- MySQL **8.0+**（schema 使用了 `utf8mb4_0900_ai_ci` 等排序规则）
- Nginx（示例配置在 `deploy/nginx/faka.conf`）
- PHP 扩展：`pdo_mysql`、`curl`、`openssl`、`mbstring`
- 无 Composer / 无 Node 构建步骤（前端资源直接提供）

## 安装

### 0. 获取代码并保护配置

```bash
# 把整个仓库放到例如 /var/www/faka；Web 根目录必须指向 /var/www/faka/public
cd /var/www/faka
cp app/config.example.php app/config.local.php
# 编辑 app/config.local.php：数据库、app_url、时区
chmod 640 app/config.local.php
```

### 1. 建库

```sql
CREATE DATABASE faka DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'faka'@'127.0.0.1' IDENTIFIED BY '请换成强密码';
GRANT ALL PRIVILEGES ON faka.* TO 'faka'@'127.0.0.1';
FLUSH PRIVILEGES;
```

把同样的账号/密码填进 `app/config.local.php`。

### 2. 初始化表结构

```bash
php bin/install.php
```

只创建缺失表（`CREATE TABLE IF NOT EXISTS`），不写入演示数据或管理员账号。

### 3. 配置 Nginx / PHP-FPM

- 复制 `deploy/nginx/faka.conf` 为站点配置，替换 `example.com`、`/var/www/faka`、证书路径、PHP-FPM socket
- 复制 `deploy/php/99-faka-upload.ini`、`deploy/php/99-opcache-faka.ini`、`deploy/php/99-hardening.ini` 到 PHP 配置目录
- `deploy/php/www.conf` 是一份精简的 PHP-FPM pool 示例（会替换系统默认 pool），如直接使用请先备份原配置并按实际 PHP 版本/用户调整；已有 FPM 配置的可只参考其中的 `pm`、超时与安全项
- **Web 根目录必须是 `public/`**，不要把 `app/`、`data/`、`config.local.php`、`deploy/`、`bin/` 暴露出去
- `data/` 下 `uploads/`、`cache/`、`music/` 需要对 PHP-FPM 用户可写
- PHP-FPM 用户需要能读取 `app/config.local.php`（建议 640，属组与 FPM 用户一致）

```bash
nginx -t && systemctl reload nginx
systemctl restart php8.1-fpm   # 按实际 PHP 版本调整
```

### 4. 创建第一位平台管理员（重要）

打开 `https://你的域名/register`：

- 当数据库里还没有任何账号时，注册页显示为「首次初始化：创建平台管理员」
- 填写账号、邮箱、密码（**至少 8 位**）即可；**不需要邮箱验证码**（此时可能还没配置 SMTP）
- 创建完成后自动登录，并成为 `is_admin=1` 的平台管理员；该首次入口会立刻关闭
- 之后商户注册恢复为「邮箱验证码」流程，需要先在后台配置 SMTP

> 安全提醒：全新站点部署完成后请尽快完成首次管理员创建。若担心暴露到公网被抢注，可先在 Nginx 限制来源 IP，或直接使用 CLI 预创建管理员：
>
> ```bash
> php bin/admin.php create-admin admin you@example.com
> # 按提示输入密码；随后 /register 会按正常注册模式运行
> ```

常用管理员工具：

```bash
php bin/admin.php list
php bin/admin.php promote <已有账号>
php bin/admin.php reset-password <账号>
```

如果数据库里已有商户但缺少管理员，前台不会自动提升任何新注册用户；请使用上面的 CLI 修复。

### 5. 后台配置

登录 `/admin/login`：

1. 「支付与店铺」：设置店铺信息、SMTP 发信、收款通道（务必使用自己的商户号与密钥）；平台管理员在此配置平台通道与「平台手续费」
2. 「扩展中心」：按需开启公告/客服/音乐/特效（音乐默认歌单建议替换或关闭）
3. 「商户管理」：开放/关闭商户自助注册；平台管理员可逐个商户切换「平台代收 / 商户自收」
4. 「余额与提现」：平台代收商户在此查看可用余额并提交提现申请；平台管理员在此处理所有商户的申请
5. 用测试商品走一遍：下单 → 支付 → 回调 → 发货 → 邮件 → 查单 → 补发；平台代收链路另见 `docs/PLATFORM_COLLECTION.md`

### 6. 定时任务与备份

- 应用 cron：`deploy/cron/faka`（每 5 分钟：补单、超时关单、补发、限流清理）
- 备份 cron：`deploy/cron/faka-backup` + `deploy/backup/backup.sh`
- 安装与恢复步骤见 [`docs/DEPLOY.md`](docs/DEPLOY.md) 与 [`docs/BACKUP.md`](docs/BACKUP.md)

## 从 1.0.2 升级到 1.0.3（重要）

1. **备份**：数据库完整备份 + 备份 `app/config.local.php`。
2. 更新代码到 `v1.0.3`。
3. 执行数据库升级脚本（只需执行一次）：

   ```bash
   mysql -u root -p faka < migrations/1.0.3.sql
   ```

4. 如启用了 OPcache，重载 PHP-FPM 使新代码生效：

   ```bash
   systemctl reload php8.1-fpm   # 按实际版本调整
   ```

5. 登录后台确认：
   - 「商户管理」出现收款方式列（平台代收/商户自收），默认全部为商户自收；
   - 「支付与店铺」出现「平台统一收款 / 平台手续费」设置（仅平台管理员可见）；
   - 平台代收商户的支付配置区域被锁定，提现页显示可用余额与申请入口。
6. 按 [CHANGELOG.md](CHANGELOG.md) 的「1.0.3 部署实测清单」逐项验证；验证通过前不要切换真实商户或开放真实支付。

> 升级不会自动把历史订单改成平台代收，也不会给旧订单补记余额；新能力从 1.0.3 之后创建的订单开始生效。
> 1.0.2 的代码与 tag 保留在 GitHub，可按需回退；回退前请先备份数据，注意 1.0.3 新增字段对旧代码通常兼容但不要反向改写数据。

## 配置项说明

`app/config.example.php` 的完整说明：

| 键 | 环境变量 | 说明 |
|---|---|---|
| `db_host` | `FK_DB_HOST` | 数据库主机 |
| `db_port` | `FK_DB_PORT` | 端口，默认 3306 |
| `db_name` | `FK_DB_NAME` | 数据库名 |
| `db_user` | `FK_DB_USER` | 数据库用户 |
| `db_pass` | `FK_DB_PASS` | 数据库密码 |
| `app_url` | `FK_APP_URL` | 对外 URL，如 `https://faka.example.com` |
| `app_timezone` | `FK_APP_TIMEZONE` | PHP 时区 |
| `debug` | `FK_DEBUG` | 生产务必为 `false` |

环境变量适合容器/托管平台；PHP-FPM 默认 `clear_env` 下不一定能读到，推荐优先使用 `app/config.local.php`。

## 目录结构

```
app/                 业务代码（PHP，无框架）
  bootstrap.php      配置加载、DB、会话、公共函数
  admin.php          后台（商户/平台共用，按 is_admin 区分权限）
  shop.php           前台店铺路由
  pay.php            下单/回调/查单
  fulfill.php        自动发货
  merchant.php       商户、注册、店铺隔离、支付配置
  register.php       注册与首次管理员入口
  withdraw.php       提现台账、平台代收余额与提现申请
  lib/               支付、邮件、通道、音乐、支付宝签名
  views/             全部页面模板与 CSS/二维码 JS
bin/                 仅 CLI 的安装与管理员工具
public/              唯一 Web 根目录（index.php）
data/                运行时可写目录（uploads/cache/music，内容不入库）
deploy/              Nginx / PHP-FPM / cron / 备份示例
docs/                部署、备份、平台代收说明
migrations/          数据库升级脚本（1.0.3/1.0.3.sql）
schema.sql           完整数据库结构（MySQL 8.0+）
CHANGELOG.md         版本更新与部署实测清单
```

## 安全说明

- **不要把 `app/config.local.php`、`data/`、数据库备份、`.env` 提交到 Git**；`.gitignore` 已覆盖常见文件，但仍请在提交前检查
- 后台账号统一使用 `merchants` 表与 `password_hash()`；已移除旧 `admin` 表认证路径与遗留 session 提权逻辑
- 支付回调必须带有效签名，并比对金额与商户配置；务必把 `app_url` 配成 HTTPS 域名，不要依赖 Host 头
- 生产环境 `debug=false`，`display_errors=0`，只暴露 `public/`
- 首次管理员入口在空库时对公网可见，部署后请立即创建；也可用 CLI 预创建
- 普通商户注册依赖 SMTP，请配置真实可用的发信服务；不配置时前台会给出明确提示
- 支付渠道需要自行申请与合规使用；不要在代码或仓库中保存真实密钥
- 如果从旧生产包迁移：轮换数据库密码、SMTP 授权码、支付平台密钥，并处理旧卡密/未支付订单

## 已知限制

- 没有自动化测试套件；支付网关（尤其易支付 V2、虎皮椒、支付宝/微信官方）需要按实际商户后台联调验证
- 平台统一收款为可选的**按商户**开关；平台手续费目前是全局费率，暂不支持按商户单独费率
- 自动提现依赖易支付代付能力；商户自收模式下货款直接进入其自己的支付账户，平台代收模式下款项进入平台账户并由平台结算给商户
- 没有自动退款/争议处理；退款需商户在支付平台操作后人工维护订单/余额
- 1.0.3 新增的平台代收、平台手续费、余额提现和结算流程未在真实资金环境完成联调，务必按 CHANGELOG 的实测清单验证
- 默认音乐模块引用第三方在线曲库与默认歌单，公开部署前请替换为自有/无版权内容或关闭
- PHP 8.1 官方支持已接近结束；建议升级到受支持的 PHP 版本
- 本项目按「自建/小规模多商户」场景整理，未做高并发压测；大规模使用前请评估 MySQL 索引、FPM 进程数与支付查询超时

## 作者与许可

- **作者：眠梦** · GitHub：[@Gloria56613](https://github.com/Gloria56613)
- 仓库：[Gloria56613/faka-source](https://github.com/Gloria56613/faka-source) · 版本记录：[CHANGELOG.md](CHANGELOG.md)
- 许可：[MIT](LICENSE)（可商用、可修改、可再分发，请保留版权与许可声明）
- 内置二维码库 `app/views/qrcode.js` 版权归 Kazuhiko Arase，MIT 许可；详见 [`THIRD_PARTY_NOTICES.md`](THIRD_PARTY_NOTICES.md)
- 如果你基于本项目二次开发，欢迎保留作者署名；也欢迎提交 Issue / PR

> 本项目为作者自建发卡系统的开源清理版，按「现状」提供，不附带任何明示或暗示担保。使用前请自行评估支付、税务、内容合规与数据安全责任。
