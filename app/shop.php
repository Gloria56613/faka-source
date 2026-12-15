<?php
/* 店铺前台路由 */
require_once FK_APP . '/app/pay.php';
function shop_route(array $seg) {
  $__a = $seg[1] ?? '';

  // 买家确认免责声明
  if ($__a === 'accept' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    disclaimer_accept();
    j(['ok'=>1]);
  }

  // 买家确认购买说明
  if ($__a === 'noticeok' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    notice_accept();
    j(['ok' => 1]);
  }

  // 资源文件不拦截
  if ($__a !== 'assets' && !disclaimer_ok()) {
    view('disclaimer', ['forceSec' => 3, 'back' => sp('/')]);
    return;
  }

  // 免责已确认 → 再强制看 5 秒购买说明（每次开店都要看）
  if ($__a !== 'assets' && $__a !== 'noticeok' && !notice_read()) {
    view('notice', ['gate' => 5]);
    return;
  }

  // 店铺被停用：给出明确提示，不展示其它商户的商品
  $__c = shop_ctx();
  if (!empty($__c['_closed'])) {
    http_response_code(403);
    view('shop_closed', ['m' => $__c]);
    return;
  }
  $a = $seg[1] ?? '';
  if ($a === '') return shop_home();
  if ($a === 'item') return shop_item();
  if ($a === 'order') return shop_order();
  if ($a === 'done') return shop_done();
  if ($a === 'notice') return view('notice', ['gate' => notice_read() ? 0 : 5]);
  if ($a === 'disclaimer') return view('disclaimer', ['forceSec'=>0,'back'=>sp('/')]);
  if ($a === 'query') { require_once FK_APP . '/app/query.php'; return query_route(array_merge(['query'], array_slice($seg, 2))); }
  if ($a === 'assets') { // 静态资源白名单
    $name = basename($seg[2] ?? 'shop.css');
    $map = ['shop.css'=>'text/css; charset=utf-8', 'qrcode.js'=>'application/javascript; charset=utf-8'];
    if (!isset($map[$name])) { http_response_code(404); exit; }
    $file = FK_APP . '/app/views/' . $name;
    if (!is_file($file)) { http_response_code(404); exit; }
    header('Content-Type: ' . $map[$name]);
    header('Cache-Control: public, max-age=86400');
    readfile($file); exit;
  }
  http_response_code(404); echo '404';
}

function shop_home() {
  $mid = shop_mid();
  $st = db()->prepare('SELECT * FROM categories WHERE hidden=0 AND merchant_id=? ORDER BY sort,ID DESC');
  $st->execute([$mid]); $cats = $st->fetchAll();
  $st = db()->prepare("SELECT p.*, (SELECT COUNT(*) FROM cards c WHERE c.product_id=p.id AND c.status=0) stock
                        FROM products p WHERE p.status=1 AND p.merchant_id=? ORDER BY p.sort DESC, p.id DESC");
  $st->execute([$mid]); $prods = $st->fetchAll();

  // 店铺数据看板
  $shopStats = ['sold' => 0, 'orders' => 0, 'days' => 1];
  try {
    $q = db()->prepare("SELECT IFNULL(SUM(oi.qty),0) sold, COUNT(DISTINCT o.id) orders
      FROM orders o JOIN order_items oi ON oi.order_id=o.id WHERE o.status=2 AND o.merchant_id=?");
    $q->execute([$mid]); $r = $q->fetch();
    $shopStats['sold'] = (int)($r['sold'] ?? 0);
    $shopStats['orders'] = (int)($r['orders'] ?? 0);
    $m = db()->prepare('SELECT created_at FROM merchants WHERE id=?'); $m->execute([$mid]);
    $c = $m->fetch();
    if ($c && $c['created_at']) $shopStats['days'] = max(1, (int)ceil((time() - strtotime($c['created_at'])) / 86400));
  } catch (Throwable $e) {}

  // 最近成交播报（脱敏：只显示尾号）
  $feed = [];
  try {
    $q = db()->prepare("SELECT o.no, o.contact, o.paid_at, oi.title
      FROM orders o JOIN order_items oi ON oi.order_id=o.id
      WHERE o.status=2 AND o.merchant_id=? ORDER BY o.paid_at DESC LIMIT 8");
    $q->execute([$mid]);
    foreach ($q->fetchAll() as $r) {
      $em = (string)$r['contact'];
      $mask = 'someone@***';
      if (str_contains($em, '@')) {
        $parts = explode('@', $em);
        $mask = mb_substr($parts[0], 0, 2) . '***@' . $parts[1];
      }
      $feed[] = ['t' => (string)$r['title'], 'e' => $mask, 'at' => (string)$r['paid_at']];
    }
  } catch (Throwable $e) {}

  // 库存紧张数
  $lowCount = 0;
  foreach ($prods as $p) {
    if ($p['delivery_type'] === 'card' && (int)$p['stock'] <= 3 && (int)$p['stock'] > 0) $lowCount++;
  }

  view('shop_home', compact('cats','prods','shopStats','feed','lowCount'));
}

function shop_item() {
  $id = (int)get('id');
  $mid = shop_mid();
  if ($mid <= 0) { http_response_code(404); view('404'); return; }
  $st = db()->prepare("SELECT p.*, (SELECT COUNT(*) FROM cards c WHERE c.product_id=p.id AND c.status=0) stock
                       FROM products p WHERE p.id=? AND p.merchant_id=?");
  $st->execute([$id, $mid]); $p = $st->fetch();
  // 商品不存在或不属于本店 → 404（不提示具体原因，避免探测）
  if (!$p || (int)$p['status'] !== 1) { http_response_code(404); view('404'); return; }
  view('shop_item', ['p'=>$p, 'pays'=>available_pay_methods($p)]);
}

function shop_order() {
  // 结算确认页：/shop/order?p=1&q=2&coupon=xxx
  $pid = (int)post('p', get('p')); $qty = max(1, (int)post('q', get('q', 1)));
  /* 必须限定本店商品，否则任何店铺都能打开别人商品的下单页 */
  $mid = shop_mid();
  if ($mid <= 0) { http_response_code(404); view('404'); return; }
  $st = db()->prepare("SELECT p.*, (SELECT COUNT(*) FROM cards c WHERE c.product_id=p.id AND c.merchant_id=p.merchant_id AND c.status=0) stock
    FROM products p WHERE p.id=? AND p.merchant_id=? AND p.status=1");
  $st->execute([$pid, $mid]); $p = $st->fetch();
  if (!$p) { header('Location: ' . sp('/')); exit; }
  $sold = (int)$p['sales'];
  if ($p['limit_total'] && $sold + $qty > $p['limit_total']) $qty = max(0, $p['limit_total'] - $sold);
  $couponCode = trim((string)post('coupon', get('coupon')));
  $coupon = null; $discount = 0;
  if ($couponCode !== '') {
    $cst = db()->prepare('SELECT * FROM coupons WHERE code=? AND enabled=1 AND merchant_id=?');
    $cst->execute([$couponCode, $mid]); $coupon = $cst->fetch();
    if ($coupon) {
      if ($coupon['stock'] > 0 && $coupon['used'] >= $coupon['stock']) $coupon = null;
      elseif ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) $coupon = null;
    }
    if ($coupon) {
      $sub = (float)$p['price'] * $qty;
      if ($sub >= (float)$coupon['min_amount']) {
        $discount = $coupon['type'] === 'discount' ? round($sub * (1 - (float)$coupon['value']/10), 2) : min($sub, (float)$coupon['value']);
      }
    }
  }
  $pays = available_pay_methods($p);
  /* 平台统一收款：下单页需提前显示买家承担的平台手续费 */
  $platformCollect = function_exists('merchant_uses_platform_collect') && merchant_uses_platform_collect($mid);
  $platformCfg = function_exists('platform_fee_cfg') ? platform_fee_cfg() : ['pct' => 0.0, 'side' => 'buyer'];
  view('shop_order', compact('p','qty','coupon','discount','pays','platformCollect','platformCfg'));
}

function shop_done() {
  $no = get('no');
  if ($no === '') { header('Location: ' . sp('/')); exit; }
  $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
  // 结果页（含卡密）必须由下单/查单验证过的会话访问；仅知道订单号不够。
  // 订单不存在与无权限统一跳到订单查询页，避免通过结果页探测订单号是否存在。
  if (!$o || !fk_order_access_has((string)$no)) {
    header('Location: /query?no=' . rawurlencode((string)$no)); exit;
  }
  // 只在订单所属店铺下展示；否则跳到订单所属店铺的结果页
  if ((int)($o['merchant_id'] ?? 0) !== shop_mid()) {
    header('Location: ' . pay_order_done_url($o)); exit;
  }
  view('shop_done', ['o'=>$o]);
}
