<?php
/* 管理后台 */
require_once __DIR__ . '/guide.php';
function admin_route(array $seg) {
  header('Cache-Control: no-store');
  $a = $seg[1] ?? 'dashboard';
  if ($a === 'login') return admin_login();
  if ($a === 'logout') { @session_start(); $_SESSION = []; header('Location: /admin/login'); exit; }
  require_admin();
  if ($a === 'annread' && $_SERVER['REQUEST_METHOD'] === 'POST') return admin_annread();
  if ($a === 'ipblock') return admin_ipblock();
  switch ($a) {
    case 'dashboard': return admin_dashboard();
    case 'products': return admin_products();
    case 'cards': return admin_cards();
    case 'orders': return admin_orders();
    case 'withdraws': return admin_withdraws();
    case 'diag': return admin_diag();
    case 'trash': return admin_trash();
    case 'merchants': return admin_merchants();
    case 'ipblock': return admin_ipblock();
    case 'guide': return admin_guide();
    case 'announce': return admin_announce();
    case 'logs': return admin_logs();
    case 'extend': return admin_extend();
    case 'coupons': return admin_coupons();
    case 'categories': return admin_categories();
    case 'settings': return admin_settings();
    case 'upload': return admin_upload();
  }
  http_response_code(404); echo '404';
}

/* 公告已读标记（弹窗里调用） */
function admin_annread() {
  csrf_check();
  ann_mark_read((int)post('id'));
  j(['ok'=>1]);
}

function admin_login() {
  fk_session();
  if (admin()) { header('Location: /admin/'); exit; }

  $ip = client_ip();

  /* ① 先查 IP 黑名单：被拉黑直接拦在门外，不给任何尝试机会 */
  $blocked = ip_block_info($ip);
  if ($blocked) {
    http_response_code(403);
    login_log(null, (string)post('username'), false, 'IP 已被拉黑');
    view('admin_login_blocked', ['b' => $blocked, 'ip' => $ip]);
    return;
  }

  $err = '';
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = post('username'); $p = post('password');
    $key = 'login:' . $ip . ':' . $u;
    rate_check($key, 5, 300, true);
    $st = db()->prepare('SELECT * FROM merchants WHERE username=?'); $st->execute([$u]); $a = $st->fetch();
    if ($a && (int)$a['status'] === 1 && password_verify($p, $a['pass_hash'])) {
      session_regenerate_id();
      $_SESSION['mid'] = (int)$a['id'];
      $_SESSION['admin_id'] = (int)$a['id'];
      db()->prepare('UPDATE merchants SET last_login=NOW() WHERE id=?')->execute([$a['id']]);
      login_log($a, $u, true);
      // 登录成功：清空该 IP 的失败与锁定事件计数（等级保留，历史不重置）
      db()->prepare('DELETE FROM rate WHERE rk IN (?,?)')->execute(['login_fail:' . $ip, 'login_lock:' . $ip]);
      // 异地登录提醒：与上次成功登录的 IP 不同则记一条提示
      try {
        $prev = db()->prepare("SELECT ip FROM login_logs WHERE merchant_id=? AND ok=1 ORDER BY id DESC LIMIT 1 OFFSET 1");
        $prev->execute([$a['id']]);
        $prow = $prev->fetch();
        $curIp = $_SERVER['REMOTE_ADDR'] ?? '';
        if ($prow && $prow['ip'] !== '' && $prow['ip'] !== $curIp) {
          $_SESSION['login_alert'] = '本次登录 IP（' . $curIp . '）与上次不同，如非本人操作请立即修改密码';
        }
      } catch (Throwable $e) {}
      header('Location: /admin/'); exit;
    }
    rate_hit($key);
    // 失败计数 + 锁定事件 + 累进拉黑（统一在 ip_guard_after_fail 里处理）
    ip_guard_after_fail($ip, $u);

    login_log($a ?: null, $u, false, $a && (int)$a['status'] === 0 ? '账号已停用' : '账号或密码错误');

    // 拉黑后立刻展示拦截页
    if ($nb = ip_block_info($ip)) {
      http_response_code(403);
      view('admin_login_blocked', ['b' => $nb, 'ip' => $ip, 'just' => 1]);
      return;
    }
    $err = $a && (int)$a['status'] === 0 ? '该商户已被停用，请联系平台' : '账号或密码错误';
  }
  view('admin_login', compact('err'));
}

function admin_dashboard() {
  // 仪表盘：超管默认看全站汇总（这是统计页，非数据操作）
  [$W, $WA] = mid_where('', is_super());
  $q = fn(string $sql, array $args = []) => (function () use ($sql, $args) {
    $st = db()->prepare($sql); $st->execute($args); return $st->fetch();
  })();
  $today = $q("SELECT COUNT(*) c, IFNULL(SUM(amount),0) m FROM orders WHERE status=2 AND DATE(paid_at)=CURDATE() AND $W", $WA);
  $yest  = $q("SELECT COUNT(*) c, IFNULL(SUM(amount),0) m FROM orders WHERE status=2 AND DATE(paid_at)=CURDATE()-INTERVAL 1 DAY AND $W", $WA);
  $total = $q("SELECT COUNT(*) c, IFNULL(SUM(amount),0) m FROM orders WHERE status=2 AND $W", $WA);
  $pending  = (int)$q("SELECT COUNT(*) c FROM orders WHERE status=0 AND $W", $WA)['c'];
  $waitShip = (int)$q("SELECT COUNT(*) c FROM orders WHERE status=1 AND $W", $WA)['c'];
  $prods    = (int)$q("SELECT COUNT(*) c FROM products WHERE status=1 AND $W", $WA)['c'];
  $stockAll = (int)$q("SELECT COUNT(*) c FROM cards WHERE status=0 AND $W", $WA)['c'];

  // 近 7 天成交趋势
  $trend = [];
  for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $r = db()->prepare("SELECT COUNT(*) c, IFNULL(SUM(amount),0) m FROM orders WHERE status=2 AND DATE(paid_at)=? AND $W");
    $r->execute(array_merge([$d], $WA)); $row = $r->fetch();
    $trend[] = ['d' => $d, 'c' => (int)$row['c'], 'm' => (float)$row['m']];
  }
  $maxM = max(1, max(array_column($trend, 'm')));
  $sum7 = array_sum(array_column($trend, 'm'));

  $sp = db()->prepare("SELECT p.id,p.title,(SELECT COUNT(*) FROM cards c WHERE c.product_id=p.id AND c.status=0) stock
    FROM products p WHERE p.delivery_type='card' AND p.status=1 AND $W HAVING stock<=3 ORDER BY stock ASC LIMIT 8");
  $sp->execute($WA); $low = $sp->fetchAll();
  $sp = db()->prepare("SELECT * FROM orders WHERE $W ORDER BY id DESC LIMIT 10");
  $sp->execute($WA); $recent = $sp->fetchAll();
  [$OW, $OWA] = mid_where('o');
  $sp = db()->prepare("SELECT p.title, IFNULL(SUM(oi.qty),0) q FROM order_items oi
    JOIN orders o ON o.id=oi.order_id JOIN products p ON p.id=oi.product_id
    WHERE o.status=2 AND $OW GROUP BY oi.product_id ORDER BY q DESC LIMIT 5");
  $sp->execute($OWA); $topProd = $sp->fetchAll();
  $mailOn = mail_on();
  view('admin_dashboard', compact('today','yest','total','pending','waitShip','prods','stockAll',
    'trend','maxM','sum7','low','recent','topProd','mailOn'));
}

function admin_products() {
  $act = get('act');
  if ($act === 'save' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $id = (int)post('id');
    // 枚举白名单校验：非法值不再触发 500，直接给出可读提示
    if (post('title') === '') admin_msg(['ok'=>0,'msg'=>'请填写商品名称']);
    if ((float)post('price',0) < 0) admin_msg(['ok'=>0,'msg'=>'价格不能为负']);
    $dtype = in_array(post('delivery_type','card'), ['card','template','manual'], true) ? post('delivery_type','card') : 'card';
    $fmode = in_array(post('fee_mode','buyer'), ['buyer','shop'], true) ? post('fee_mode','buyer') : 'buyer';
    $ctype = in_array(post('contact_type','none'), ['none','phone','email'], true) ? post('contact_type','none') : 'none';
    $d = [
      post('title'), post('subtitle'), post('image'), (float)post('price',0), (float)post('orig_price',0),
      $dtype, post('template_text'), post('delivery_text'), $fmode,
      (int)post('limit_total',0), (int)post('limit_daily',0), $ctype, (int)post('need_query_pw',1),
      (int)post('status',1), (int)post('cat_id',0), (int)post('sort',0),
    ];
    if ($id) {
      [$W,$WA]=mid_where();
      // 先确认这条商品属于自己，避免"看起来改成功其实没权限"
      $own = db()->prepare("SELECT 1 FROM products WHERE id=? AND $W");
      $own->execute(array_merge([$id], $WA));
      if (!$own->fetch()) admin_msg(['ok'=>0,'msg'=>'商品不存在或无权操作']);
      db()->prepare("UPDATE products SET title=?,subtitle=?,image=?,price=?,orig_price=?,delivery_type=?,template_text=?,delivery_text=?,fee_mode=?,limit_total=?,limit_daily=?,contact_type=?,need_query_pw=?,status=?,cat_id=?,sort=? WHERE id=? AND $W")
        ->execute(array_merge($d,[$id],$WA));
    }
    else db()->prepare('INSERT INTO products(merchant_id,title,subtitle,image,price,orig_price,delivery_type,template_text,delivery_text,fee_mode,limit_total,limit_daily,contact_type,need_query_pw,status,cat_id,sort) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
      ->execute(array_merge([mid_new()],$d));
    admin_msg(['ok'=>1,'msg'=>'商品已保存']);
  }
  if ($act === 'del' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $id=(int)post('id'); [$W,$WA]=mid_where();
    // 先留档，再删除（顺序反了就查不到记录了）
    $pr = db()->prepare("SELECT * FROM products WHERE id=? AND $W"); $pr->execute(array_merge([$id],$WA)); $prow = $pr->fetch();
    if (!$prow) admin_msg(['ok'=>0,'msg'=>'商品不存在或无权操作']);
    $cr = db()->prepare('SELECT * FROM cards WHERE product_id=?'); $cr->execute([$id]); $crows = $cr->fetchAll();
    trash_put('product', $id, ['product'=>$prow, 'cards'=>$crows]);
    db()->prepare('DELETE FROM products WHERE id=?')->execute([$id]);
    db()->prepare('DELETE FROM cards WHERE product_id=?')->execute([$id]);
    admin_msg(['ok'=>1,'msg'=>'商品及卡密已删除（已留档，可恢复）']);
  }
  if ($act === 'edit') { $id=(int)get('id'); $st=db()->prepare('SELECT * FROM products WHERE id=?'); $st->execute([$id]); $p=$st->fetch() ?: null; view('admin_product_edit', ['p'=>$p]); return; }
  [$W,$WA]=mid_where('p');
  $sp = db()->prepare("SELECT p.*, (SELECT COUNT(*) FROM cards c WHERE c.product_id=p.id AND c.status=0) stock, IFNULL((SELECT name FROM categories cat WHERE cat.id=p.cat_id),'') cat_name FROM products p WHERE $W ORDER BY p.sort DESC, p.id DESC");
  $sp->execute($WA); $prods = $sp->fetchAll();
  view('admin_products', compact('prods'));
}

function admin_cards() {
  $act = get('act');
  if ($act === 'parse' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $raw = (string)($_POST['cards'] ?? '');
    $merge = post('merge') === '1';
    $r = cards_parse($raw, $merge);
    j(['ok'=>1,'count'=>count($r['cards']),'dup'=>$r['dup_in_paste'],'too_long'=>$r['too_long'],
       'sample'=>array_slice($r['cards'], 0, 3)]);
  }
  if ($act === 'import' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $pid = (int)post('product_id');
    if ($pid <= 0) admin_msg(['ok'=>0,'msg'=>'请先选择商品']);
    [$W,$WA]=mid_where();
    $chk = db()->prepare("SELECT 1 FROM products WHERE id=? AND $W"); $chk->execute(array_merge([$pid],$WA));
    if (!$chk->fetch()) admin_msg(['ok'=>0,'msg'=>'商品不存在或无权操作']);
    $r = cards_parse((string)($_POST['cards'] ?? ''), post('merge') === '1');
    if (!$r['cards']) admin_msg(['ok'=>0,'msg'=>'没有识别到卡密，请检查内容']);
    $ins = db()->prepare('INSERT INTO cards(merchant_id,product_id,content) VALUES(?,?,?)');
    // 去重只在同一商户范围内判断，避免误判别人的卡密为重复
    $exist = db()->prepare('SELECT 1 FROM cards WHERE product_id=? AND content=? AND merchant_id=?');
    $n = 0; $dup = 0;
    db()->beginTransaction();
    foreach ($r['cards'] as $c) {
      $exist->execute([$pid, $c, mid_new()]); if ($exist->fetch()) { $dup++; continue; }
      $ins->execute([mid_new(), $pid, $c]); $n++;
    }
    db()->commit();
    $msg = "已入库 $n 张";
    if ($dup) $msg .= "，重复跳过 $dup 张";
    if ($r['dup_in_paste']) $msg .= "，粘贴内重复 {$r['dup_in_paste']} 张";
    if ($r['too_long']) $msg .= "，超长丢弃 {$r['too_long']} 张";
    admin_msg(['ok'=>1,'msg'=>$msg,'imported'=>$n,'duplicated'=>$dup]);
  }
  if ($act === 'del' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $id=(int)post('id');
    [$W,$WA]=mid_where();
    $cr = db()->prepare("SELECT * FROM cards WHERE id=? AND $W"); $cr->execute(array_merge([$id],$WA));
    if($row=$cr->fetch()) trash_put('card',$id,$row); else admin_msg(['ok'=>0,'msg'=>'卡密不存在或无权操作']);
    // 删除也带归属条件（纵深防御）
    $dl = db()->prepare("DELETE FROM cards WHERE id=? AND status=0 AND $W");
    $dl->execute(array_merge([$id],$WA));
    admin_msg(['ok'=>1,'msg'=>'卡密已删除（已留档）']);
  }
  if ($act === 'clear' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $pid=(int)post('product_id'); [$W,$WA]=mid_where();
    // 先确认商品属于自己，避免清空别人的卡密
    $own = db()->prepare("SELECT 1 FROM products WHERE id=? AND $W");
    $own->execute(array_merge([$pid],$WA));
    if (!$own->fetch()) admin_msg(['ok'=>0,'msg'=>'商品不存在或无权操作']);
    $sq = db()->prepare("SELECT COUNT(*) c FROM cards WHERE product_id=? AND status=0 AND $W");
    $sq->execute(array_merge([$pid],$WA));
    $n = (int)$sq->fetch()['c'];
    if ($n > 0) {
      $sr = db()->prepare("SELECT * FROM cards WHERE product_id=? AND status=0 AND $W");
      $sr->execute(array_merge([$pid],$WA));
      $rows = $sr->fetchAll();
      trash_put('card_clear', $pid, ['merchant_id'=>mid_new(),'product_id'=>$pid,'count'=>$n,'cards'=>$rows]);
      // 删除也必须带归属条件
      $sd = db()->prepare("DELETE FROM cards WHERE product_id=? AND status=0 AND $W");
      $sd->execute(array_merge([$pid],$WA));
    }
    admin_msg(['ok'=>1,'msg'=>"已清空 {$n} 张未售卡密（已留档可恢复）"]);
  }
  $pid = (int)get('p'); $page = max(1,(int)get('page',1)); $size = 50; $off=($page-1)*$size;
  // 校验该商品是否属于当前商户，不属于则视作未选择
  if ($pid > 0) {
    [$CW, $CWA] = mid_where();
    $chk = db()->prepare("SELECT 1 FROM products WHERE id=? AND $CW");
    $chk->execute(array_merge([$pid], $CWA));
    if (!$chk->fetch()) $pid = 0;
  }
  [$PW,$PWA]=mid_where();
  $__mid = mid_new();
  $sp = db()->prepare("SELECT id,title,
      (SELECT COUNT(*) FROM cards c WHERE c.product_id=products.id AND c.status=0 AND c.merchant_id=?) stock,
      (SELECT COUNT(*) FROM cards c WHERE c.product_id=products.id AND c.status=1 AND c.merchant_id=?) sold
    FROM products WHERE $PW ORDER BY id DESC");
  $sp->execute(array_merge([$__mid, $__mid], $PWA)); $prods = $sp->fetchAll();
  $cards = []; $total = 0; $stockN = 0; $soldN = 0;
  if ($pid) {
    // 关键：卡密列表必须按商户过滤，杜绝串台
    [$KW, $KWA] = mid_where();
    $q1 = db()->prepare("SELECT COUNT(*) c FROM cards WHERE product_id=? AND $KW");
    $q1->execute(array_merge([$pid], $KWA)); $total = (int)$q1->fetch()['c'];
    $q2 = db()->prepare("SELECT COUNT(*) c FROM cards WHERE product_id=? AND status=0 AND $KW");
    $q2->execute(array_merge([$pid], $KWA)); $stockN = (int)$q2->fetch()['c'];
    $soldN = $total - $stockN;
    $q3 = db()->prepare("SELECT * FROM cards WHERE product_id=? AND $KW ORDER BY id DESC LIMIT $size OFFSET $off");
    $q3->execute(array_merge([$pid], $KWA)); $cards = $q3->fetchAll();
  }
  view('admin_cards', compact('prods','pid','cards','page','size','total','stockN','soldN'));
}

/* 后台订单操作授权：
   - 订单所属商户本人可操作自己的订单；
   - 平台管理员可操作平台代收订单（collect_mode=1）以及自己的订单；
   - 平台代收订单的“确认收款并发货”（deliver）只允许平台管理员执行。 */
function admin_order_by_no(string $no): ?array {
  if ($no === '') return null;
  $st = db()->prepare('SELECT * FROM orders WHERE no=? LIMIT 1');
  $st->execute([$no]);
  $o = $st->fetch();
  return $o ?: null;
}
function admin_order_action_ok(array $o, bool $forDeliver = false): bool {
  $me = (int)(merchant()['id'] ?? 0);
  $owner = (int)($o['merchant_id'] ?? 0) === $me;
  $collect = (int)($o['collect_mode'] ?? 0) === 1;
  if (is_super()) return $owner || $collect;
  if (!$owner) return false;
  if ($forDeliver && $collect) return false;
  return true;
}
function admin_order_fetch(string $no): ?array {
  $o = admin_order_by_no($no);
  return ($o && admin_order_action_ok($o)) ? $o : null;
}

function admin_orders() {
  $act = get('act');
  $scope = get('scope');
  // 平台代收订单列表仅平台管理员可见；非超管即使带 scope 参数也直接拒绝
  if ($scope === 'platform' && !is_super()) { http_response_code(403); echo '无权限'; exit; }
  if ($act === 'deliver' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $no = post('no'); $note = post('note');
    $o = admin_order_by_no($no);
    if (!$o) admin_msg(['ok'=>0,'msg'=>'订单不存在或无权操作']);
    $collect = (int)($o['collect_mode'] ?? 0) === 1;
    // 平台代收订单不能由普通商户自行标记为已付款/已发货，必须由平台管理员确认收款
    if ($collect && !is_super()) j(['ok'=>0,'msg'=>'平台代收订单需由平台管理员确认收款后发货'], 403);
    if (!admin_order_action_ok($o, true)) admin_msg(['ok'=>0,'msg'=>'订单不存在或无权操作']);
    $u = db()->prepare("UPDATE orders SET status=2, paid_verified=1, result_html=IF(result_html IS NULL OR result_html='',?,CONCAT(result_html,'\n\n',?)), paid_at=IFNULL(paid_at,NOW()) WHERE no=?");
    $__defaultNote = $collect ? '已确认收款并发货' : '店主已手动发货';
    $u->execute([$note ?: $__defaultNote, $note ?: '', $no]);
    if ($u->rowCount() === 0) { $st = db()->prepare('SELECT status FROM orders WHERE no=?'); $st->execute([$no]);
      if (!$st->fetch()) admin_msg(['ok'=>0,'msg'=>'订单不存在']); else admin_msg(['ok'=>0,'msg'=>'订单已是发货状态']); }
    admin_msg(['ok'=>1,'msg'=> $collect ? '已确认收款并发货' : '已发货']);
  }
  if ($act === 'sync' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $no = post('no');
    $o = admin_order_fetch($no);
    if (!$o) admin_msg(['ok'=>0,'msg'=>'订单不存在或无权操作']);
    $before = (int)$o['status'];
    if ($before === 2) admin_msg(['ok'=>1,'msg'=>'该单已发货']);
    if ($before === 3) admin_msg(['ok'=>0,'msg'=>'该单已关闭']);
    pay_poll($o);
    // 重新读取最新状态（原先把带 merchant_id 占位符的语句用单参数重放，会触发绑定参数错误）
    $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
    // 状态语义：0=待支付，1=已付款待补发，2=已发货完成，3=已关闭
    $after = (int)($o['status'] ?? 0);
    if ($after === 2) admin_msg(['ok'=>1,'msg'=>'补单成功，已发货']);
    if ($after === 1) {
      $msg = ($before === 1)
        ? '该单已付款，仍在「已付款·待补发」状态；请补足库存后点「补发卡密」。'
        : '平台已确认付款，但库存不足，订单已转为「已付款·待补发」；请补足库存后点「补发卡密」。';
      admin_msg(['ok'=>1,'msg'=>$msg]);
    }
    if ($after === 3) admin_msg(['ok'=>0,'msg'=>'订单已关闭，未发货；如买家确实已付款，请核实支付记录后手工处理。']);
    $__isPlatformOrder = (int)($o['collect_mode'] ?? 0) === 1;
    if ($__isPlatformOrder) {
      $__hint = is_super() ? '若确认已收到买家付款，可点「确认收款并发货」。' : '平台代收订单需由平台管理员确认收款后发货。';
    } else {
      $__hint = '若用户确实已付款，可点「手动发货」直接补。';
    }
    admin_msg(['ok'=>0,'msg'=>'平台未确认支付（当前仍是待支付）。' . $__hint]);
  }
  /* 重发交付邮件 */
  if ($act === 'mail' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $o = admin_order_fetch(post('no'));
    if (!$o) admin_msg(['ok'=>0,'msg'=>'订单不存在或无权操作']);
    if ((int)$o['status'] !== 2) admin_msg(['ok'=>0,'msg'=>'该单还没发货完成，无法发送交付邮件']);
    if (trim((string)$o['contact']) === '') admin_msg(['ok'=>0,'msg'=>'该单没有预留邮箱']);
    if (!mail_on()) admin_msg(['ok'=>0,'msg'=>'邮件通知未配置，请到「支付与店铺」填写 SMTP']);
    $r = mail_buyer_delivered($o);
    if ($r['ok']) { db()->prepare('UPDATE orders SET mail_sent=1 WHERE id=?')->execute([$o['id']]); admin_msg(['ok'=>1,'msg'=>'交付邮件已发送至 '.$o['contact']]); }
    admin_msg(['ok'=>0,'msg'=>'发送失败：'.($r['msg'] ?? '未知错误')]);
  }
  /* 补发：已付款但卡密不全的订单 */
  if ($act === 'redeliver' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $no = post('no');
    if (!admin_order_fetch($no)) admin_msg(['ok'=>0,'msg'=>'订单不存在或无权操作']);
    admin_msg(faka_redeliver($no));
  }
  if ($act === 'close' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $no = post('no');
    if (!admin_order_fetch($no)) admin_msg(['ok'=>0,'msg'=>'订单不存在或无权操作']);
    db()->prepare("UPDATE orders SET status=3 WHERE no=? AND status=0")->execute([$no]);
    admin_msg(['ok'=>1,'msg'=>'订单已关闭']);
  }
  $stf = get('status'); $kw = get('kw');
  $page = max(1,(int)get('page',1)); $size=30; $off=($page-1)*$size;

  /* 平台管理员：全站平台代收订单（collect_mode=1） */
  if ($scope === 'platform') {
    $where = 'o.collect_mode=1'; $args = [];
    if ($stf !== '' && $stf !== null) { $where .= ' AND o.status=?'; $args[] = (int)$stf; }
    if ($kw !== '') {
      $where .= ' AND (o.no LIKE ? OR o.trade_no LIKE ? OR o.contact LIKE ? OR m.username LIKE ? OR m.shop_name LIKE ?)';
      $args = array_merge($args, ["%$kw%","%$kw%","%$kw%","%$kw%","%$kw%"]);
    }
    $st = db()->prepare("SELECT SQL_CALC_FOUND_ROWS o.*, m.username, m.shop_name, m.slug
      FROM orders o LEFT JOIN merchants m ON m.id=o.merchant_id
      WHERE $where ORDER BY o.id DESC LIMIT $size OFFSET $off");
    $st->execute($args); $orders = $st->fetchAll();
    $total = (int)db()->query('SELECT FOUND_ROWS() c')->fetch()['c'];
    $itemsMap = []; $ids = array_column($orders, 'id');
    if ($ids) {
      $in = implode(',', array_map('intval', $ids));
      foreach (db()->query("SELECT * FROM order_items WHERE order_id IN ($in)") as $it) $itemsMap[$it['order_id']][] = $it;
    }
    view('admin_orders_platform', compact('orders','page','size','total','stf','kw','itemsMap'));
    return;
  }

  [$MW,$MWA] = mid_where();
  $where = $MW; $args = $MWA;
  if ($stf !== '' && $stf !== null) { $where .= ' AND status=?'; $args[] = (int)$stf; }
  if ($kw !== '') { $where .= ' AND (no LIKE ? OR trade_no LIKE ? OR contact LIKE ?)'; $args = array_merge($args, ["%$kw%","%$kw%","%$kw%"]); }
  $st = db()->prepare("SELECT SQL_CALC_FOUND_ROWS * FROM orders WHERE $where ORDER BY id DESC LIMIT $size OFFSET $off");
  $st->execute($args); $orders = $st->fetchAll();
  $total = (int)db()->query('SELECT FOUND_ROWS() c')->fetch()['c'];
  view('admin_orders', compact('orders','page','size','total','stf','kw'));
}

function admin_coupons() {
  $act = get('act');
  if ($act === 'save' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $code = strtoupper(post('code'));
    $type = post('type');
    if ($code === '') admin_msg(['ok'=>0,'msg'=>'请填写优惠码']);
    if (!preg_match('/^[A-Z0-9_-]{2,32}$/', $code)) admin_msg(['ok'=>0,'msg'=>'优惠码只能用 2-32 位字母/数字/_/-']);
    if (!in_array($type, ['reduce','discount'], true)) admin_msg(['ok'=>0,'msg'=>'优惠类型不正确（满减/折扣）']);
    if ((float)post('value') <= 0) admin_msg(['ok'=>0,'msg'=>'优惠值必须大于 0']);
    // 同一商户的优惠码唯一；若该 code 已属于别人，不允许覆盖
    $ex = db()->prepare('SELECT merchant_id FROM coupons WHERE code=? LIMIT 1'); $ex->execute([$code]);
    if ($row0 = $ex->fetch()) {
      if ((int)$row0['merchant_id'] !== mid_new() && !is_super())
        admin_msg(['ok'=>0,'msg'=>'该优惠码已被其他商家使用，请换一个']);
    }
    $st = db()->prepare('INSERT INTO coupons(merchant_id,code,type,value,min_amount,stock,expires_at,enabled) VALUES(?,?,?,?,?,?,?,?)
      ON DUPLICATE KEY UPDATE type=VALUES(type),value=VALUES(value),min_amount=VALUES(min_amount),stock=VALUES(stock),expires_at=VALUES(expires_at),enabled=VALUES(enabled)');
    // 列顺序：merchant_id, code, type, value, min_amount, stock, expires_at, enabled
    $st->bindValue(1, mid_new(), PDO::PARAM_INT);
    $st->bindValue(2, $code);
    $st->bindValue(3, $type);
    $st->bindValue(4, (float)post('value'));
    $st->bindValue(5, (float)post('min_amount'));
    $st->bindValue(6, (int)post('stock',0), PDO::PARAM_INT);
    $exp = post('expires_at');
    if ($exp === '') $st->bindValue(7, null, PDO::PARAM_NULL); else $st->bindValue(7, $exp);
    $st->bindValue(8, (int)post('enabled',1), PDO::PARAM_INT);
    $st->execute();
    admin_msg(['ok'=>1,'msg'=>'优惠券已保存']);
  }
  if ($act === 'del' && $_SERVER['REQUEST_METHOD']==='POST') { csrf_check(); $cid=(int)post('id'); [$W,$WA]=mid_where();
    $cr = db()->prepare("SELECT * FROM coupons WHERE id=? AND $W"); $cr->execute(array_merge([$cid],$WA));
    if($row=$cr->fetch()) trash_put('coupon',$cid,$row); else admin_msg(['ok'=>0,'msg'=>'优惠券不存在或无权操作']);
    db()->prepare('DELETE FROM coupons WHERE id=?')->execute([$cid]); admin_msg(['ok'=>1,'msg'=>'优惠券已删除（已留档）']); }
  [$W,$WA]=mid_where();
  $sp = db()->prepare("SELECT * FROM coupons WHERE $W ORDER BY id DESC"); $sp->execute($WA); $list = $sp->fetchAll();
  view('admin_coupons', compact('list'));
}

function admin_categories() {
  $act = get('act');
  if ($act === 'save' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $id=(int)post('id');
    if ($id) {
      [$W,$WA]=mid_where();
      $own = db()->prepare("SELECT 1 FROM categories WHERE id=? AND $W"); $own->execute(array_merge([$id],$WA));
      if (!$own->fetch()) admin_msg(['ok'=>0,'msg'=>'分类不存在或无权操作']);
      db()->prepare("UPDATE categories SET name=?,sort=?,hidden=? WHERE id=? AND $W")->execute(array_merge([post('name'),(int)post('sort',0),(int)post('hidden',0),$id],$WA));
    }
    else db()->prepare('INSERT INTO categories(merchant_id,name,sort,hidden) VALUES(?,?,?,?)')->execute([mid_new(),post('name'),(int)post('sort',0),(int)post('hidden',0)]);
    admin_msg(['ok'=>1,'msg'=>'分类已保存']);
  }
  if ($act === 'del' && $_SERVER['REQUEST_METHOD']==='POST') { csrf_check(); $cid=(int)post('id'); [$W,$WA]=mid_where();
    $cr = db()->prepare("SELECT * FROM categories WHERE id=? AND $W"); $cr->execute(array_merge([$cid],$WA));
    if(!$row=$cr->fetch()) admin_msg(['ok'=>0,'msg'=>'分类不存在或无权操作']);
    trash_put('category',$cid,$row);
    db()->prepare('DELETE FROM categories WHERE id=?')->execute([$cid]); admin_msg(['ok'=>1,'msg'=>'分类已删除（已留档）']); }
  [$W,$WA]=mid_where('c');
  $sp = db()->prepare("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.cat_id=c.id) n FROM categories c WHERE $W ORDER BY sort, id DESC");
  $sp->execute($WA); $list = $sp->fetchAll();
  view('admin_categories', compact('list'));
}

function admin_settings() {
  if (get('act') === 'chsave' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (function_exists('channels_platform_locked') && channels_platform_locked()) {
      j(['ok'=>0,'msg'=>'本店已开启平台统一收款，收款通道由平台管理员统一配置，不能修改。如需自行配置，请联系平台管理员将收款方式切回「商户自收」。'], 403);
    }
    $raw = (string)($_POST['channels'] ?? '[]');
    $list = json_decode($raw, true);
    if (!is_array($list)) j(['ok'=>0,'msg'=>'数据格式错误']);
    // 保存前先校验：任何会让「钱进错账户」的问题都拦下
    $issues = channels_audit($list);
    $hard = array_values(array_filter($issues, fn($x) => str_contains($x, '钱会进平台账户') || str_contains($x, '平台密钥') || str_contains($x, '没填') || str_contains($x, '网关地址')));
    if ($hard) j(['ok'=>0,'msg'=>"请修正后再保存：\n" . implode("\n", $hard), 'issues'=>$issues]);
    if (!channels_save($list)) j(['ok'=>0,'msg'=>'平台代收商户不能保存收款通道'], 403);
    $n = count(channels_all());
    $warn = $issues ? "（提醒：" . implode('；', $issues) . "）" : '';
    j(['ok'=>1,'msg'=>"已保存 {$n} 条收款通道" . $warn]);
  }
  if ((get('act') === 'chtest' || get('act') === 'chtst') && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (function_exists('channels_platform_locked') && channels_platform_locked()) {
      j(['ok'=>0,'msg'=>'本店已开启平台统一收款，收款通道由平台管理员统一配置，不能测试。'], 403);
    }
    $n = (int)post('idx');
    $c = channel_get($n);
    if (!$c) j(['ok'=>0,'msg'=>'通道不存在']);
    // 网关地址白名单校验：只允许可公网访问的 https 网关，阻止本机/内网 SSRF
    if (!channel_url_ok((string)($c['api'] ?? ''))) j(['ok'=>0,'msg'=>'网关地址无效：仅支持可公网访问的 https:// 网关（不能指向本机/内网/环回/链路本地地址）']);
    if ($c['kind'] === 'xunhupay') {
      // 虎皮椒没有余额接口，用一次 0.01 的下单探测连通性（不真正提交也可只看域名解析）
      $host = parse_url($c['api'], PHP_URL_HOST);
      $ok = $host && @fsockopen($host, 443, $en, $es, 6);
      j($ok ? ['ok'=>1,'msg'=>"网关 {$host} 可连通"] : ['ok'=>0,'msg'=>"网关 {$host} 连接失败：{$es}"]);
    }
    $base = rtrim($c['api'], '/');
    // 用一次查单探测：签名是否正确、网关是否活着
    $p = ['pid'=>(string)$c['pid'], 'out_trade_no'=>'TEST' . time(), 'timestamp'=>(string)time()];
    $p['sign'] = epay_sign($p, $c['key']); $p['sign_type'] = 'MD5';
    $raw = http_post_raw($base . '/api/pay/query', http_build_query($p), ['Content-Type' => 'application/x-www-form-urlencoded']);
    $r = json_decode($raw, true);
    if (!is_array($r)) j(['ok'=>0,'msg'=>'网关无有效响应：' . mb_substr(strip_tags($raw), 0, 80)]);
    $code = (string)($r['code'] ?? '');
    $msg  = (string)($r['msg'] ?? '');
    if ($code === '0') {
      $extra = '';
      if (!empty($c['pubkey']) && !empty($r['sign'])) {
        $extra = epay_verify($r, ['key'=>$c['key'], 'pubkey'=>$c['pubkey']]) ? ' · RSA 验签通过' : ' · ⚠ RSA 验签失败（公钥可能不对）';
      }
      j(['ok'=>1,'msg'=>'网关连通、签名有效' . $extra]);
    }
    // code 非 0 但能解析，说明连通和签名格式对，通常是订单不存在
    $hint = match ($code) {
      '-1' => '平台连通正常（返回：' . ($msg ?: '参数或订单问题') . '）',
      '-2' => '签名校验失败 → 检查密钥是否正确',
      '-3' => '商户号或密钥错误',
      '-4' => '商户未开通该支付方式',
      default => '平台返回 code=' . $code . ' ' . $msg,
    };
    j(['ok' => in_array($code, ['-1'], true) ? 1 : 0, 'msg' => $hint]);
  }
  if (get('act') === 'mailtest' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_super()) j(['ok'=>0,'msg'=>'发信通道由平台统一配置，商户无需也无法修改']);
    $to = post('to'); if ($to === '') $to = (string)mail_cfg()['owner_mail'];
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) j(['ok'=>0,'msg'=>'请填写有效的测试收件邮箱']);
    $inner = '<div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;padding:14px 16px">'
      . '<div style="font-weight:700;color:#047857">✓ 发信配置正常</div>'
      . '<div style="font-size:12.5px;color:#059669;margin-top:4px">收到这封邮件说明你的 SMTP 配置可用</div></div>'
      . '<div style="font-size:13px;color:#475569;margin-top:14px;line-height:1.8">时间：' . date('Y-m-d H:i:s')
      . '<br>站点：' . e(base_url()) . '</div>';
    $r = smtp_send($to, '【发信测试】' . setting('shop_name','商城'), mail_wrap('发信测试', $inner));
    $detail = implode("\n", array_slice((array)($r['log'] ?? []), -6));
    if ($r['ok']) j(['ok'=>1,'msg'=>"测试邮件已发送到 $to，请查收（若没看到请检查垃圾邮件）",'log'=>$detail]);
    j(['ok'=>0,'msg'=>$r['msg'],'log'=>$detail]);
  }
  if (get('act') === 'selftest') {
    // 平台级易支付自检：涉及全局配置/最近订单与代付余额，仅平台管理员可用
    if (!is_super()) j(['ok'=>0,'msg'=>'仅平台管理员可用'], 403);
    $out = [];
    $c = pay_config('epay');
    $https = str_starts_with(base_url(), 'https://');
    $out[] = ['回调域名', base_url(), $https ? 1 : 0, $https ? '已用 https，平台可正常回调' : '当前不是 https，部分平台会拒绝回调'];
    $out[] = ['商户号', (string)$c['pid'], $c['pid'] !== '' ? 1 : 0, $c['pid'] !== '' ? '已填写' : '未填写商户号'];
    $out[] = ['商户密钥', $c['key'] !== '' ? '已配置(' . strlen($c['key']) . '位)' : '未配置', $c['key'] !== '' ? 1 : 0, ''];
    $out[] = ['平台公钥', !empty($c['pubkey']) ? '已配置(' . strlen($c['pubkey']) . '位)' : '未配置', !empty($c['pubkey']) ? 1 : 0,
              empty($c['pubkey']) ? '缺失会导致平台回调验签失败、订单永远不发货' : ''];
    // 实时连通性：用最近一单（或占位单）查一次，验证签名与 RSA 验签链路
    $st = db()->prepare('SELECT * FROM orders WHERE pay_method LIKE ? ORDER BY id DESC LIMIT 1');
    $st->execute(['epay_%']); $o = $st->fetch();
    if ($o && !empty($c['enabled'])) {
      $q = ['pid'=>$c['pid'], 'out_trade_no'=>$o['no'], 'timestamp'=>(string)time()];
      $q['sign'] = epay_sign($q, $c['key']); $q['sign_type'] = 'MD5';
      $raw = http_post_raw(rtrim($c['api'],'/') . '/api/pay/query', http_build_query($q), ['Content-Type: application/x-www-form-urlencoded']);
      $r = json_decode($raw, true);
      $connected = is_array($r) && isset($r['code']);
      $out[] = ['网关连通(下单/查单)', $connected ? ('code=' . $r['code']) : '无响应', $connected ? 1 : 0, $connected ? '' : '检查接口地址是否正确'];
      if ($connected && !empty($c['pubkey'])) {
        $vk = !empty($r['sign']) ? epay_verify($r, $c) : null;
        $out[] = ['响应 RSA 验签', $vk === null ? '响应未带签名' : ($vk ? '通过' : '失败'), $vk === null ? 0 : ($vk ? 1 : 0),
                  $vk === false ? '公钥与平台不匹配，回调会被拒' : ''];
      }
      $bal = epay_balance();
      $out[] = ['代付/提现', $bal['ok'] ? ('可用余额 ¥' . money((float)$bal['money'])) : (string)($bal['raw']['msg'] ?? '不可用'), $bal['ok'] ? 1 : 0,
                $bal['ok'] ? '' : '需在易支付商户后台开启「代付」后才能自动提现'];
    }
    j(['ok'=>1,'items'=>$out]);
  }
  if ($_SERVER['REQUEST_METHOD']==='POST' && post('op') === 'passw') {
    csrf_check();
    $a = admin();
    $cur = post('cur_pass'); $new = post('new_pass'); $new2 = post('new_pass2');
    if (!password_verify($cur, $a['pass_hash'])) j(['ok'=>0,'msg'=>'当前密码不正确']);
    if (strlen($new) < 8) j(['ok'=>0,'msg'=>'新密码至少 8 位']);
    if ($new !== $new2) j(['ok'=>0,'msg'=>'两次输入的新密码不一致']);
    // 登录校验读的是 merchants.pass_hash（不是旧 admin 表）
    db()->prepare('UPDATE merchants SET pass_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $a['id']]);
    j(['ok'=>1,'msg'=>'密码已修改，请重新登录']);
  }
  if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    // 平台手续费配置：仅平台管理员可写；0-100，最多两位小数
    $__pfSave = [];
    if (is_super()) {
      if (array_key_exists('platform_fee_pct', $_POST)) {
        $__pfRaw = trim((string)$_POST['platform_fee_pct']);
        if ($__pfRaw === '') $__pfRaw = '0';
        if (!is_numeric($__pfRaw)) j(['ok'=>0,'msg'=>'平台手续费率需为 0-100 的数字']);
        $__pfPct = (float)$__pfRaw;
        if (!is_finite($__pfPct)) j(['ok'=>0,'msg'=>'平台手续费率需为 0-100 的数字']);
        $__pfPct = max(0.0, min(100.0, $__pfPct));
        $__pfSave['platform_fee_pct'] = number_format(round($__pfPct, 2), 2, '.', '');
      }
      if (array_key_exists('platform_fee_side', $_POST)) {
        $__pfSave['platform_fee_side'] = (post('platform_fee_side') === 'shop') ? 'shop' : 'buyer';
      }
    }
    // 平台代收商户：禁止写入任何收款配置字段（平台管理员账号始终保留）
    $__payLocked = function_exists('channels_platform_locked') ? channels_platform_locked() : false;
    // 店铺信息存商户自己的记录（每个商户独立前台）
    $mm = merchant();
    if ($mm) {
      $notifyMail = post('mail_owner_mail');
      if ($notifyMail !== '' && !filter_var($notifyMail, FILTER_VALIDATE_EMAIL)) $notifyMail = $mm['email'];
      if ($notifyMail === '') $notifyMail = $mm['email'];
      // 店名留空则保留原值（避免误清空导致前台无标题）
      $__newName = trim((string)post('shop_name'));
      if ($__newName === '') $__newName = (string)($mm['shop_name'] ?: $mm['username']);
      db()->prepare('UPDATE merchants SET shop_name=?, logo=?, notice=?, email=? WHERE id=?')
        ->execute([$__newName, post('shop_logo'), post('shop_notice'), $notifyMail, $mm['id']]);
    }
    foreach (['shop_footer','shop_contact','shop_wechat','shop_qqgroup','shop_email','buy_tips','shop_anns','index_title','query_open'] as $k)
      if (isset($_POST[$k])) mset_setting($k, post($k));
    if (isset($__pfSave['platform_fee_pct'])) set_setting('platform_fee_pct', $__pfSave['platform_fee_pct']);
    if (isset($__pfSave['platform_fee_side'])) set_setting('platform_fee_side', $__pfSave['platform_fee_side']);
    // 支付配置（敏感字段留空 = 保持原值，避免误清空）；平台代收商户跳过
    if (!$__payLocked) {
    $old_epay = mpay_config('epay');
    $keep = function($new, $old) { return ($new === '' && $old !== '') ? $old : $new; };
    mset_setting('pay_epay', json_encode([
      'enabled'=>(int)post('epay_enabled',0), 'api'=>post('epay_api'), 'pid'=>post('epay_pid'),
      'key'=>$keep(post('epay_key'), (string)($old_epay['key'] ?? '')),
      'pubkey'=>$keep(trim((string)($_POST['epay_pubkey'] ?? '')), (string)($old_epay['pubkey'] ?? '')),
      'use_alipay'=>(int)post('epay_use_alipay',0), 'use_wxpay'=>(int)post('epay_use_wxpay',0),
      'fee_alipay'=>post('epay_fee_alipay',0), 'fee_wxpay'=>post('epay_fee_wxpay',0),
    ]));
    }
    // 邮件通知配置：仅平台管理员可改（所有商户共用平台发信通道）
    $old_mail = mail_cfg();
    $keepm = function($new, $old) { return ($new === '' && $old !== '') ? $old : $new; };
    $mUser = post('mail_user');
    if (is_super()) set_setting('mail_cfg', json_encode([
      'enabled'=>(int)post('mail_enabled',0), 'preset'=>post('mail_preset','custom') ?: 'custom',
      'host'=>post('mail_host'), 'port'=>(string)(post('mail_port','465') ?: '465'),
      'secure'=>in_array(post('mail_secure','ssl'), ['ssl','tls','none'], true) ? post('mail_secure','ssl') : 'ssl',
      'auth'=>(int)post('mail_auth',1),
      'user'=>$mUser, 'pass'=>$keepm((string)($_POST['mail_pass'] ?? ''), (string)$old_mail['pass']),
      'from'=>post('mail_from') ?: $mUser, 'from_name'=>post('mail_from_name'),
      'reply_to'=>post('mail_reply_to'), 'timeout'=>(string)(post('mail_timeout','20') ?: '20'),
      'notify_to'=>(int)post('mail_notify_to',1), 'notify_owner'=>(int)post('mail_notify_owner',1),
      'owner_mail'=>post('mail_owner_mail') ?: $mUser,
    ], JSON_UNESCAPED_UNICODE));
    // 空值回填必须读取「当前商户自己的」Alipay/WeChat 配置，不能回退到平台全局配置
    if (!$__payLocked) {
    $old_al = mpay_config('alipay');
    mset_setting('pay_alipay', json_encode([
      'enabled'=>(int)post('alipay_enabled',0), 'app_id'=>post('alipay_app_id'),
      'private_key'=>$keep(trim((string)($_POST['alipay_private_key']??'')), (string)($old_al['private_key'] ?? '')),
      'public_key'=>$keep(trim((string)($_POST['alipay_public_key']??'')), (string)($old_al['public_key'] ?? '')),
      'mode'=>post('alipay_mode','qrpay'), 'fee'=>post('alipay_fee',0),
    ]));
    $old_wx = mpay_config('wechat');
    mset_setting('pay_wechat', json_encode([
      'enabled'=>(int)post('wechat_enabled',0), 'appid'=>post('wechat_appid'), 'mch_id'=>post('wechat_mch_id'),
      'api_key'=>$keep(post('wechat_api_key'), (string)($old_wx['api_key'] ?? '')), 'fee'=>post('wechat_fee',0),
    ]));
    // 线下转账：必须按商户独立存储，否则一个商户填了所有商户共用
    mset_setting('pay_offline', json_encode([
      'enabled'=>(int)post('offline_enabled',0), 'account_name'=>post('offline_name'), 'account_no'=>post('offline_no'),
      'bank'=>post('offline_bank'), 'tip'=>post('offline_tip'),
    ]));
    }
    admin_msg(['ok'=>1,'msg'=>'设置已保存']);
  }
  $s = [];
  $mm = merchant() ?: [];
  foreach (['shop_footer','shop_contact','shop_wechat','shop_qqgroup','shop_email','buy_tips','shop_anns','index_title','query_open','pay_epay','pay_alipay','pay_wechat','pay_offline'] as $k)
    $s[$k] = msetting($k, '');
  /* 表单回填：只有平台主站才用全局默认值，普通商户为空就是空
     否则商户保存时会把自己没设的项写成平台的值 */
  $__isMain = (int)($mm['is_admin'] ?? 0) === 1;
  $s['shop_name']   = (string)(($mm['shop_name'] ?? '') !== '' ? $mm['shop_name'] : ($__isMain ? setting('shop_name', '梦璃发卡网') : ''));
  $s['shop_logo']   = (string)(($mm['logo'] ?? '') !== '' ? $mm['logo'] : ($__isMain ? setting('shop_logo', '') : ''));
  $s['shop_notice'] = (string)(($mm['notice'] ?? '') !== '' ? $mm['notice'] : ($__isMain ? setting('shop_notice', '') : ''));
  view('admin_settings', compact('s', 'mm'));
}

function admin_upload() {
  csrf_check();
  if (empty($_FILES['file'])) j(['ok'=>0, 'msg'=>'未选择文件']);
  $f = $_FILES['file'];
  if (!empty($f['error']) && $f['error'] !== UPLOAD_ERR_OK) {
    $map = [
      UPLOAD_ERR_INI_SIZE => '文件超过服务器限制（php.ini upload_max_filesize）',
      UPLOAD_ERR_FORM_SIZE => '文件超过表单限制',
      UPLOAD_ERR_PARTIAL => '文件只上传了一部分，请重试',
      UPLOAD_ERR_NO_FILE => '未选择文件',
      UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时目录',
      UPLOAD_ERR_CANT_WRITE => '服务器写入磁盘失败',
      UPLOAD_ERR_EXTENSION => '被 PHP 扩展拦截',
    ];
    j(['ok'=>0, 'msg'=>$map[$f['error']] ?? ('上传失败（错误码 ' . $f['error'] . '）')]);
  }
  if ($f['size'] <= 0) j(['ok'=>0, 'msg'=>'文件为空']);
  if ($f['size'] > 8*1024*1024) j(['ok'=>0, 'msg'=>'图片不能超过 8MB']);

  // 以真实图像内容判断类型，而不是只看扩展名
  $info = @getimagesize($f['tmp_name']);
  if (!$info) j(['ok'=>0, 'msg'=>'这不是有效的图片文件']);
  $mime = $info['mime'] ?? '';
  $allow = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/gif'=>'gif', 'image/webp'=>'webp', 'image/svg+xml'=>'svg'];
  if (!isset($allow[$mime])) j(['ok'=>0, 'msg'=>'只支持 JPG / PNG / GIF / WEBP 图片']);
  $ext = $allow[$mime];

  $dir = FK_APP . '/data/uploads';
  if (!is_dir($dir)) @mkdir($dir, 0755, true);
  if (!is_writable($dir)) j(['ok'=>0, 'msg'=>'上传目录不可写，请检查权限']);
  $name = date('Ymd') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
  if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) j(['ok'=>0, 'msg'=>'保存失败，请检查目录权限']);

  $w = (int)($info[0] ?? 0); $h = (int)($info[1] ?? 0);
  j(['ok'=>1, 'url'=>'/uploads/'.$name, 'w'=>$w, 'h'=>$h, 'size'=>$f['size'], 'kb'=>round($f['size']/1024, 1)]);
}


/* 浏览器环境诊断：把客户端能力实测结果回传，便于定位「按钮点不动」 */
function admin_diag() {
  // 超管使用全站诊断键；普通商户的诊断数据按商户隔离存储，避免互相看到 IP/UA/诊断内容
  $__diagSuper = is_super();
  $__diagKey = $__diagSuper ? 'diag_last' : ('diag_last_' . (int)(merchant()['id'] ?? 0));
  if (get('act') === 'isolation' ) {
    // 数据隔离自检会读取全站计数/孤儿数据：仅平台管理员可用
    if (!$__diagSuper) j(['ok'=>0,'msg'=>'仅平台管理员可用'], 403);
    // 数据隔离自检：检查当前商户能看到的数据是否都属于自己的
    $m = merchant();
    $mid = (int)($m['id'] ?? 0);
    $super = $__diagSuper;
    $rows = [];
    $tables = [
      'products'  => '商品',
      'cards'     => '卡密',
      'orders'    => '订单',
      'categories'=> '分类',
      'coupons'   => '优惠券',
    ];
    $allOk = true;
    foreach ($tables as $t => $label) {
      $total = (int)db()->query("SELECT COUNT(*) c FROM `$t`")->fetch()['c'];
      if ($super) {
        $mine = $total; $leak = 0;
      } else {
        $q = db()->prepare("SELECT COUNT(*) c FROM `$t` WHERE merchant_id=?"); $q->execute([$mid]);
        $mine = (int)$q->fetch()['c'];
        // 检查是否有 merchant_id 为 0 或不存在的孤儿数据（可能被误看到）
        $q2 = db()->query("SELECT COUNT(*) c FROM `$t` WHERE merchant_id=0 OR merchant_id NOT IN (SELECT id FROM merchants)");
        $leak = (int)$q2->fetch()['c'];
      }
      $ok = ($leak === 0);
      if (!$ok) $allOk = false;
      $rows[] = ['label'=>$label, 'total'=>$total, 'mine'=>$mine, 'orphan'=>$leak, 'ok'=>$ok];
    }
    // 外键一致性（资金安全核心检查）
    $badCards = (int)db()->query("SELECT COUNT(*) c FROM cards c JOIN products p ON p.id=c.product_id WHERE c.merchant_id<>p.merchant_id")->fetch()['c'];
    $badOrders = (int)db()->query("SELECT COUNT(*) c FROM orders o JOIN order_items oi ON oi.order_id=o.id JOIN products p ON p.id=oi.product_id WHERE o.merchant_id<>p.merchant_id")->fetch()['c'];
    // 孤儿卡密（merchant_id=0 或不存在）
    $orphanCards = (int)db()->query("SELECT COUNT(*) c FROM cards WHERE merchant_id=0 OR merchant_id NOT IN (SELECT id FROM merchants)")->fetch()['c'];
    // 已付款但卡密张数不足的订单
    $shortOrders = (int)db()->query("SELECT COUNT(*) c FROM orders o
      WHERE o.status=1")->fetch()['c'];
    // 配置了通道但通道为空的商户（可能误删）
    $noChan = 0;
    foreach (db()->query("SELECT id FROM merchants WHERE status=1 AND is_admin=0")->fetchAll() as $mm) {
      if (!channels_all((int)$mm['id'])) $noChan++;
    }
    j(['ok'=>1, 'rows'=>$rows,
       'all_ok'=>$allOk && $badCards===0 && $badOrders===0 && $orphanCards===0,
       'bad_cards'=>$badCards, 'bad_orders'=>$badOrders,
       'orphan_cards'=>$orphanCards, 'short_orders'=>$shortOrders, 'merchants_no_channel'=>$noChan,
       'super'=>$super, 'mid'=>$mid]);
  }
  if (get('act') === 'report' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $raw = (string)($_POST['data'] ?? '');
    $d = json_decode($raw, true);
    $rec = [
      'time' => date('c'),
      'ua' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300),
      'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
      'items' => is_array($d) ? $d : ['raw' => mb_substr($raw, 0, 800)],
    ];
    set_setting($__diagKey, json_encode($rec, JSON_UNESCAPED_UNICODE));
    j(['ok'=>1,'msg'=>'已回传','saved'=>true]);
  }
  $last = json_decode((string)setting($__diagKey, ''), true);
  view('admin_diag', ['last'=>$last]);
}


/* 回收站：把「删除留档」的内容一键还原 */
function admin_trash() {
  // 留档列表包含全站商户的删除记录/卡密片段，整页仅平台管理员可访问
  if (!is_super()) { http_response_code(403); echo '无权限'; exit; }
  $act = get('act');
  if ($act === 'restore' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id');
    $st = db()->prepare('SELECT * FROM deleted_log WHERE id=?'); $st->execute([$id]); $r = $st->fetch();
    if (!$r) admin_msg(['ok'=>0,'msg'=>'记录不存在']);
    // 归属校验：普通商户只能恢复自己的留档
    if (!is_super()) {
      $d0 = json_decode((string)$r['data'], true) ?: [];
      $owner = (int)($d0['product']['merchant_id'] ?? $d0['merchant_id'] ?? $d0['product_id'] ?? 0);
      // 卡密/分类/优惠券：从数据里推断
      if (!empty($d0['merchant_id'])) $owner = (int)$d0['merchant_id'];
      elseif (!empty($d0['product']['merchant_id'])) $owner = (int)$d0['product']['merchant_id'];
      else {
        // 通过 ref_id 反查
        if ($r['kind'] === 'card' && !empty($d0['product_id'])) {
          $q = db()->prepare('SELECT merchant_id FROM products WHERE id=?'); $q->execute([(int)$d0['product_id']]);
          $owner = (int)($q->fetch()['merchant_id'] ?? 0);
        } elseif ($r['kind'] === 'product') {
          $owner = (int)($d0['product']['merchant_id'] ?? 0);
        } elseif ($r['kind'] === 'category' || $r['kind'] === 'coupon') {
          $owner = (int)($d0['merchant_id'] ?? 0);
        } elseif ($r['kind'] === 'card_clear') {
          $owner = (int)($d0['merchant_id'] ?? 0);
        }
      }
      if ($owner !== (int)(merchant()['id'] ?? 0)) admin_msg(['ok'=>0,'msg'=>'无权恢复该记录']);
    }
    $d = json_decode($r['data'], true) ?: [];
    $n = 0;
    try {
      if ($r['kind'] === 'product' && !empty($d['product'])) {
        $p = $d['product'];
        db()->prepare('INSERT INTO products(id,merchant_id,title,subtitle,image,price,orig_price,delivery_type,template_text,delivery_text,fee_mode,limit_total,limit_daily,contact_type,need_query_pw,status,cat_id,sort,created_at)
          VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
          ON DUPLICATE KEY UPDATE title=VALUES(title),status=VALUES(status),price=VALUES(price)')
          ->execute([$p['id'],(int)($p['merchant_id'] ?? 0),$p['title'],$p['subtitle'] ?? '',$p['image'] ?? '',$p['price'],$p['orig_price'] ?? 0,
            $p['delivery_type'] ?? 'card',$p['template_text'] ?? '',$p['delivery_text'] ?? '',$p['fee_mode'] ?? 'buyer',
            $p['limit_total'] ?? 0,$p['limit_daily'] ?? 0,$p['contact_type'] ?? 'none',$p['need_query_pw'] ?? 0,
            $p['status'] ?? 1,$p['cat_id'] ?? 0,$p['sort'] ?? 0,$p['created_at'] ?? date('Y-m-d H:i:s')]);
        $n++;
        $ic = db()->prepare('INSERT IGNORE INTO cards(merchant_id,id,product_id,content,status,order_id,created_at) VALUES(?,?,?,?,?,?,?)');
        $__pcMid = (int)($p['merchant_id'] ?? 0);
        foreach (($d['cards'] ?? []) as $c) {
          // 关键：必须写入 merchant_id，否则恢复后成孤儿数据（会串台可见）
          $ic->execute([$__pcMid ?: (int)($c['merchant_id'] ?? 0), $c['id'],$c['product_id'],$c['content'],$c['status'],$c['order_id'] ?? 0,$c['created_at'] ?? date('Y-m-d H:i:s')]);
          $n++;
        }
      } elseif ($r['kind'] === 'card' && !empty($d['content'])) {
        // 归属：留档里没有就从所属商品反查
        $__cMid = (int)($d['merchant_id'] ?? 0);
        if ($__cMid <= 0 && !empty($d['product_id'])) {
          $__q = db()->prepare('SELECT merchant_id FROM products WHERE id=?');
          $__q->execute([(int)$d['product_id']]);
          $__cMid = (int)($__q->fetch()['merchant_id'] ?? 0);
        }
        db()->prepare('INSERT IGNORE INTO cards(merchant_id,id,product_id,content,status,order_id,created_at) VALUES(?,?,?,?,?,?,?)')
          ->execute([$__cMid,$d['id'],$d['product_id'],$d['content'],$d['status'] ?? 0,$d['order_id'] ?? 0,$d['created_at'] ?? date('Y-m-d H:i:s')]);
        $n++;
      } elseif ($r['kind'] === 'card_clear' && !empty($d['cards'])) {
        $ic = db()->prepare('INSERT IGNORE INTO cards(merchant_id,id,product_id,content,status,order_id,created_at) VALUES(?,?,?,?,?,?,?)');
        $__clMid = (int)($d['merchant_id'] ?? 0);
        if ($__clMid <= 0 && !empty($d['product_id'])) {
          $__q2 = db()->prepare('SELECT merchant_id FROM products WHERE id=?');
          $__q2->execute([(int)$d['product_id']]);
          $__clMid = (int)($__q2->fetch()['merchant_id'] ?? 0);
        }
        foreach ($d['cards'] as $c) {
          $ic->execute([$__clMid ?: (int)($c['merchant_id'] ?? 0),$c['id'],$c['product_id'],$c['content'],$c['status'],$c['order_id'] ?? 0,$c['created_at'] ?? date('Y-m-d H:i:s')]);
          $n++;
        }
      } elseif ($r['kind'] === 'category' && !empty($d['name'])) {
        db()->prepare('INSERT INTO categories(id,merchant_id,name,sort,hidden) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name)')
          ->execute([$d['id'],(int)($d['merchant_id'] ?? 0),$d['name'],$d['sort'] ?? 0,$d['hidden'] ?? 0]);
        $n++;
      } elseif ($r['kind'] === 'coupon' && !empty($d['code'])) {
        db()->prepare('INSERT INTO coupons(id,merchant_id,code,type,value,min_amount,stock,used,expires_at,enabled) VALUES(?,?,?,?,?,?,?,?,?,?)
          ON DUPLICATE KEY UPDATE code=VALUES(code)')
          ->execute([$d['id'],(int)($d['merchant_id'] ?? 0),$d['code'],$d['type'],$d['value'],$d['min_amount'],$d['stock'],$d['used'],$d['expires_at'],$d['enabled']]);
        $n++;
      }
    } catch (Throwable $e) {
      admin_msg(['ok'=>0,'msg'=>'恢复失败：' . $e->getMessage()]);
    }
    if ($n === 0) admin_msg(['ok'=>0,'msg'=>'该记录没有可恢复的内容']);
    db()->prepare('DELETE FROM deleted_log WHERE id=?')->execute([$id]);
    admin_msg(['ok'=>1,'msg'=>"已恢复 {$n} 条数据，请到对应页面查看"]);
  }
  if ($act === 'purge' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_super()) admin_msg(['ok'=>0,'msg'=>'只有平台方可清空留档']);
    db()->prepare('DELETE FROM deleted_log WHERE id=?')->execute([(int)post('id')]);
    admin_msg(['ok'=>1,'msg'=>'已彻底删除该留档']);
  }
  if ($act === 'purge_all' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_super()) admin_msg(['ok'=>0,'msg'=>'只有平台方可清空留档']);
    db()->query('DELETE FROM deleted_log');
    admin_msg(['ok'=>1,'msg'=>'留档已清空']);
  }
  $list = db()->query('SELECT * FROM deleted_log ORDER BY id DESC LIMIT 200')->fetchAll();
  $items = [];
  foreach ($list as $r) {
    $d = json_decode($r['data'], true) ?: [];
    $label = '';
    if ($r['kind'] === 'product') $label = (string)($d['product']['title'] ?? '') . '（含卡密 ' . count($d['cards'] ?? []) . ' 张）';
    elseif ($r['kind'] === 'card') $label = mb_substr((string)($d['content'] ?? ''), 0, 40);
    elseif ($r['kind'] === 'card_clear') $label = '批量清空 ' . count($d['cards'] ?? []) . ' 张未售卡密';
    elseif ($r['kind'] === 'category') $label = (string)($d['name'] ?? '');
    elseif ($r['kind'] === 'coupon') $label = (string)($d['code'] ?? '');
    $items[] = ['id'=>$r['id'],'kind'=>$r['kind'],'ref_id'=>$r['ref_id'],'label'=>$label,
                'by'=>$r['by_admin'],'at'=>$r['created_at']];
  }
  view('admin_trash', ['items'=>$items]);
}


/* ===== 平台管理员：商户管理 ===== */
function admin_merchants() {
  if (!is_super()) { http_response_code(403); echo '无权限'; exit; }
  $act = get('act');

  /* 切换收款方式：仅平台管理员；平台管理员自身账号不可被切换为平台代收 */
  if ($act === 'paymode' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_super()) admin_msg(['ok'=>0,'msg'=>'仅平台管理员可以修改商户收款方式']);
    $id = (int)post('id');
    $mode = post('mode');
    if (!in_array($mode, ['merchant', 'platform'], true)) admin_msg(['ok'=>0,'msg'=>'收款方式不正确']);
    if ($id <= 0) admin_msg(['ok'=>0,'msg'=>'商户不存在']);
    $st = db()->prepare('SELECT id, is_admin, username FROM merchants WHERE id=?');
    $st->execute([$id]); $row = $st->fetch();
    if (!$row) admin_msg(['ok'=>0,'msg'=>'商户不存在']);
    if ((int)$row['is_admin'] === 1) {
      admin_msg(['ok'=>0,'msg'=>'平台管理员账号不能切换为平台代收；平台管理员始终自行配置收款']);
    }
    if ($id === (int)(merchant()['id'] ?? 0)) admin_msg(['ok'=>0,'msg'=>'不能修改自己的收款方式']);
    db()->prepare('UPDATE merchants SET pay_mode=? WHERE id=? AND is_admin=0')->execute([$mode, $id]);
    admin_msg(['ok'=>1,'msg'=> $mode === 'platform'
      ? '已切换为平台代收：该商户使用平台管理员收款通道，按平台手续费结算，且不能自行修改支付配置。'
      : '已恢复商户自收：该商户可自行配置收款通道；历史平台代收订单与余额不受影响。']);
  }

  if ($act === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id');
    $me = (int)(merchant()['id'] ?? 0);
    if ($id === $me) admin_msg(['ok'=>0,'msg'=>'不能停用自己']);
    $st = db()->prepare('SELECT status, is_admin FROM merchants WHERE id=?'); $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) admin_msg(['ok'=>0,'msg'=>'商户不存在']);
    // 平台管理员账号是平台收款通道的所有者；停用后平台代收订单将无法使用其收款配置
    if ((int)($row['is_admin'] ?? 0) === 1) admin_msg(['ok'=>0,'msg'=>'平台管理员账号不能停用（平台代收依赖该账号的收款配置）']);
    $new = ((int)$row['status'] === 1) ? 0 : 1;
    db()->prepare('UPDATE merchants SET status=? WHERE id=?')->execute([$new, $id]);
    admin_msg(['ok'=>1,'msg'=>$new ? '已启用该商户' : '已停用该商户（其店铺与后台将无法访问）']);
  }

  if ($act === 'resetpw' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id'); $pw = post('newpw');
    if (strlen($pw) < 8) admin_msg(['ok'=>0,'msg'=>'新密码至少 8 位']);
    db()->prepare('UPDATE merchants SET pass_hash=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
    admin_msg(['ok'=>1,'msg'=>'密码已重置']);
  }

  if ($act === 'del' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id');
    if ($id === (int)(merchant()['id'] ?? 0)) admin_msg(['ok'=>0,'msg'=>'不能删除自己']);
    $st = db()->prepare('SELECT is_admin FROM merchants WHERE id=?'); $st->execute([$id]);
    $mrow = $st->fetch();
    if (!$mrow) admin_msg(['ok'=>0,'msg'=>'商户不存在']);
    if ((int)($mrow['is_admin'] ?? 0) === 1) admin_msg(['ok'=>0,'msg'=>'平台管理员账号不能删除（平台代收依赖该账号的收款配置）']);
    $np = (int)(function () use ($id) {
      $st = db()->prepare('SELECT COUNT(*) c FROM products WHERE merchant_id=?'); $st->execute([$id]);
      return $st->fetch()['c'];
    })();
    if ($np > 0) admin_msg(['ok'=>0,'msg'=>"该商户还有 {$np} 个商品，先让其自行清空或确认后改用「停用」"]);
    db()->prepare('DELETE FROM categories WHERE merchant_id=?')->execute([$id]);
    db()->prepare('DELETE FROM merchants WHERE id=?')->execute([$id]);
    admin_msg(['ok'=>1,'msg'=>'商户已删除']);
  }

  if ($act === 'apps' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = post('on') === '1' ? '1' : '0';
    set_setting('reg_open', $v);
    admin_msg(['ok'=>1,'msg'=>$v === '1' ? '已开放注册' : '已关闭注册']);
  }

  // 搜索：支持账号 / 邮箱 / 店铺名
  $kw = trim((string)get('q'));
  $where = '';
  $args = [];
  if ($kw !== '') {
    $like = '%' . $kw . '%';
    $where = 'WHERE m.username LIKE ? OR m.email LIKE ? OR m.shop_name LIKE ?';
    $args = [$like, $like, $like];
  }

  // 商户列表 + 各自统计
  $st = db()->prepare("SELECT m.*,
      (SELECT COUNT(*) FROM products p WHERE p.merchant_id=m.id) prods,
      (SELECT COUNT(*) FROM orders o WHERE o.merchant_id=m.id AND o.status=2) sold,
      (SELECT IFNULL(SUM(o.amount),0) FROM orders o WHERE o.merchant_id=m.id AND o.status=2) gmv,
      (SELECT COUNT(*) FROM cards c WHERE c.merchant_id=m.id AND c.status=0) stock
    FROM merchants m $where ORDER BY m.is_admin DESC, m.id ASC");
  $st->execute($args);
  $rows = $st->fetchAll();

  $sum = db()->query("SELECT
      (SELECT COUNT(*) FROM merchants) m,
      (SELECT COUNT(*) FROM merchants WHERE status=1) m_on,
      (SELECT COUNT(*) FROM products) p,
      (SELECT COUNT(*) FROM orders WHERE status=2) o,
      (SELECT IFNULL(SUM(amount),0) FROM orders WHERE status=2) gmv")->fetch();

  view('admin_merchants', ['rows'=>$rows, 'sum'=>$sum, 'regOpen'=>setting('reg_open','1')==='1', 'kw'=>$kw]);
}


/* ===== 平台公告管理（仅超管） ===== */
function admin_announce() {
  $act = get('act');
  $super = is_super();
  $me = (int)(merchant()['id'] ?? 0);

  /* 商户只能看平台公告（只读）。自己的店铺公告在「支付与店铺」里发布。 */
  if (!$super) {
    $st = db()->prepare("SELECT a.*, 1 AS `readcnt`, 1 AS `totalcnt`
      FROM announcements a
      WHERE a.merchant_id=0 AND a.enabled=1 AND a.audience IN ('all','merchants')
      ORDER BY a.id DESC");
    $st->execute();
    $list = $st->fetchAll();
    view('admin_announce_readonly', ['list' => $list]);
    return;
  }

  if ($act === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id');
    $title = post('title');
    $body = (string)($_POST['body'] ?? '');
    $level = in_array(post('level'), ['info','warn','danger'], true) ? post('level') : 'info';
    $aud = in_array(post('audience'), ['all','merchants','super'], true) ? post('audience') : 'merchants';
    $sec = max(0, min(60, (int)post('force_sec', 2)));
    $en = (int)post('enabled', 1) ? 1 : 0;
    if ($title === '') admin_msg(['ok'=>0,'msg'=>'请填写公告标题']);
    if (trim(strip_tags($body)) === '') admin_msg(['ok'=>0,'msg'=>'请填写公告正文']);

    if ($id) {
      // 越权保护：商户只能改自己的
      $chk = db()->prepare('SELECT merchant_id FROM announcements WHERE id=?'); $chk->execute([$id]);
      $own = (int)($chk->fetch()['merchant_id'] ?? -1);
      if (!$super && $own !== $me) admin_msg(['ok'=>0,'msg'=>'无权修改该公告']);
      db()->prepare('UPDATE announcements SET title=?,body=?,level=?,force_sec=?,audience=?,enabled=? WHERE id=?')
        ->execute([$title,$body,$level,$sec,$aud,$en,$id]);
      if (post('re_read') === '1') db()->prepare('DELETE FROM ann_reads WHERE ann_id=?')->execute([$id]);
      admin_msg(['ok'=>1,'msg'=>'公告已更新']);
    } else {
      // 商户只能发给自己；超管只能发平台公告
      $ownerMid = $super ? 0 : $me;
      if (!$super) $aud = 'merchants';
      db()->prepare('INSERT INTO announcements(merchant_id,title,body,level,force_sec,audience,enabled) VALUES(?,?,?,?,?,?,?)')
        ->execute([$ownerMid,$title,$body,$level,$sec,$aud,$en]);
      admin_msg(['ok'=>1,'msg'=>$super ? '平台公告已发布，所有商户进入后台都会看到' : '已发布，你下次进后台会看到']);
    }
  }

  $canEdit = function (int $id) use ($super, $me): bool {
    if ($super) return true;
    $chk = db()->prepare('SELECT merchant_id FROM announcements WHERE id=?'); $chk->execute([$id]);
    return (int)($chk->fetch()['merchant_id'] ?? -1) === $me;
  };

  if ($act === 'del' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id');
    if (!$canEdit($id)) admin_msg(['ok'=>0,'msg'=>'无权删除该公告']);
    db()->prepare('DELETE FROM ann_reads WHERE ann_id=?')->execute([$id]);
    db()->prepare('DELETE FROM announcements WHERE id=?')->execute([$id]);
    admin_msg(['ok'=>1,'msg'=>'公告已删除']);
  }

  if ($act === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id');
    if (!$canEdit($id)) admin_msg(['ok'=>0,'msg'=>'无权修改该公告']);
    db()->prepare('UPDATE announcements SET enabled = 1 - enabled WHERE id=?')->execute([$id]);
    admin_msg(['ok'=>1,'msg'=>'状态已切换']);
  }

  if ($act === 'reset' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id');
    if (!$canEdit($id)) admin_msg(['ok'=>0,'msg'=>'无权操作该公告']);
    db()->prepare('DELETE FROM ann_reads WHERE ann_id=?')->execute([$id]);
    admin_msg(['ok'=>1,'msg'=>'已清空已读记录，所有人需重新阅读']);
  }

  if ($super) {
    $list = db()->query("SELECT a.*, m.shop_name AS owner_name,
        (SELECT COUNT(*) FROM ann_reads r WHERE r.ann_id=a.id) AS `readcnt`,
        (SELECT COUNT(*) FROM merchants WHERE status=1) AS `totalcnt`
      FROM announcements a LEFT JOIN merchants m ON m.id=a.merchant_id
      ORDER BY (a.merchant_id=0) DESC, a.id DESC")->fetchAll();
  } else {
    $st = db()->prepare("SELECT a.*, m.shop_name AS owner_name,
        (SELECT COUNT(*) FROM ann_reads r WHERE r.ann_id=a.id) AS `readcnt`,
        1 AS `totalcnt`
      FROM announcements a LEFT JOIN merchants m ON m.id=a.merchant_id
      WHERE a.merchant_id=0 OR a.merchant_id=?
      ORDER BY (a.merchant_id=0) DESC, a.id DESC");
    $st->execute([$me]);
    $list = $st->fetchAll();
  }
  $pendingForMe = count(anns_pending());
  view('admin_announce', ['list'=>$list, 'pendingForMe'=>$pendingForMe, 'super'=>$super]);
}


/* ===== 登录记录 ===== */
function admin_logs() {
  login_logs_table();
  $super = is_super();
  $mid = (int)(merchant()['id'] ?? 0);
  $page = max(1, (int)get('page', 1));
  $size = 40;
  $off = ($page - 1) * $size;

  $where = $super ? '1=1' : 'merchant_id=?';
  $args = $super ? [] : [$mid];

  // 只看失败的
  if (get('only_fail') === '1') $where .= ' AND ok=0';
  if ($kw = get('kw')) { $where .= ' AND (ip LIKE ? OR username LIKE ? OR ip_region LIKE ?)'; $args = array_merge($args, ["%$kw%", "%$kw%", "%$kw%"]); }

  $st = db()->prepare("SELECT SQL_CALC_FOUND_ROWS * FROM login_logs WHERE $where ORDER BY id DESC LIMIT $size OFFSET $off");
  $st->execute($args);
  $rows = $st->fetchAll();
  $total = (int)db()->query('SELECT FOUND_ROWS() c')->fetch()['c'];

  // 统计
  $sw = $super ? '1=1' : 'merchant_id=' . $mid;
  $stat = db()->query("SELECT
      COUNT(*) total,
      SUM(ok=1) okc,
      SUM(ok=0) failc,
      COUNT(DISTINCT ip) ips
    FROM login_logs WHERE $sw")->fetch();

  // 聚合：常用 IP 与常在地
  $topIP = db()->query("SELECT ip, MAX(ip_region) ip_region, COUNT(*) c, MAX(created_at) last
    FROM login_logs WHERE $sw AND ok=1 GROUP BY ip ORDER BY c DESC LIMIT 6")->fetchAll();

  view('admin_logs', compact('rows','page','size','total','stat','topIP','super','mid'));
}


/* ===== 扩展中心 ===== */
function admin_extend() {
  $act = get('act');

  /* 音乐：保存 */
  if ($act === 'music_save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $c = music_cfg();
    $c['enabled']    = (int)!empty($_POST['enabled']);
    $m = post('mode');
    $c['mode']       = in_array($m, ['gem','fixed','custom'], true) ? $m : 'gem';
    $c['track']      = post('track');
    $c['song_id']    = preg_replace('/\D/', '', post('song_id'));
    $c['title']      = post('title');
    $c['artist']     = post('artist');
    $c['volume']     = max(0, min(100, (int)post('volume', 45)));
    $c['autoplay']   = (int)!empty($_POST['autoplay']);
    $c['loop']       = (int)!empty($_POST['loop']);
    $c['show_float'] = (int)!empty($_POST['show_float']);
    $c['scene']      = post('scene') === 'all' ? 'all' : 'shop';

    // 自定义曲目列表
    $custom = json_decode((string)($_POST['custom'] ?? '[]'), true);
    $c['custom'] = [];
    if (is_array($custom)) {
      foreach ($custom as $t) {
        if (empty($t['u'])) continue;
        $c['custom'][] = [
          't' => mb_substr(trim((string)($t['t'] ?? '')), 0, 60),
          'a' => mb_substr(trim((string)($t['a'] ?? '')), 0, 40),
          'u' => trim((string)$t['u']),
        ];
        if (count($c['custom']) >= 20) break;
      }
    }
    // 固定播放：允许两种来源 —— ① 在线选歌（有 song_id）② 上传/填写文件（有 track）
    if ($c['mode'] === 'fixed') {
      $hasOnline = ($c['song_id'] !== '');
      $hasFile   = ($c['track'] !== '');
      if (!$hasOnline && !$hasFile) {
        admin_msg(['ok'=>0,'msg'=>'固定播放需要：在线选一首歌，或上传/填写音乐文件地址']);
      }
      // 在线选歌且未填文件 → 清空 track，由服务端实时解析音频地址
      if ($hasOnline && !$hasFile) {
        $c['track'] = '';
      }
    }
    music_save($c);
    admin_msg(['ok'=>1,'msg'=>'音乐设置已保存']);
  }

  /* 音乐：上传音频 */
  if ($act === 'music_upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (empty($_FILES['file'])) j(['ok'=>0,'msg'=>'未选择文件']);
    $f = $_FILES['file'];
    if (!empty($f['error']) && $f['error'] !== UPLOAD_ERR_OK) j(['ok'=>0,'msg'=>'上传失败（错误码 '.$f['error'].'）']);
    if ($f['size'] > 20*1024*1024) j(['ok'=>0,'msg'=>'音频不能超过 20MB']);
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['mp3','m4a','ogg','wav','flac','aac'], true)) {
      j(['ok'=>0,'msg'=>'只支持 MP3 / M4A / OGG / WAV / FLAC / AAC']);
    }
    $dir = FK_APP . '/data/music';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (!is_writable($dir)) j(['ok'=>0,'msg'=>'音乐目录不可写']);
    $name = date('Ymd') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) j(['ok'=>0,'msg'=>'保存失败']);
    j(['ok'=>1, 'url'=>'/music/' . $name, 'kb'=>round($f['size']/1024,1)]);
  }

  /* 其它扩展：保存 */
  if ($act === 'ext_save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $c = ext_cfg();
    $c['marquee_enabled'] = (int)!empty($_POST['marquee_enabled']);
    $c['marquee_text'] = mb_substr(trim((string)($_POST['marquee_text'] ?? '')), 0, 300);
    $c['marquee_speed'] = max(8, min(60, (int)post('marquee_speed', 22)));
    $c['marquee_color'] = preg_match('/^#[0-9a-fA-F]{6}$/', post('marquee_color')) ? post('marquee_color') : '#6d5efc';
    $c['cd_enabled'] = (int)!empty($_POST['cd_enabled']);
    $c['cd_title'] = mb_substr(trim((string)($_POST['cd_title'] ?? '')), 0, 40);
    $c['cd_end'] = trim((string)($_POST['cd_end'] ?? ''));
    $c['cd_color'] = preg_match('/^#[0-9a-fA-F]{6}$/', post('cd_color')) ? post('cd_color') : '#f04438';
    // 开店推广
    $c['open_banner'] = (int)!empty($_POST['open_banner']);
    $c['open_nav']    = (int)!empty($_POST['open_nav']);
    $c['open_banner_tx']  = mb_substr(trim((string)($_POST['open_banner_tx'] ?? '')), 0, 40);
    $c['open_banner_sub'] = mb_substr(trim((string)($_POST['open_banner_sub'] ?? '')), 0, 100);
    $c['kf_enabled'] = (int)!empty($_POST['kf_enabled']);
    $c['kf_text'] = mb_substr(trim((string)($_POST['kf_text'] ?? '')), 0, 20) ?: '联系商家';
    // 联系商家：与「支付与店铺」共用同一份配置
    foreach (['shop_email','shop_contact','shop_wechat','shop_qqgroup'] as $__k) {
      if (isset($_POST[$__k])) {
        $__v = trim((string)$_POST[$__k]);
        if ($__k === 'shop_email' && $__v !== '' && !filter_var($__v, FILTER_VALIDATE_EMAIL)) continue;
        mset_setting($__k, mb_substr($__v, 0, 120));
      }
    }
    // 视觉特效
    $c['fx_snow']         = (int)!empty($_POST['fx_snow']);
    $c['fx_snow_density'] = max(10, min(120, (int)($_POST['fx_snow_density'] ?? 40)));
    $c['fx_particle']     = (int)!empty($_POST['fx_particle']);
    $c['fx_avatar']       = (int)!empty($_POST['fx_avatar']);
    $c['fx_glow']         = (int)!empty($_POST['fx_glow']);
    $c['fx_type']         = in_array($_POST['fx_type'] ?? '', ['snow','sakura','star','rain'], true)
                            ? $_POST['fx_type'] : 'snow';
    ext_save($c);
    admin_msg(['ok'=>1,'msg'=>'扩展设置已保存']);
  }

  view('admin_extend', [
    'music'  => music_cfg(),
    'ext'    => ext_cfg(),
    'mods'   => ext_modules(),
    'gem'    => music_builtin()['gem'],
  ]);
}

/* ============ IP 黑名单管理（仅平台方） ============ */
function admin_ipblock() {
  if (!is_super()) { http_response_code(403); echo '无权限'; exit; }
  $act = get('act');

  if ($act === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ip = trim((string)post('ip'));
    if (!filter_var($ip, FILTER_VALIDATE_IP)) admin_msg(['ok'=>0,'msg'=>'IP 格式不正确']);
    $mins = (int)post('minutes', 0);
    ip_block($ip, '管理员手动拉黑', $mins > 0 ? $mins : null, 0);
    admin_msg(['ok'=>1,'msg'=>'已拉黑 ' . $ip]);
  }
  if ($act === 'unblock' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ip = trim((string)post('ip'));
    if ($ip === '') admin_msg(['ok'=>0,'msg'=>'缺少 IP']);
    ip_unblock($ip);
    // 同时清掉失败计数，避免刚解封又被自动拉黑
    db()->prepare('DELETE FROM rate WHERE rk=?')->execute(['login_fail:' . $ip]);
    admin_msg(['ok'=>1,'msg'=>'已解除 ' . $ip . ' 的拉黑']);
  }
  if ($act === 'del' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ip = trim((string)post('ip'));
    db()->prepare('DELETE FROM ip_blocks WHERE ip=?')->execute([$ip]);
    admin_msg(['ok'=>1,'msg'=>'已删除该记录']);
  }
  /* 冻结：置为第 5 档（7 天），不升级到永久 */
  if ($act === 'freeze' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ip = trim((string)post('ip'));
    if (!filter_var($ip, FILTER_VALIDATE_IP)) admin_msg(['ok'=>0,'msg'=>'IP 格式不正确']);
    $days = max(1, min(30, (int)post('days', 7)));
    $exp = date('Y-m-d H:i:s', time() + $days * 86400);
    db()->prepare('INSERT INTO ip_blocks(ip,reason,hits,created_at,expires_at,unblocked,level)
      VALUES(?,?,0,NOW(),?,0,5)
      ON DUPLICATE KEY UPDATE reason=VALUES(reason), expires_at=VALUES(expires_at),
        unblocked=0, unblocked_at=NULL, created_at=NOW(), level=5')
      ->execute([$ip, '管理员冻结 ' . $days . ' 天', $exp]);
    db()->prepare('DELETE FROM rate WHERE rk IN (?,?)')->execute(['login_fail:' . $ip, 'login_lock:' . $ip]);
    admin_msg(['ok'=>1,'msg'=>$ip . ' 已冻结 ' . $days . ' 天（到期自动解冻，再犯才永久）']);
  }
  /* 升级为永久：第 6 档 */
  if ($act === 'promote' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ip = trim((string)post('ip'));
    if (!filter_var($ip, FILTER_VALIDATE_IP)) admin_msg(['ok'=>0,'msg'=>'IP 格式不正确']);
    db()->prepare('INSERT INTO ip_blocks(ip,reason,hits,created_at,expires_at,unblocked,level)
      VALUES(?,?,0,NOW(),NULL,0,6)
      ON DUPLICATE KEY UPDATE reason=VALUES(reason), expires_at=NULL,
        unblocked=0, unblocked_at=NULL, created_at=NOW(), level=6')
      ->execute([$ip, '惯犯：升级永久封禁']);
    admin_msg(['ok'=>1,'msg'=>$ip . ' 已升级为永久封禁']);
  }
  if ($act === 'cleanup' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r = ip_cleanup(20, false);
    admin_msg(['ok'=>1, 'msg'=>'已清理：拉黑记录 ' . $r['blocks'] . ' 条、低风险计数 ' . $r['offense'] . ' 条；'
      . '失败 ≥20 次的惯犯 ' . $r['skipped'] . ' 个已保留']);
  }
  if ($act === 'whitelist' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ip = trim((string)post('ip'));
    if (!filter_var($ip, FILTER_VALIDATE_IP)) admin_msg(['ok'=>0,'msg'=>'IP 格式不正确']);
    $wl = ip_whitelist();
    if (!in_array($ip, $wl, true)) $wl[] = $ip;
    set_setting('ip_whitelist', implode(',', $wl));
    // 白名单同时解封
    db()->prepare('UPDATE ip_blocks SET unblocked=1, unblocked_at=NOW() WHERE ip=?')->execute([$ip]);
    db()->prepare('DELETE FROM rate WHERE rk=?')->execute(['login_fail:' . $ip]);
    admin_msg(['ok'=>1,'msg'=>$ip . ' 已加入白名单并解封']);
  }
  if ($act === 'unwhitelist' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ip = trim((string)post('ip'));
    $wl = array_values(array_filter(ip_whitelist(), fn($x) => $x !== $ip));
    set_setting('ip_whitelist', implode(',', $wl));
    admin_msg(['ok'=>1,'msg'=>'已移出白名单']);
  }

  // 当前生效的黑名单
  $active = db()->query("SELECT * FROM ip_blocks WHERE unblocked=0
    AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY created_at DESC LIMIT 100")->fetchAll();
  // 历史记录
  $history = db()->query("SELECT * FROM ip_blocks WHERE unblocked=1
    OR (expires_at IS NOT NULL AND expires_at <= NOW()) ORDER BY created_at DESC LIMIT 50")->fetchAll();
  // 最近失败登录的 IP（疑似爆破）
  $suspects = db()->query("SELECT ip, COUNT(*) c, MAX(created_at) last_t, MAX(ip_region) reg
    FROM login_logs WHERE ok=0 AND created_at > NOW() - INTERVAL 7 DAY
    GROUP BY ip HAVING c >= 2 ORDER BY c DESC LIMIT 20")->fetchAll();
  $whitelist = ip_whitelist();
  $myIp = client_ip();
  // 惯犯榜（永久计数，不随日志清理丢失）
  $offenders = [];
  try { $offenders = db()->query("SELECT ip,fails,blocks,last_at FROM ip_offense WHERE fails >= 5 ORDER BY fails DESC LIMIT 20")->fetchAll(); } catch (Throwable $e) {}
  view('admin_ipblock', compact('active','history','suspects','whitelist','myIp','offenders'));
}

/* 商户管理：按邮箱/账号搜索 */
