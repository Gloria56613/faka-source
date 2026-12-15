<?php
@set_time_limit(90);
/* 辅助 JSON API（前端实时价格计算 / 状态查询） */
function api_route(array $seg) {
  $a = $seg[1] ?? '';
  if ($a === 'calc') {
    $shopSlug = get('shop');
    if ($shopSlug !== '') { $_GET['s'] = $shopSlug; shop_ctx(true); } // 实时金额计算
    $pid = (int)get('p', post('p')); $qty = max(1,(int)get('q', post('q',1))); $coupon = get('coupon', post('coupon'));
    $mid = shop_mid();
    // 只统计属于当前店铺且在售的商品（防止跨店价格/优惠券探测）
    $st = db()->prepare('SELECT * FROM products WHERE id=? AND merchant_id=? AND status=1');
    $st->execute([$pid, $mid]); $p = $st->fetch();
    if (!$p) j(['ok'=>0]);
    $sub = round((float)$p['price']*$qty,2); $discount = 0; $cname = '';
    if ($coupon !== '') {
      $cst = db()->prepare('SELECT * FROM coupons WHERE code=? AND enabled=1 AND merchant_id=?'); $cst->execute([$coupon, (int)$p['merchant_id']]); $c = $cst->fetch();
      if ($c && ($c['stock']<=0 || $c['used']<$c['stock']) && (!$c['expires_at']||strtotime($c['expires_at'])>time()) && $sub>=(float)$c['min_amount']) {
        $discount = $c['type']==='discount' ? round($sub*(1-(float)$c['value']/10),2) : min($sub,(float)$c['value']);
        $cname = $c['type']==='discount' ? ($c['value'].'折券') : ('立减'.money($c['value']).'元券');
      }
    }
    $sq = db()->prepare('SELECT COUNT(*) c FROM cards WHERE product_id=? AND merchant_id=? AND status=0');
    $sq->execute([$pid, (int)$p['merchant_id']]);
    $stock = (int)($sq->fetch()['c'] ?? 0);
    $goods = max(0, round($sub - $discount, 2));
    $collectMode = function_exists('merchant_uses_platform_collect') && merchant_uses_platform_collect((int)$p['merchant_id']);
    $pfCfg = function_exists('platform_fee_cfg') ? platform_fee_cfg() : ['pct' => 0.0, 'side' => 'buyer'];
    $platformFee = $collectMode ? round($goods * $pfCfg['pct'] / 100, 2) : 0.0;
    j(['ok'=>1,'sub'=>money($sub),'discount'=>money($discount),'payable'=>money($goods),'coupon_name'=>$cname,
       'stock'=>$stock,
       'fee_mode'=>$p['fee_mode'],
       'collect_mode'=>$collectMode ? 1 : 0,
       'platform_fee'=>money($platformFee),
       'platform_fee_pct'=>(float)$pfCfg['pct'],
       'platform_fee_side'=>$collectMode ? $pfCfg['side'] : 'buyer']);
  }
  if ($a === 'paymethods') {
    $shopSlug = get('shop');
    if ($shopSlug !== '') { $_GET['s'] = $shopSlug; shop_ctx(true); }
    $pid = (int)get('p');
    $mid = shop_mid();
    // 只查属于当前店铺的商品
    $st = db()->prepare('SELECT * FROM products WHERE id=? AND merchant_id=? AND status=1');
    $st->execute([$pid, $mid]);
    $p = $st->fetch();
    if (!$p) j(['ok'=>1, 'list'=>[], 'msg'=>'商品不存在或不属于本店']);
    j(['ok'=>1,'list'=>object_or_empty(available_pay_methods($p))]);
  }
  if ($a === 'site') {
    $shopSlug = get('shop');
    if ($shopSlug !== '') { $_GET['s'] = $shopSlug; shop_ctx(true); }
    j(['ok'=>1,
       'name'=>shop_setting('shop_name','梦璃发卡网'),
       'notice'=>shop_setting('shop_notice',''),
       'footer'=>setting('shop_footer',''),
       'slug'=>(string)(shop_ctx()['slug'] ?? 'main')]);
  }
  if ($a === 'csrf') { j(['ok'=>1,'token'=>csrf_token()]); }

  /* 催商家补货：给商户注册邮箱发提醒邮件 */
  if ($a === 'urge_restock' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $shopSlug = post('shop');
    if ($shopSlug !== '') { $_GET['s'] = $shopSlug; shop_ctx(true); }
    $mid = shop_mid();
    if ($mid <= 0) j(['ok'=>0, 'msg'=>'店铺不存在']);

    $pid = (int)post('pid');
    $pq = db()->prepare('SELECT id,title,delivery_type FROM products WHERE id=? AND merchant_id=?');
    $pq->execute([$pid, $mid]);
    $prod = $pq->fetch();
    if (!$prod) j(['ok'=>0, 'msg'=>'商品不存在']);

    // 冷却：同商品 30 分钟内只提醒一次
    $ck = 'urge_stock:' . $mid . ':' . $pid;
    $st = db()->prepare('SELECT n, ts FROM rate WHERE rk=?'); $st->execute([$ck]);
    if ($row = $st->fetch()) {
      $age = time() - strtotime((string)$row['ts']);
      if ($age < 1800) j(['ok'=>0, 'msg'=>'已提醒过了，请 ' . ceil((1800-$age)/60) . ' 分钟后再试']);
    }

    $q = db()->prepare('SELECT id, username, email, shop_name, slug FROM merchants WHERE id=?');
    $q->execute([$mid]);
    $m = $q->fetch();
    if (!$m) j(['ok'=>0, 'msg'=>'商户不存在']);
    $to = trim((string)$m['email']);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) j(['ok'=>0, 'msg'=>'商户未绑定有效邮箱，无法发送提醒']);
    if (!function_exists('mail_on') || !mail_on()) j(['ok'=>0, 'msg'=>'站点发信服务未配置，请联系平台']);

    $shopName = (string)($m['shop_name'] ?: $m['username']);
    $adminUrl = base_url() . '/admin/cards?p=' . $pid;
    $now = date('Y-m-d H:i:s');

    $inner = '<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:12px;padding:15px 17px;margin-bottom:18px">'
      . '<div style="font-size:16px;font-weight:800;color:#92400e">有客户想买您的商品，但是商品缺货了</div>'
      . '<div style="font-size:13px;color:#a16207;margin-top:8px;line-height:1.8">买家很着急，请你尽快补货，谢谢啦~</div>'
      . '</div>'
      . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">'
      . mail_kv('店铺名称', e($shopName))
      . mail_kv('缺货商品', e((string)$prod['title']))
      . mail_kv('商品编号', '#' . (int)$prod['id'])
      . mail_kv('发生时间', e($now))
      . '</table>'
      . '<div style="margin-top:20px;font-size:13.5px;color:#374151;line-height:2">'
      . '<b>怎么补货？</b><br>'
      . '① 登录商家中心 → 「🎫 卡密库存」<br>'
      . '② 选中这件商品，把新卡密批量粘贴进去<br>'
      . '③ 保存后买家立刻就能下单了'
      . '</div>'
      . '<div style="margin-top:20px"><a href="' . e($adminUrl) . '" '
      . 'style="display:inline-block;background:#f59e0b;color:#fff;text-decoration:none;'
      . 'padding:12px 24px;border-radius:10px;font-size:14px;font-weight:600">前往补充卡密 →</a></div>'
      . '<div style="margin-top:16px;font-size:12px;color:#94a3b8;line-height:1.8">'
      . '本邮件由买家在商品页点击「催商家补货」触发，同一商品 30 分钟内最多发送一次。'
      . '</div>';

    $r = smtp_send($to, '【待补货】有客户想购买您的商品，但已售罄', mail_wrap('补货提醒', $inner, $shopName));
    if (empty($r['ok'])) {
      error_log('[urge_restock] ' . ($r['msg'] ?? ''));
      j(['ok'=>0, 'msg'=>'邮件发送失败：' . mb_substr((string)($r['msg'] ?? '未知'), 0, 60)]);
    }
    db()->prepare('INSERT INTO rate(rk,n,ts) VALUES(?,1,NOW()) ON DUPLICATE KEY UPDATE n=n+1,ts=NOW()')->execute([$ck]);
    error_log('[urge_restock] mid=' . $mid . ' pid=' . $pid . ' to=' . $to);
    j(['ok'=>1, 'msg'=>'已通知商家补货']);
  }

  /* 催商户配置收款：给该商户注册邮箱发提醒邮件 */
  if ($a === 'urge_pay' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $shopSlug = post('shop');
    if ($shopSlug !== '') { $_GET['s'] = $shopSlug; shop_ctx(true); }
    $mid = shop_mid();
    if ($mid <= 0) j(['ok'=>0, 'msg'=>'店铺不存在']);

    // 冷却：同一店铺 10 分钟内只提醒一次，避免轰炸商户邮箱
    $ck = 'urgepay:' . $mid;
    $wait = 0;
    $st = db()->prepare('SELECT n, ts FROM rate WHERE rk=?'); $st->execute([$ck]);
    if ($row = $st->fetch()) {
      $age = time() - strtotime((string)$row['ts']);
      if ($age < 600) $wait = 600 - $age;
    }
    if ($wait > 0) j(['ok'=>0, 'msg'=>'已提醒过了，请 ' . ceil($wait/60) . ' 分钟后再试']);

    // 查商户邮箱
    $q = db()->prepare('SELECT id, username, email, shop_name, slug FROM merchants WHERE id=?');
    $q->execute([$mid]);
    $m = $q->fetch();
    if (!$m) j(['ok'=>0, 'msg'=>'商户不存在']);
    $to = trim((string)$m['email']);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) j(['ok'=>0, 'msg'=>'商户未绑定有效邮箱，无法发送提醒']);

    if (!function_exists('mail_on') || !mail_on()) j(['ok'=>0, 'msg'=>'站点发信服务未配置，请联系平台']);

    // 商品信息（用于邮件里说明是哪件商品）
    $pid = (int)post('pid');
    $pn = '';
    if ($pid > 0) {
      $pq = db()->prepare('SELECT title FROM products WHERE id=? AND merchant_id=?');
      $pq->execute([$pid, $mid]);
      $pn = (string)($pq->fetch()['title'] ?? '');
    }

    $shopName = (string)($m['shop_name'] ?: $m['username']);
    $shopUrl  = base_url() . '/s/' . rawurlencode((string)$m['slug']);
    $adminUrl = base_url() . '/admin/extend';
    $now      = date('Y-m-d H:i:s');

    $inner = '<div style="background:#fef3f2;border:1px solid #fecdc9;border-radius:12px;padding:15px 17px;margin-bottom:18px">'
      . '<div style="font-size:16px;font-weight:800;color:#b42318">有客户想购买您的商品，但是您没有配置收款信息</div>'
      . '<div style="font-size:13px;color:#b45309;margin-top:8px;line-height:1.8">买家很着急，请你尽快配置收款信息，谢谢啦~</div>'
      . '</div>'
      . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">'
      . mail_kv('店铺名称', e($shopName))
      . mail_kv('相关商品', $pn !== '' ? e($pn) : '（买家在浏览你的店铺）')
      . mail_kv('发生时间', e($now))
      . '</table>'
      . '<div style="margin-top:20px;font-size:13.5px;color:#374151;line-height:2">'
      . '<b>怎么配置？</b><br>'
      . '① 登录商家中心 → 「⚙️ 支付与店铺」<br>'
      . '② 找到「💳 我的收款通道」，点「＋ 添加通道」<br>'
      . '③ 填入你自己的易支付/虎皮椒商户号与密钥，保存即可<br>'
      . '④ 回到店铺，买家就能正常下单了'
      . '</div>'
      . '<div style="margin-top:20px"><a href="' . e($adminUrl) . '" '
      . 'style="display:inline-block;background:#6d5efc;color:#fff;text-decoration:none;'
      . 'padding:12px 24px;border-radius:10px;font-size:14px;font-weight:600">前往配置收款 →</a></div>'
      . '<div style="margin-top:16px;font-size:12px;color:#94a3b8;line-height:1.8">'
      . '店铺地址：<a href="' . e($shopUrl) . '" style="color:#6d5efc">' . e($shopUrl) . '</a><br>'
      . '本邮件由买家在商品页点击「催商家去配置收款」触发，10 分钟内最多发送一次。'
      . '</div>';

    $r = smtp_send($to, '【待处理】有客户想购买您的商品，请尽快配置收款信息', mail_wrap('收款配置提醒', $inner, $shopName));
    if (empty($r['ok'])) {
      error_log('[urge_pay] ' . ($r['msg'] ?? ''));
      j(['ok'=>0, 'msg'=>'邮件发送失败：' . mb_substr((string)($r['msg'] ?? '未知'), 0, 60)]);
    }
    // 记冷却
    db()->prepare('INSERT INTO rate(rk,n,ts) VALUES(?,1,NOW()) ON DUPLICATE KEY UPDATE n=n+1,ts=NOW()')->execute([$ck]);
    // 顺便记一笔日志，方便商户在后台查
    error_log('[urge_pay] mid=' . $mid . ' to=' . $to . ' pid=' . $pid);
    j(['ok'=>1, 'msg'=>'已通知商家，请耐心等待']);
  }

  /* ---- 音乐 API（前台播放器 + 后台选歌共用）---- */
  if ($a === 'music_search') {
    $kw = trim((string)($_GET['k'] ?? ''));
    $gem = isset($_GET['gem']) && $_GET['gem'] === '1';
    $list = $gem ? music_gem_pool(24) : music_search($kw, 15);
    j(['ok'=>1, 'list'=>$list]);
  }
  if ($a === 'music_song') {
    j(music_song_url((string)($_GET['id'] ?? '')));
  }
  if ($a === 'music_lrc') {
    j(music_lyric((string)($_GET['id'] ?? '')));
  }
  if ($a === 'music_playlist') {
    // 统一走 music_playlist()，避免两处逻辑不一致
    $c = music_cfg();
    $out = [];
    if (!empty($c['enabled'])) {
      foreach (music_playlist() as $t) {
        $out[] = [
          't'  => (string)($t['t'] ?? ''),
          'a'  => (string)($t['a'] ?? ''),
          'u'  => (string)($t['u'] ?? ''),
          'id' => (string)($t['id'] ?? ''),
        ];
      }
    }
    j(['ok'=>1, 'list'=>$out, 'config'=>[
      'volume'=>(int)($c['volume']??45), 'loop'=>!empty($c['loop']),
      'autoplay'=>!empty($c['autoplay']), 'mode'=>$c['mode']??'gem',
    ]]);
  }
  j(['ok'=>0,'msg'=>'not found'],404);
}
function object_or_empty(array $a) { return $a ?: new stdClass(); }   // 空数组转对象，保证 JSON 输出为 {} 而非 []
