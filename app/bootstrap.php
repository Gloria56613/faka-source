<?php
/* 发卡网源码（原梦璃发卡网）- 核心引导 | 作者：眠梦 */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors','0');

define('FK_APP', dirname(__DIR__));
define('FK_VERSION', '1.0.3');

/* ------------------------------------------------------------
 * 本地配置：复制 app/config.example.php 为 app/config.local.php
 * 也可以用 FK_* 环境变量（见 config.example.php）。
 * 不再在源码中硬编码数据库密码，请勿把 config.local.php 提交到版本库。
 * ------------------------------------------------------------ */
$fkConfig = [];
$fkConfigFile = __DIR__ . '/config.local.php';
if (is_file($fkConfigFile)) {
  $loaded = require $fkConfigFile;
  if (is_array($loaded)) $fkConfig = $loaded;
}
$fkCfg = static function (string $key, $default = null) use ($fkConfig) {
  if (array_key_exists($key, $fkConfig)) return $fkConfig[$key];
  $env = getenv('FK_' . strtoupper($key));
  return ($env === false || $env === '') ? $default : $env;
};

define('DB_HOST', (string)$fkCfg('db_host', '127.0.0.1'));
define('DB_PORT', (int)$fkCfg('db_port', 3306));
define('DB_NAME', (string)$fkCfg('db_name', 'faka'));
define('DB_USER', (string)$fkCfg('db_user', 'faka'));
define('DB_PASS', (string)$fkCfg('db_pass', ''));
define('APP_URL', rtrim((string)$fkCfg('app_url', ''), '/'));
define('FK_DEBUG', filter_var($fkCfg('debug', false), FILTER_VALIDATE_BOOLEAN));
date_default_timezone_set((string)$fkCfg('app_timezone', 'Asia/Shanghai'));

/* 商户后台「建议反馈」的收件邮箱。
   默认指向原作者邮箱；下载/二改部署时可在 config.local.php 中改 feedback_email，
   或设置环境变量 FK_FEEDBACK_EMAIL。留空（或填写非法地址）时后台隐藏该入口。 */
define('FEEDBACK_EMAIL', trim((string)$fkCfg('feedback_email', 'gloriastudio@163.com')));

function db(): PDO {
  static $pdo = null;
  if (!$pdo) {
    $pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ]);
  }
  return $pdo;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES); }
function fk_session(): void {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);
  session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','path'=>'/','secure'=>$https]);
  session_name('FKSESSID');
  session_start();
}
function j($data, int $code = 200) { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
function post(string $k, $d = '') { return trim((string)($_POST[$k] ?? $d)); }
function get(string $k, $d = '') { return trim((string)($_GET[$k] ?? $d)); }
function money($n): string { return number_format((float)$n, 2, '.', ''); }

/* 可用的建议反馈邮箱；为空/非法时返回空串（后台侧边栏会隐藏入口） */
function feedback_email(): string {
  if (!defined('FEEDBACK_EMAIL')) return '';
  $email = trim((string)FEEDBACK_EMAIL);
  return ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) ? $email : '';
}

function setting(string $k, $d = '') {
  static $cache = null;
  if ($cache === null) { $cache = []; foreach (db()->query('SELECT k,v FROM settings') as $r) $cache[$r['k']] = $r['v']; }
  return $cache[$k] ?? $d;
}
function set_setting(string $k, $v) {
  db()->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)')->execute([$k, $v]);
}

function csrf_token(): string {
  fk_session();
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
  return $_SESSION['csrf'];
}
function same_origin(): bool {
  $host = (string)($_SERVER['HTTP_HOST'] ?? '');
  foreach ([$_SERVER['HTTP_ORIGIN'] ?? '', $_SERVER['HTTP_REFERER'] ?? ''] as $u) {
    if ($u === '') continue;
    if (parse_url($u, PHP_URL_HOST) === $host) return true;
  }
  return false;
}
function csrf_check() {
  $tok = csrf_token();
  $given = (string)($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? ''));
  if ($given === $tok) return;
  // 兜底：同源请求放行（访客会话轮换、cookie 被拦时不至于下不了单）
  if ($given === '' && same_origin()) return;
  {
    if (($_POST['_form'] ?? '') === '1') {
      fk_session();
      $_SESSION['flash'] = ['ok'=>0,'msg'=>'页面已过期，请刷新后重试'];
      $p = parse_url((string)($_POST['_back'] ?? '/admin/'), PHP_URL_PATH) ?: '/admin/';
      header('Location: ' . (str_starts_with($p, '/admin') ? $p : '/admin/')); exit;
    }
    j(['ok'=>0,'msg'=>'会话过期，请刷新重试'],400);
  }
}

/* 登录限流：按 IP 5 分钟内失败 ≥8 次锁定 */
/* 失败次数检查
   $asPage=true 时用页面渲染错误（登录表单场景），否则返回 JSON（AJAX 场景）
   超出时给出剩余等待时间 */
function rate_check(string $key, int $max = 8, int $win = 180, bool $asPage = false) {
  db()->prepare('DELETE FROM rate WHERE ts < NOW() - INTERVAL 1 DAY')->execute();
  $st = db()->prepare('SELECT n, ts FROM rate WHERE rk=?');
  $st->execute([$key]);
  $row = $st->fetch();
  if (!$row) return;
  $age = time() - strtotime((string)$row['ts']);
  if ($age >= $win) return;                       // 窗口已过，放行
  if ((int)$row['n'] < $max) return;              // 次数未到，放行
  $left = max(1, $win - $age);
  $mins = (int)ceil($left / 60);
  if ($asPage && function_exists('view')) {
    http_response_code(429);
    $msg = '登录失败次数过多，账号已临时锁定，请 ' . $mins . ' 分钟后再试（约 ' . $left . ' 秒）';
    view('admin_login', ['err' => $msg]);
    exit;
  }
  j(['ok'=>0, 'msg'=>"登录失败次数过多，请 {$mins} 分钟后再试（约 {$left} 秒）", 'retry_after'=>$left], 429);
}
function rate_hit(string $key) {
  db()->prepare('INSERT INTO rate(rk,n,ts) VALUES(?,1,NOW()) ON DUPLICATE KEY UPDATE n=n+1,ts=NOW()')->execute([$key]);
}

function pay_config(string $method): array {
  $raw = setting('pay_' . $method, '');
  if (!$raw) return [];
  $a = json_decode($raw, true);
  return is_array($a) ? $a : [];
}

/* 可用支付方式（含手续费率%） */
function available_pay_methods(array $shop): array {
  $list = [];

  /* 锚定商品所属商户：收款通道必须按「这个商品是谁的」来查，
     绝不能依赖当前登录/浏览上下文（否则小号会读到主站的通道） */
  $__pmid = (int)($shop['merchant_id'] ?? 0);
  if ($__pmid <= 0) {
    // 兜底：前台用店铺上下文，后台用登录商户
    $__pmid = function_exists('shop_mid') ? shop_mid() : 0;
    if ($__pmid <= 0 && function_exists('merchant')) {
      $__m = merchant(); $__pmid = $__m ? (int)$__m['id'] : 0;
    }
  }
  // 商户不存在 / 已停用 → 一个支付方式都不给
  if ($__pmid > 0) {
    $__q = db()->prepare('SELECT status FROM merchants WHERE id=?');
    $__q->execute([$__pmid]);
    $__mr = $__q->fetch();
    if (!$__mr || (int)$__mr['status'] !== 1) return [];
  } else {
    return [];
  }

  /* 平台统一收款：被平台管理员选中的商户，买家付款时使用平台管理员的收款通道；
     未选中的商户继续使用自己的收款配置。 */
  $__payOwner = $__pmid;
  if (function_exists('payment_owner_for_merchant')) {
    $__payOwner = payment_owner_for_merchant($__pmid);
    if ($__payOwner <= 0) return [];
    if ($__payOwner !== $__pmid) {
      $__oq = db()->prepare('SELECT status FROM merchants WHERE id=?');
      $__oq->execute([$__payOwner]);
      $__om = $__oq->fetch();
      if (!$__om || (int)$__om['status'] !== 1) return [];
    }
  }

  // 新的多通道体系优先（每商户独立配置；平台代收时使用平台管理员的通道）
  if (function_exists('channels_methods')) {
    foreach (channels_methods($__payOwner) as $k => $v) {
      $list[$k] = ['name'=>$v['name'], 'icon'=>$v['icon'], 'fee'=>$v['fee']];
    }
    if ($list) {
      $of = function_exists('mpay_config') ? mpay_config('offline', $__payOwner) : [];
      if (!empty($of['enabled'])) $list['offline'] = ['name'=>'线下/转账汇款','icon'=>'bank','fee'=>0];
      return $list;
    }
  }

  // 老版单通道配置：仅当收款归属商户自己配了才用（mpay_config 已做隔离）
  $ep = function_exists('mpay_config') ? mpay_config('epay', $__payOwner) : [];
  if (!empty($ep['enabled']) && !empty($ep['api']) && !empty($ep['pid']) && !empty($ep['key'])) {
    if (!empty($ep['use_alipay'])) $list['epay_alipay'] = ['name'=>'支付宝（快捷）','icon'=>'alipay','fee'=>(float)($ep['fee_alipay']??0)];
    if (!empty($ep['use_wxpay']))  $list['epay_wxpay']  = ['name'=>'微信支付（快捷）','icon'=>'wechat','fee'=>(float)($ep['fee_wxpay']??0)];
  }
  $al = function_exists('mpay_config') ? mpay_config('alipay', $__payOwner) : [];
  if (!empty($al['enabled']) && !empty($al['app_id']) && !empty($al['private_key'])) $list['alipay'] = ['name'=>'支付宝','icon'=>'alipay','fee'=>(float)($al['fee']??0)];
  $wx = function_exists('mpay_config') ? mpay_config('wechat', $__payOwner) : [];
  if (!empty($wx['enabled']) && !empty($wx['mch_id']) && !empty($wx['api_key'])) $list['wechat'] = ['name'=>'微信支付','icon'=>'wechat','fee'=>(float)($wx['fee']??0)];
  $of = function_exists('mpay_config') ? mpay_config('offline', $__payOwner) : [];
  if (!empty($of['enabled'])) $list['offline'] = ['name'=>'线下/转账汇款','icon'=>'bank','fee'=>0];
  return $list;
}

require_once __DIR__ . '/lib/mailer.php';
require_once __DIR__ . '/lib/channels.php';
require_once __DIR__ . '/lib/gateways.php';
require_once __DIR__ . '/lib/alipay.sign.php';
require_once __DIR__ . '/fulfill.php';
require_once __DIR__ . '/merchant.php';
require_once __DIR__ . '/announce.php';
require_once __DIR__ . '/loginlog.php';
require_once __DIR__ . '/lib/music.php';
require_once __DIR__ . '/extend.php';
require_once FK_APP . '/app/views/_upload.php';
require_once __DIR__ . '/withdraw.php';
require_once __DIR__ . '/pay.php';

function http_post_raw(string $url, string $body, array $headers = []): string {
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_POST=>1, CURLOPT_POSTFIELDS=>$body,
    CURLOPT_HTTPHEADER=>$headers, CURLOPT_TIMEOUT=>15, CURLOPT_CONNECTTIMEOUT=>8,
    CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2]);
  $r = curl_exec($ch); curl_close($ch);
  return (string)$r;
}
function http_get(string $url, int $timeout = 15, bool $followRedirects = true): string {
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>$timeout,
    CURLOPT_CONNECTTIMEOUT=>$timeout, CURLOPT_FOLLOWLOCATION=>$followRedirects ? 1 : 0,
    CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2]);
  $r = curl_exec($ch); curl_close($ch);
  return (string)$r;
}

function base_url(): string {
  /* 生产环境请在 config.local.php 配置 app_url；否则回退到请求 Host。
     显式配置可避免 Host 头被伪造后影响回调地址、邮件链接。 */
  if (defined('APP_URL') && APP_URL !== '') return APP_URL;
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
  return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function rand_pw(int $n = 6): string {
  $c = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $s = '';
  for ($i=0;$i<$n;$i++) $s .= $c[random_int(0, strlen($c)-1)];
  return $s;
}

function view(string $file, array $vars = []) {
  extract($vars);
  require FK_APP . '/app/views/' . $file . '.php';
}

/* 后台登录态：统一指向 merchants 表（不再兼容旧 admin 会话，
   避免仅凭遗留 session 字段被提升为管理员）。 */
function admin(): ?array {
  return merchant();
}
function require_admin() { if (!admin()) { header('Location: /admin/login'); exit; } }

/* 双模响应：JS 环境走 JSON；无 JS/表单提交走 302 重定向 + flash 提示 */
function admin_msg(array $r) {
  if (($_POST['_form'] ?? '') === '1') {
    fk_session();
    $_SESSION['flash'] = $r;
    $back = (string)($_POST['_back'] ?? '');
    if (!str_starts_with($back, '/admin')) $back = $_SERVER['HTTP_REFERER'] ?? '';
    $path = $back ? (parse_url($back, PHP_URL_PATH) ?: '/admin/') : '/admin/';
    if (!str_starts_with($path, '/admin')) $path = '/admin/';
    header('Location: ' . $path); exit;
  }
  j($r);
}
function admin_flash(): ?array {
  fk_session();
  if (empty($_SESSION['flash'])) return null;
  $f = $_SESSION['flash']; unset($_SESSION['flash']);
  return $f;
}

/* 解析粘贴的卡密文本：
   默认「一个换行 = 一张卡密」（textarea 的软换行不会产生 \n，不会被多算）；
   $mergeWrapped=true 时，把被硬换行截断的碎片行合并回上一行。 */
function cards_parse(string $raw, bool $mergeWrapped = false): array {
  $raw = str_replace(["\xEF\xBB\xBF", "\r\n", "\r"], ["", "\n", "\n"], $raw);
  $lines = [];
  foreach (explode("\n", $raw) as $l) { $l = trim($l); if ($l !== '') $lines[] = $l; }
  if (!$lines) return ['cards'=>[], 'dup_in_paste'=>0, 'too_long'=>0];

  if ($mergeWrapped && count($lines) > 1) {
    $lens = array_map(fn($x) => mb_strlen($x), $lines);
    $freq = array_count_values($lens);
    // 频次优先；频次相同时取较长者（硬换行的折行宽度一定是较长的那一档）
    $mode = 0; $bestN = -1;
    foreach ($freq as $len => $cnt) {
      $len = (int)$len;
      if ($cnt > $bestN || ($cnt === $bestN && $len > $mode)) { $bestN = $cnt; $mode = $len; }
    }
    if ($mode >= 8) {
      $merged = [];
      foreach ($lines as $l) {
        if ($merged && mb_strlen($l) < $mode * 0.6) $merged[count($merged)-1] .= $l;
        else $merged[] = $l;
      }
      $lines = $merged;
    }
  }

  $seen = []; $cards = []; $dup = 0; $long = 0;
  foreach ($lines as $l) {
    if (mb_strlen($l) > 1000) { $long++; continue; }
    if (isset($seen[$l])) { $dup++; continue; }
    $seen[$l] = 1; $cards[] = $l;
  }
  return ['cards'=>$cards, 'dup_in_paste'=>$dup, 'too_long'=>$long];
}

/* 删除前留档：把整行（商品则连卡密）写进 deleted_log，误删可恢复 */
function trash_put(string $kind, int $refId, $data): void {
  try {
    db()->prepare('INSERT INTO deleted_log(kind,ref_id,data,by_admin) VALUES(?,?,?,?)')
      ->execute([$kind, $refId, json_encode($data, JSON_UNESCAPED_UNICODE), (string)(admin()['username'] ?? '')]);
  } catch (Throwable $e) { error_log('[trash] ' . $e->getMessage()); }
}

/* 后台行内按钮：原生表单（不依赖 JS）+ JS 增强。
   返回 HTML；即使浏览器完全禁用 JS，点击也能真实提交并生效。 */
function adm_btn(string $url, array $data, string $label, string $cls = 'btn sm err', string $confirm = ''): string {
  $back = $_SERVER['REQUEST_URI'] ?? '/admin/';
  $h = '<form method="post" action="' . e($url) . '" class="ifm"'
     . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
     . '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'
     . '<input type="hidden" name="_form" value="1">'
     . '<input type="hidden" name="_back" value="' . e($back) . '">';
  foreach ($data as $k => $v) $h .= '<input type="hidden" name="' . e((string)$k) . '" value="' . e((string)$v) . '">';
  return $h . '<button type="submit" class="' . e($cls) . '">' . e($label) . '</button></form>';
}
