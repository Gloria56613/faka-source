<?php
/* 支付：下单跳转 / 回调 / 主动查单补单 */
function pay_route(array $seg) {
  $a = $seg[1] ?? '';
  if ($a === 'create') return pay_create();
  if ($a === 'notify') return pay_notify();     // 异步回调统一入口
  if ($a === 'return') return pay_return();     // 同步跳转
  if ($a === 'check')  return pay_check();      // 前端轮询/补单
  if ($a === 'qrcode') { // 生成二维码（本地 js 库不行时兜底）
    $t = get('t'); header('Content-Type: application/json'); echo json_encode(['ok'=>1,'data'=>'qr:'.$t]); exit;
  }
  http_response_code(404);
}

/* ===== 订单结果访问授权（会话内，7 天有效） ===== */
function fk_order_access_ttl(): int { return 7 * 86400; }
function fk_order_access_grant(string $no): void {
  if ($no === '') return;
  fk_session();
  if (!isset($_SESSION['order_access']) || !is_array($_SESSION['order_access'])) $_SESSION['order_access'] = [];
  $now = time();
  foreach ($_SESSION['order_access'] as $k => $exp) {
    if (!is_int($exp) || $exp < $now) unset($_SESSION['order_access'][$k]);
  }
  $_SESSION['order_access'][$no] = $now + fk_order_access_ttl();
}
function fk_order_access_has(string $no): bool {
  if ($no === '') return false;
  fk_session();
  $a = $_SESSION['order_access'] ?? null;
  if (!is_array($a) || !isset($a[$no])) return false;
  if (!is_int($a[$no]) || $a[$no] < time()) { unset($_SESSION['order_access'][$no]); return false; }
  return true;
}
/* 已登录且拥有该订单所属店铺的商户（用于后台补单轮询） */
function pay_is_merchant_owner(array $o): bool {
  if (!function_exists('merchant') || !function_exists('effective_mid')) return false;
  if (!merchant()) return false;
  return (int)($o['merchant_id'] ?? 0) === (int)effective_mid();
}
function pay_order_shop_slug(array $o): string {
  $mid = (int)($o['merchant_id'] ?? 0);
  if ($mid <= 0) return '';
  $st = db()->prepare('SELECT slug FROM merchants WHERE id=? LIMIT 1'); $st->execute([$mid]);
  $row = $st->fetch();
  return ($row && (string)$row['slug'] !== '') ? (string)$row['slug'] : '';
}
/* 订单所属店铺的结果页地址（同步回调跳转 / 切店铺时使用） */
function pay_order_done_url(array $o): string {
  $slug = pay_order_shop_slug($o);
  $no = rawurlencode((string)($o['no'] ?? ''));
  return $slug !== '' ? ('/s/' . rawurlencode($slug) . '/done?no=' . $no) : ('/query?no=' . $no);
}

/* ===== 金额比较 ===== */
function pay_amount_cents($v): ?int {
  if ($v === null || $v === '' || !is_numeric($v)) return null;
  return (int)round(((float)$v) * 100);
}
function pay_amount_matches($reported, float $orderAmount): bool {
  $r = pay_amount_cents($reported);
  return $r !== null && $r === (int)round($orderAmount * 100);
}
/* 订单号：14 位时间 + 12 位随机数字（CSPRNG）；唯一键冲突时由 pay_create 重试 */
function pay_gen_order_no(): string {
  $prefix = date('YmdHis');
  for ($i = 0; $i < 6; $i++) {
    // 两段 6 位随机数拼成 12 位，兼容 32 位 PHP 的 random_int 范围
    $rand = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT)
          . str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $no = $prefix . $rand;
    $st = db()->prepare('SELECT 1 FROM orders WHERE no=?'); $st->execute([$no]);
    if (!$st->fetch()) return $no;
  }
  return $prefix . bin2hex(random_bytes(8)); // 极端兜底：仍 <=32 字符
}

/* 创建订单 + 发起支付 */
function pay_create() {
  csrf_check();
  // 下单请求来自 /pay/create（无 /s/{slug} 前缀），必须显式带上店铺标识
  $shopSlug = post('shop');
  if ($shopSlug !== '') { $_GET['s'] = $shopSlug; shop_ctx(true); }
  $pid = (int)post('product_id'); $qty = max(1, min(999, (int)post('qty', 1)));
  $reuse = post('reuse') === '1';
  $method = post('pay_method'); $contact = post('contact'); $qpw = post('query_pw');
  $couponCode = post('coupon');
  $st = db()->prepare("SELECT p.*, (SELECT COUNT(*) FROM cards c WHERE c.product_id=p.id AND c.status=0) stock FROM products p WHERE p.id=? AND p.status=1 AND p.merchant_id=?");
  $mid = shop_mid();
  if ($mid <= 0) j(['ok'=>0,'msg'=>'店铺不存在或已停用']);
  // 商户必须是启用状态
  $mc = db()->prepare('SELECT status FROM merchants WHERE id=?'); $mc->execute([$mid]);
  $mrow = $mc->fetch();
  if (!$mrow || (int)$mrow['status'] !== 1) j(['ok'=>0,'msg'=>'该店铺已暂停营业']);
  $st->execute([$pid, $mid]); $p = $st->fetch();
  if (!$p) j(['ok'=>0,'msg'=>'商品不存在或已下架']);
  if ($p['delivery_type'] === 'card' && $p['stock'] === 0) j(['ok'=>0,'msg'=>'商品已售罄']);
  if ($qty > $p['stock'] && $p['delivery_type']==='card') j(['ok'=>0,'msg'=>'库存不足，当前仅剩 '.$p['stock'].' 件']);
  if ($p['limit_total'] && $p['sales'] + $qty > $p['limit_total']) j(['ok'=>0,'msg'=>'已达总量限购 '.$p['limit_total'].' 件']);
  if ($p['limit_daily']) {
    $today = (int)db()->query("SELECT IFNULL(SUM(oi.qty),0) t FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE oi.product_id={$p['id']} AND o.status>0 AND DATE(o.created_at)=CURDATE()")->fetch()['t'];
    if ($today + $qty > $p['limit_daily']) j(['ok'=>0,'msg'=>'已达每日限购 '.$p['limit_daily'].' 件，今日已购 '.$today.' 件']);
  }
  // 所有订单都必须留邮箱（用于发送交付凭证），手机号不再收集
  if ($contact === '') j(['ok'=>0,'msg'=>'请填写接收卡密的邮箱']);
  if (!filter_var($contact, FILTER_VALIDATE_EMAIL)) j(['ok'=>0,'msg'=>'邮箱格式不正确，请检查后重试']);
  if ($p['need_query_pw'] && strlen($qpw) < 4) j(['ok'=>0,'msg'=>'查单密码至少 4 位']);

  $sub = round((float)$p['price'] * $qty, 2);
  // 优惠券
  $discount = 0; $coupon = null;
  if ($couponCode !== '') {
    $__cpMid = (int)($p['merchant_id'] ?? 0) ?: shop_mid();
    $cst = db()->prepare('SELECT * FROM coupons WHERE code=? AND enabled=1 AND merchant_id=?'); $cst->execute([$couponCode, $__cpMid]); $coupon = $cst->fetch();
    if (!$coupon) j(['ok'=>0,'msg'=>'优惠券无效']);
    if ($coupon['stock'] > 0 && $coupon['used'] >= $coupon['stock']) j(['ok'=>0,'msg'=>'优惠券已领完']);
    if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) j(['ok'=>0,'msg'=>'优惠券已过期']);
    if ($sub < (float)$coupon['min_amount']) j(['ok'=>0,'msg'=>'需满 '.money($coupon['min_amount']).' 元可用']);
    $discount = $coupon['type']==='discount' ? round($sub*(1-(float)$coupon['value']/10),2) : min($sub,(float)$coupon['value']);
  }
  $payable = max(0, round($sub - $discount, 2));

  /* 订单归属商户：商品所属商户，不依赖上下文。
     平台统一收款（merchant.pay_mode=platform）时，收款通道归属平台管理员，
     下单时把收款归属与手续费快照写入订单，后续切换收款方式不影响历史订单。 */
  $__orderMid = (int)($p['merchant_id'] ?? 0) ?: shop_mid();
  $__collectMode = function_exists('merchant_uses_platform_collect') && merchant_uses_platform_collect($__orderMid);
  $__payOwner = function_exists('payment_owner_for_merchant') ? payment_owner_for_merchant($__orderMid) : $__orderMid;
  if ($__payOwner <= 0) $__payOwner = $__orderMid;

  $pays = available_pay_methods($p);

  /* ===== 资金安全双重校验 =====
     即使前面的逻辑有漏，这里也绝不放行未配置商户/平台；
     按订单实际收款归属（商户自己或平台管理员）读取配置。 */
  if (!$pays) {
    j(['ok'=>0, 'msg'=>'该商户未配置收款信息，请联系商家配置后重试', 'no_channels'=>1]);
  }
  $__hasCh = false;
  if (preg_match('/^ch(\d+)_(alipay|wxpay)$/', $method, $__mch)) {
    $__ch = channel_get((int)$__mch[1], $__payOwner);
    $__hasCh = $__ch && !empty($__ch['enabled']) && !empty($__ch[$__mch[2] === 'wxpay' ? 'use_wxpay' : 'use_alipay']);
  } elseif ($method === 'epay_alipay' || $method === 'epay_wxpay') {
    $__ep = mpay_config('epay', $__payOwner);
    $__hasCh = !empty($__ep['enabled']) && !empty($__ep['api']) && !empty($__ep['pid']) && !empty($__ep['key'])
      && !empty($__ep[$method === 'epay_wxpay' ? 'use_wxpay' : 'use_alipay']);
  } elseif ($method === 'alipay') {
    $__al = mpay_config('alipay', $__payOwner);
    $__hasCh = !empty($__al['enabled']) && !empty($__al['app_id']) && !empty($__al['private_key']);
  } elseif ($method === 'wechat') {
    $__wx = mpay_config('wechat', $__payOwner);
    $__hasCh = !empty($__wx['enabled']) && !empty($__wx['mch_id']) && !empty($__wx['api_key']);
  } elseif ($method === 'offline') {
    $__of = mpay_config('offline', $__payOwner);
    $__hasCh = !empty($__of['enabled']);
  }
  if (!$__hasCh) {
    error_log('[pay] BLOCK order-create: mid=' . $__orderMid . ' owner=' . $__payOwner . ' method=' . $method . ' has no config');
    j(['ok'=>0, 'msg'=>'该商户未配置收款信息，请联系商家配置后重试', 'no_channels'=>1]);
  }

  if (!isset($pays[$method])) j(['ok'=>0,'msg'=>'请选择支付方式']);
  $feePct = (float)$pays[$method]['fee'];
  $pricing = payment_pricing((float)$payable, (string)$p['fee_mode'], $feePct, $__collectMode);
  $fee = $pricing['gateway_fee'];
  $platformFee = $pricing['platform_fee'];
  $settleAmount = $pricing['settle_amount'];
  $amount = $pricing['amount'];

  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  // 复用未支付旧单：防止反复点「确认支付」重复拉起网关（平台会回 [ORDERPAID]）
  if ($reuse) {
    // 仅复用同一买家（同 IP + 同联系邮箱 + 同商户）的未支付旧单，避免把他人订单、交付邮箱或查单密码复用给当前买家
    $rq = db()->prepare("SELECT o.* FROM orders o JOIN order_items oi ON oi.order_id=o.id
      WHERE o.status=0 AND o.created_at > NOW() - INTERVAL 30 MINUTE
        AND oi.product_id=? AND oi.qty=? AND o.created_ip=? AND o.pay_method=? AND o.amount=?
        AND o.contact=? AND o.merchant_id=?
        AND o.collect_mode=? AND o.pay_owner_id=? AND o.platform_fee=? AND o.settle_amount=?
      ORDER BY o.id DESC LIMIT 1");
    $rq->execute([$p['id'], $qty, $ip, $method, $amount, $contact, $__orderMid,
      $__collectMode ? 1 : 0, $__payOwner, $platformFee, $settleAmount]);
    if ($old = $rq->fetch()) {
      fk_order_access_grant((string)$old['no']);
      $url = pay_launch($old['no'], (float)$old['amount'], $method, $p['title'], order_pay_owner_id($old));
      j(['ok'=>1,'no'=>$old['no'],'amount'=>money((float)$old['amount']),'redirect'=>$url,'reused'=>1]);
    }
  }
  $hashPw = $qpw !== '' ? password_hash($qpw, PASSWORD_DEFAULT) : '';
  $no = '';
  $oid = 0;
  $tries = 0;
  while (true) {
    $tries++;
    $no = pay_gen_order_no();
    try {
      db()->beginTransaction();
      db()->prepare('INSERT INTO orders(merchant_id,collect_mode,pay_owner_id,no,query_pw,amount,discount,fee,platform_fee,settle_amount,pay_method,status,contact,coupon_code,created_ip) VALUES(?,?,?,?,?,?,?,?,?,?,?,0,?,?,?)')
        ->execute([$__orderMid, $__collectMode ? 1 : 0, $__payOwner, $no, $hashPw, $amount, $discount, $fee, $platformFee, $settleAmount, $method, $contact, $couponCode, $ip]);
      $oid = (int)db()->lastInsertId();
      db()->prepare('INSERT INTO order_items(order_id,product_id,title,qty,price) VALUES(?,?,?,?,?)')->execute([$oid,$p['id'],$p['title'],$qty,$p['price']]);
      // 优惠券与订单创建同一事务原子扣减；库存不足则整单回滚，避免超发或失败单占用券
      if ($couponCode !== '' && $coupon) {
        $cu = db()->prepare('UPDATE coupons SET used=used+1 WHERE id=? AND enabled=1 AND (stock<=0 OR used<stock)');
        $cu->execute([(int)$coupon['id']]);
        if ($cu->rowCount() < 1) {
          db()->rollBack();
          j(['ok'=>0,'msg'=>'优惠券已领完，请重新选择']);
        }
      }
      db()->commit();
      break;
    } catch (Throwable $e) {
      if (db()->inTransaction()) db()->rollBack();
      // 订单号唯一键极小概率碰撞：换号重试（券已随事务回滚）
      if ($e instanceof PDOException && (string)$e->getCode() === '23000' && $tries < 5) {
        error_log('[pay] order no collision retry: ' . $no);
        continue;
      }
      throw $e;
    }
  }
  fk_order_access_grant($no);

  // 分发到具体通道（使用订单的收款归属）
  $url = pay_launch($no, $amount, $method, $p['title'], $__payOwner);
  j(['ok'=>1,'no'=>$no,'amount'=>money($amount),'redirect'=>$url]);
}

/* 返回跳转 URL / 二维码内容 */
function pay_launch(string $no, float $amount, string $method, string $title, ?int $mid = null): string {
  /* 按订单的收款归属取通道（平台代收时是平台管理员），避免用错别人家的密钥 */
  if ($mid === null) {
    $q = db()->prepare('SELECT * FROM orders WHERE no=? LIMIT 1');
    $q->execute([$no]); $row = $q->fetch();
    $mid = $row ? order_pay_owner_id($row) : 0;
  }
  // 多通道路由：ch{序号}_{alipay|wxpay}
  if (preg_match('/^ch(\d+)_(alipay|wxpay)$/', $method, $mch)) {
    $c = channel_get((int)$mch[1], $mid);
    $type = $mch[2];
    if (!$c) {
      error_log('[pay] channel not found: ' . $method . ' mid=' . $mid);
      return sp('/done?no=' . $no . '&err=channel');
    }
    if ($c['kind'] === 'xunhupay') {
      $r = ch_xunhupay_build($c, $no, $amount, $type, $title, true);
      if (!empty($r['ok'])) {
        $u = $r['url'] ?: $r['qrcode'];
        // 二维码内容存到 trade_no，结果页可自行渲染
        db()->prepare('UPDATE orders SET trade_no=? WHERE no=?')->execute(['QR|' . $u, $no]);
        return $u;
      }
      error_log('[pay] xunhupay: ' . ($r['msg'] ?? ''));
      return sp('/done?no=' . $no);
    }
    // 易支付 V1 / V2 都是同一套下单协议
    return ch_epay_build($c, $no, $amount, $type, $title);
  }
  switch ($method) {
    case 'epay_alipay': case 'epay_wxpay': return epay_build_url($no, $amount, $method, $title, $mid);
    case 'alipay':  return alipay_build($no, $amount, $title, $mid);
    case 'wechat':  return wechat_build($no, $amount, $title, $mid);
    case 'offline':
      $of = function_exists('mpay_config') ? mpay_config('offline', $mid) : [];
      $info = offline_pay_info($of, $no, $amount);
      // 直接标为待人工审核，返回确认页
      db()->prepare("UPDATE orders SET trade_no=CONCAT('OFF-',?) WHERE no=?")->execute([$no, $no]);
      return sp('/done?no=' . $no . '&offline=' . rawurlencode($info));
  }
  return sp('/');
}

function offline_pay_info(array $of, string $no, float $amount): string {
  $s = '收款账户：' . ($of['account_name'] ?? '') . "\n"
     . '账号：' . ($of['account_no'] ?? '') . '（' . ($of['bank'] ?? '') . "）\n"
     . '转账金额：￥' . money($amount) . "\n"
     . '备注务必填写订单号：' . $no . "\n"
     . ($of['tip'] ?? '转账后等待店主人工确认，可在「订单查询」用查单密码查询发货结果。');
  return $s;
}

function pay_notify() {
  $method = get('method', post('method'));
  $raw = file_get_contents('php://input');
  $p = array_merge($_GET, $_POST);
  // 路由参数 method 不属于各支付网关的签名字段，必须剔除，否则会破坏验签
  unset($p['method']);

  // ---- 虎皮椒回调 ----
  if ($method === 'xunhupay' || isset($_POST['trade_order_id'])) {
    $no = (string)($p['trade_order_id'] ?? '');
    if ($no === '' || empty($p['hash'])) { error_log('[pay] xunhupay notify missing fields'); exit('fail'); }
    $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
    if (!$o) { error_log('[pay] xunhupay notify order not found ' . $no); exit('fail'); }
    $matched = null;
    $__xhOwner = order_pay_owner_id($o);
    foreach (channels_all($__xhOwner) as $c) {
      if ($c['kind'] === 'xunhupay' && xunhupay_verify($p, $c)) { $matched = $c; break; }
    }
    if (!$matched) { error_log('[pay] xunhupay sign fail: ' . $no); exit('fail'); }
    if (empty($p['appid']) || (string)$p['appid'] !== (string)$matched['pid']) {
      error_log('[pay] xunhupay appid mismatch order=' . $no); exit('fail');
    }
    if ((string)($p['status'] ?? '') !== 'OD') exit('success');
    if (!pay_amount_matches($p['total_fee'] ?? null, (float)$o['amount'])) {
      error_log('[pay] xunhupay amount mismatch order=' . $no . ' got=' . (string)($p['total_fee'] ?? '')); exit('fail');
    }
    if (!pay_settle_verified($no, (string)($p['transaction_id'] ?? ''))) {
      error_log('[pay] xunhupay settle failed order=' . $no); exit('fail');
    }
    exit('success');
  }

  // ---- 支付宝异步通知（RSA2）----
  if ($method === 'alipay' || ($method === '' && !empty($p['app_id']) && isset($p['sign']) && empty($p['pid']))) {
    require_once FK_APP . '/app/lib/alipay.sign.php';
    $no = (string)($p['out_trade_no'] ?? '');
    if ($no === '') { error_log('[pay] alipay notify missing out_trade_no'); exit('fail'); }
    $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
    if (!$o) { error_log('[pay] alipay notify order not found ' . $no); exit('fail'); }
    $__acfg = mpay_config('alipay', order_pay_owner_id($o));
    if (empty($__acfg['app_id']) || empty($__acfg['public_key'])) {
      error_log('[pay] alipay notify: pay owner ' . order_pay_owner_id($o) . ' has no config'); exit('fail');
    }
    if (!alipay_verify_notify($p, $__acfg)) { error_log('[pay] alipay sign fail ' . $no); exit('fail'); }
    if (empty($p['app_id']) || (string)$p['app_id'] !== (string)$__acfg['app_id']) {
      error_log('[pay] alipay app_id mismatch order=' . $no); exit('fail');
    }
    if (!in_array($p['trade_status'] ?? '', ['TRADE_SUCCESS','TRADE_FINISHED'])) exit('success');
    if (!pay_amount_matches($p['total_amount'] ?? null, (float)$o['amount'])) {
      error_log('[pay] alipay amount mismatch order=' . $no . ' got=' . (string)($p['total_amount'] ?? '')); exit('fail');
    }
    if (!pay_settle_verified($no, (string)($p['trade_no'] ?? ''))) {
      error_log('[pay] alipay settle failed order=' . $no); exit('fail');
    }
    exit('success');
  }

  // ---- 微信 V2 回调 XML ----
  if ($method === 'wechat' || ($method === '' && $raw !== '' && str_contains($raw, '<xml'))) {
    $d = xml2arr($raw);
    $no = (string)($d['out_trade_no'] ?? '');
    $failXml = '<xml><return_code><![CDATA[FAIL]]></return_code><return_msg><![CDATA[FAIL]]></return_msg></xml>';
    if ($no === '') { error_log('[pay] wx notify missing out_trade_no'); exit($failXml); }
    $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
    if (!$o) { error_log('[pay] wx notify order not found ' . $no); exit($failXml); }
    $__wcfg2 = mpay_config('wechat', order_pay_owner_id($o));
    if (empty($__wcfg2['mch_id']) || empty($__wcfg2['api_key'])) {
      error_log('[pay] wx notify: pay owner ' . order_pay_owner_id($o) . ' no config'); exit($failXml);
    }
    if (!wechat_verify($d, $__wcfg2)) { error_log('[pay] wx sign fail: ' . $no); exit($failXml); }
    if (($d['return_code'] ?? '') !== 'SUCCESS') { error_log('[pay] wx return_code not SUCCESS: ' . $no); exit($failXml); }
    if (($d['result_code'] ?? '') !== 'SUCCESS') {
      header('Content-Type: text/xml');
      exit('<xml><return_code><![CDATA[SUCCESS]]></return_code><result_code><![CDATA[SUCCESS]]></result_code></xml>');
    }
    if ((string)($d['appid'] ?? '') !== (string)($__wcfg2['appid'] ?? '') || (string)($d['mch_id'] ?? '') !== (string)$__wcfg2['mch_id']) {
      error_log('[pay] wx appid/mch_id mismatch order=' . $no); exit($failXml);
    }
    if (!isset($d['total_fee']) || !is_numeric($d['total_fee']) || (int)$d['total_fee'] !== (int)round(((float)$o['amount']) * 100)) {
      error_log('[pay] wx amount mismatch order=' . $no . ' got=' . (string)($d['total_fee'] ?? '')); exit($failXml);
    }
    if (!pay_settle_verified($no, (string)($d['transaction_id'] ?? ''))) {
      error_log('[pay] wx settle failed order=' . $no); exit($failXml);
    }
    header('Content-Type: text/xml');
    exit('<xml><return_code><![CDATA[SUCCESS]]></return_code><result_code><![CDATA[SUCCESS]]></result_code></xml>');
  }

  // ---- 易支付（MD5 / RSA）----
  if (!empty($p['pid']) || isset($p['sign'])) {
    /* ⚠️ 资金安全：验签必须用「订单所属商户自己的」密钥，
       绝不允许回退平台全局配置，否则未配置的商户也能被回调发货 */
    $verified = false;
    $noGuess = (string)($p['out_trade_no'] ?? '');
    $orderOwner = -1;
    $guessRow = null;
    if ($noGuess !== '') {
      $q = db()->prepare('SELECT * FROM orders WHERE no=? LIMIT 1'); $q->execute([$noGuess]);
      $guessRow = $q->fetch();
    } elseif (!empty($p['trade_no'])) { // 个别版本只回 trade_no，先反查订单再按该订单收款归属验签
      $q = db()->prepare('SELECT * FROM orders WHERE trade_no=? LIMIT 1'); $q->execute([(string)$p['trade_no']]);
      $guessRow = $q->fetch();
      if ($guessRow) $noGuess = (string)$guessRow['no'];
    }
    if ($guessRow) {
      /* 平台代收订单的收款配置属于平台管理员，而不是订单所属商户；按快照的 pay_owner_id 验签。 */
      $orderOwner = order_pay_owner_id($guessRow);
      // ① 收款归属方的多通道配置
      foreach (channels_all($orderOwner) as $c) {
        if (!in_array($c['kind'], ['epay','epayv2'], true)) continue;
        if ((string)$c['pid'] !== (string)($p['pid'] ?? '')) continue;
        if (epay_verify($p, ['key'=>$c['key'], 'pubkey'=>$c['pubkey']])) { $verified = true; break; }
      }
      // ② 收款归属方的老版单通道配置（同样禁止全局回退）
      if (!$verified) {
        $legacy = function_exists('mpay_config') ? mpay_config('epay', $orderOwner) : [];
        if (!empty($legacy['enabled']) && !empty($legacy['key'])
            && (string)$legacy['pid'] === (string)($p['pid'] ?? '')
            && epay_verify($p, $legacy)) {
          $verified = true;
          error_log('[pay] legacy epay verify ok order=' . $noGuess . ' owner=' . $orderOwner);
        }
      }
      // ③ 该收款归属方没有任何收款配置 → 直接拒绝
      if (!$verified) {
        $hasAny = channels_all($orderOwner) || (function_exists('mpay_config') && mpay_config('epay', $orderOwner));
        if (!$hasAny) {
          error_log('[pay] REJECT: pay owner ' . $orderOwner . ' has NO payment config, order=' . $noGuess);
          exit('fail');
        }
      }
    }
    if (!$verified) {
      error_log('[pay] epay notify sign fail: ' . substr(json_encode($p, JSON_UNESCAPED_UNICODE), 0, 500));
      exit('fail');
    }
    $tradeStatus = (string)($p['trade_status'] ?? '');
    // trade_status 与 status 同时出现时以 trade_status 为准，避免篡改未参与签名的 status=1
    $paid = $tradeStatus !== ''
      ? in_array($tradeStatus, ['TRADE_SUCCESS', 'TRADE_FINISHED'], true)
      : ((string)($p['status'] ?? '') === '1');
    if (!$paid) exit('success');
    $no = $noGuess !== '' ? $noGuess : (string)($p['out_trade_no'] ?? '');
    if ($no === '' && !empty($p['trade_no'])) {
      $q = db()->prepare('SELECT no FROM orders WHERE trade_no=? LIMIT 1'); $q->execute([(string)$p['trade_no']]);
      $no = (string)($q->fetch()['no'] ?? '');
    }
    if ($no === '') { error_log('[pay] epay notify missing out_trade_no'); exit('fail'); }
    $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
    if (!$o) { error_log('[pay] epay notify order not found ' . $no); exit('fail'); }
    if ($orderOwner > 0 && order_pay_owner_id($o) !== $orderOwner) {
      error_log('[pay] epay pay-owner mismatch order=' . $no); exit('fail');
    }
    if (!pay_amount_matches($p['money'] ?? null, (float)$o['amount'])) {
      error_log('[pay] epay amount mismatch order=' . $no . ' got=' . (string)($p['money'] ?? '')); exit('fail');
    }
    if (!pay_settle_verified($no, (string)($p['trade_no'] ?? ''))) {
      error_log('[pay] epay settle failed order=' . $no); exit('fail');
    }
    exit('success');
  }
  exit('unknown method');
}

function pay_return() {
  $no = get('out_trade_no');
  if ($no === '') { // 新版回跳可能只带 trade_no
    $tn = get('trade_no') ?: get('transaction_id');
    if ($tn !== '') { $st = db()->prepare('SELECT no FROM orders WHERE trade_no=? LIMIT 1'); $st->execute([$tn]); $no = (string)($st->fetch()['no'] ?? ''); }
  }
  if ($no !== '') { // 同步回来主动查一次单，保证到账即发货
    $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
    if ($o) {
      if ($o['status'] == 0) pay_poll($o);
      // 跳到订单所属店铺的结果页（不再依赖当前店铺上下文）
      header('Location: ' . pay_order_done_url($o)); exit;
    }
  }
  header('Location: /query'); exit;
}

function pay_check() { // 前端轮询 + 兜底查单
  $shopSlug = get('shop');
  if ($shopSlug !== '') { $_GET['s'] = $shopSlug; shop_ctx(true); }
  $no = get('no'); if ($no === '') j(['ok'=>0,'msg'=>'missing']);
  $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
  // 仅订单会话授权者、或拥有该订单的已登录商户可查（后台补单轮询）。
  // 未授权 / 订单不存在统一返回同一响应，避免通过 pay/check 探测订单号是否存在。
  $allowed = false;
  if ($o) {
    if (fk_order_access_has($no)) $allowed = true;
    elseif (pay_is_merchant_owner($o)) $allowed = true;
  }
  if (!$allowed) j(['ok'=>0,'msg'=>'请先通过订单查询验证身份','need_query'=>1]);
  if ($o['status'] == 0) pay_poll($o);
  $st->execute([$no]); $o = $st->fetch();
  j(['ok'=>1,'status'=>(int)$o['status'],'has_result'=>$o['result_html'] ? 1 : 0]);
}

/* 已验签支付入账/发货。
   返回 true 表示订单已找到且支付已入账（status>=1：已发货或已付款待补发）。
   若订单此前被关闭（status=3），先记录 trade_no/paid_at 并将状态改为 1（带备注）再尝试补发。 */
function pay_settle_verified(string $no, string $trade_no = ''): bool {
  if ($no === '') return false;
  for ($attempt = 0; $attempt < 2; $attempt++) {
    $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
    if (!$o) return false;
    if ((int)$o['status'] === 3) {
      error_log('[pay] late verified payment for closed order ' . $no);
      try {
        db()->beginTransaction();
        $ls = db()->prepare('SELECT * FROM orders WHERE no=? FOR UPDATE'); $ls->execute([$no]); $lo = $ls->fetch();
        if ($lo && (int)$lo['status'] === 3) {
          $tn = $trade_no !== '' ? $trade_no : (string)($lo['trade_no'] ?? '');
          $note = '【支付晚到】订单关闭后收到已验签的支付通知，已重新入账，正在补发/发货，请店主核对处理。';
          db()->prepare("UPDATE orders SET status=1, paid_verified=1, trade_no=?, paid_at=IFNULL(paid_at,NOW()), result_html=?, closed_reason=CONCAT(IFNULL(closed_reason,''),'；支付晚到已入账') WHERE id=?")
            ->execute([$tn, $note, $lo['id']]);
        }
        db()->commit();
      } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('[pay] reopen closed order failed ' . $no . ': ' . $e->getMessage());
        return false;
      }
    }
    faka_fulfill($no, $trade_no);
    $st = db()->prepare('SELECT status FROM orders WHERE no=?'); $st->execute([$no]);
    $row = $st->fetch();
    $status = $row ? (int)$row['status'] : 0;
    if ($status >= 1) return true;
    if ($status === 3) continue; // 与超时关单并发：重试一次
    return false;
  }
  return false;
}

/* 易支付查询响应验签。$requireSign=true 时未签名响应一律拒绝（用于旧回退接口）。 */
function pay_epay_md5_full(array $r, string $key): bool {
  $sign = (string)($r['sign'] ?? '');
  if ($sign === '') return false;
  $params = $r;
  unset($params['sign'], $params['sign_type']);
  ksort($params);
  $qs = '';
  foreach ($params as $k => $v) {
    if ($v === '' || $v === null || is_array($v)) continue;
    $qs .= ($qs ? '&' : '') . $k . '=' . $v;
  }
  return hash_equals(md5($qs . $key), $sign);
}
function pay_epay_query_signed(array $r, array $c, bool $requireSign): bool {
  $key = (string)($c['key'] ?? '');
  $pub = (string)($c['pubkey'] ?? '');
  $hasSign = !empty($r['sign']);
  if ($pub !== '') {
    if (!$hasSign) return false;
    if (epay_verify($r, ['key' => $key, 'pubkey' => $pub])) return true;
    // 兼容标准全字段 MD5 回包（仅非 RSA 时）
    if (strtoupper((string)($r['sign_type'] ?? 'MD5')) === 'MD5') return pay_epay_md5_full($r, $key);
    return false;
  }
  if ($hasSign) {
    if (epay_verify($r, ['key' => $key, 'pubkey' => ''])) return true;
    if (strtoupper((string)($r['sign_type'] ?? 'MD5')) === 'MD5') return pay_epay_md5_full($r, $key);
    return false;
  }
  // 新版查单接口在未配置公钥的 V1 网关上可能不签名；旧接口回退绝不接受未签名响应
  return !$requireSign;
}
function pay_epay_query_result(array $r, array $o): bool {
  if (!empty($r['out_trade_no']) && (string)$r['out_trade_no'] !== (string)$o['no']) {
    error_log('[pay] epay query out_trade_no mismatch order=' . $o['no']);
    return false;
  }
  foreach (['money','amount','total_amount'] as $k) {
    if (array_key_exists($k, $r) && $r[$k] !== '' && $r[$k] !== null && is_numeric($r[$k])) {
      return pay_amount_matches($r[$k], (float)$o['amount']);
    }
  }
  return false;
}
function pay_wechat_query_ok(array $r, array $cfg, array $o): bool {
  if (($r['return_code'] ?? '') !== 'SUCCESS' || ($r['result_code'] ?? '') !== 'SUCCESS') return false;
  if (($r['trade_state'] ?? '') !== 'SUCCESS') return false;
  if ((string)($r['appid'] ?? '') !== (string)($cfg['appid'] ?? '') || (string)($r['mch_id'] ?? '') !== (string)($cfg['mch_id'] ?? '')) {
    error_log('[pay] wx query identity mismatch order=' . $o['no']); return false;
  }
  if (!isset($r['total_fee']) || !is_numeric($r['total_fee']) || (int)$r['total_fee'] !== (int)round(((float)$o['amount']) * 100)) {
    error_log('[pay] wx query amount mismatch order=' . $o['no']); return false;
  }
  if (!empty($r['out_trade_no']) && (string)$r['out_trade_no'] !== (string)$o['no']) {
    error_log('[pay] wx query out_trade_no mismatch order=' . $o['no']); return false;
  }
  if (!empty($r['sign']) && !wechat_verify($r, $cfg)) {
    error_log('[pay] wx query sign fail order=' . $o['no']); return false;
  }
  return true;
}
function pay_epay_poll(array $c, array $o): bool {
  $base = rtrim((string)($c['api'] ?? ''), '/');
  $pid = (string)($c['pid'] ?? '');
  $key = (string)($c['key'] ?? '');
  if ($base === '' || $pid === '' || $key === '') return false;
  // 运行时再次校验网关地址，避免已保存配置被改成内网地址或 DNS 重绑定后造成 SSRF
  if (function_exists('channel_url_ok') && !channel_url_ok($base)) {
    error_log('[pay] epay query blocked invalid gateway order=' . $o['no']);
    return false;
  }
  // 优先新接口 /api/pay/query
  $p1 = ['pid'=>$pid, 'out_trade_no'=>(string)$o['no'], 'timestamp'=>(string)time()];
  $p1['sign'] = epay_sign($p1, $key); $p1['sign_type'] = 'MD5';
  $resp = json_decode(http_post_raw($base . '/api/pay/query', http_build_query($p1),
    ['Content-Type: application/x-www-form-urlencoded']), true);
  if (is_array($resp) && isset($resp['code'])) {
    if ((string)$resp['code'] === '0' && (string)($resp['status'] ?? '0') === '1') {
      if (!pay_epay_query_signed($resp, $c, false)) {
        error_log('[pay] epay query sign fail order=' . $o['no']); return false;
      }
      if (!empty($resp['pid']) && (string)$resp['pid'] !== $pid) {
        error_log('[pay] epay query pid mismatch order=' . $o['no']); return false;
      }
      if (!pay_epay_query_result($resp, $o)) {
        error_log('[pay] epay query amount/order mismatch order=' . $o['no']); return false;
      }
      return pay_settle_verified((string)$o['no'], (string)($resp['trade_no'] ?? ''));
    }
    return false;
  }
  // 回退老接口 api.php?act=order（XArr/彩虹系）；必须带可验证签名
  $p2 = ['act'=>'order', 'pid'=>$pid, 'key'=>$key, 'out_trade_no'=>(string)$o['no']];
  $q = json_decode(http_post_raw($base . '/api.php', http_build_query($p2),
    ['Content-Type: application/x-www-form-urlencoded']), true);
  if (!is_array($q)) return false;
  if (!pay_epay_query_signed($q, $c, true)) {
    error_log('[pay] epay legacy query unsigned/unverified order=' . $o['no']); return false;
  }
  if (!empty($q['pid']) && (string)$q['pid'] !== $pid) {
    error_log('[pay] epay legacy query pid mismatch order=' . $o['no']); return false;
  }
  $st = (string)($q['status'] ?? '');
  if (!($st === '1' || $st === 'TRADE_SUCCESS' || ((int)($q['code'] ?? 0) === 1 && $st === '1'))) return false;
  if (!pay_epay_query_result($q, $o)) {
    error_log('[pay] epay legacy query amount/order mismatch order=' . $o['no']); return false;
  }
  return pay_settle_verified((string)$o['no'], (string)($q['trade_no'] ?? ''));
}

/* 主动查各通道；返回 true 表示已确认支付并完成入账/发货（或已入账待补发） */
function pay_poll(array $o): bool {
  $m = (string)($o['pay_method'] ?? '');
  // 多通道查单：chN_alipay / chN_wxpay
  if (preg_match('/^ch(\d+)_(alipay|wxpay)$/', $m, $mch)) {
    $c = channel_get((int)$mch[1], order_pay_owner_id($o));
    if (!$c) return false;
    if ($c['kind'] === 'xunhupay') return false; // 虎皮椒无查单接口，依赖回调
    return pay_epay_poll($c, $o);
  }
  // 旧版单通道易支付（epay_alipay / epay_wxpay）
  if (str_starts_with($m, 'epay_')) {
    $cfg = mpay_config('epay', order_pay_owner_id($o));
    if (empty($cfg['enabled']) || empty($cfg['api']) || empty($cfg['pid']) || empty($cfg['key'])) return false;
    return pay_epay_poll($cfg, $o);
  }
  if ($m === 'alipay') {
    require_once FK_APP . '/app/lib/alipay.sign.php';
    $cfg = mpay_config('alipay', order_pay_owner_id($o));
    if (empty($cfg['app_id']) || empty($cfg['private_key']) || empty($cfg['public_key'])) return false;
    $r = alipay_query((string)$o['no'], $cfg);
    if (!in_array($r['trade_status'] ?? '', ['TRADE_SUCCESS','TRADE_FINISHED'])) return false;
    if (!empty($r['out_trade_no']) && (string)$r['out_trade_no'] !== (string)$o['no']) {
      error_log('[pay] alipay query out_trade_no mismatch order=' . $o['no']); return false;
    }
    if (!pay_amount_matches($r['total_amount'] ?? null, (float)$o['amount'])) {
      error_log('[pay] alipay query amount mismatch order=' . $o['no']); return false;
    }
    return pay_settle_verified((string)$o['no'], (string)($r['trade_no'] ?? ''));
  }
  if ($m === 'wechat') {
    $cfg = mpay_config('wechat', order_pay_owner_id($o));
    if (empty($cfg['mch_id']) || empty($cfg['api_key']) || empty($cfg['appid'])) return false;
    $r = wechat_orderquery((string)$o['no'], $cfg);
    if (!pay_wechat_query_ok($r, $cfg, $o)) return false;
    return pay_settle_verified((string)$o['no'], (string)($r['transaction_id'] ?? ''));
  }
  return false;
}

function xml2arr(string $xml): array {
  if (trim($xml) === '') return [];
  if (mb_substr($xml,0,5) !== '<?php' && !str_contains($xml, '<xml')) return [];
  libxml_use_internal_errors(true);
  $x = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
  if (!$x) return [];
  return json_decode(json_encode($x), true) ?: [];
}
