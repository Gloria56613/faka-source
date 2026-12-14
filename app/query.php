<?php
/* 订单查询（无需登录，凭订单号+查单密码） */
require_once FK_APP . '/app/pay.php';
function query_route(array $seg) {
  $a = $seg[1] ?? '';
  if ($a === 'search') {
    csrf_check();
    $no = post('no'); $pw = post('pw');
    $key = 'query:' . ($_SERVER['REMOTE_ADDR'] ?? '') . ':' . $no;
    rate_check($key, 15, 600);
    $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
    if (!$o) j(['ok'=>0,'msg'=>'订单不存在']);

    /* 查单密码校验
       注意：设了密码就必须输对；没设密码的订单，必须提供「下单时填的邮箱」做核验，
       避免订单号被猜中后直接拿到卡密。两种方式都通过后才授予会话内结果页访问权。 */
    if ($o['query_pw'] !== '') {
      if (!password_verify($pw, (string)$o['query_pw'])) { rate_hit($key); j(['ok'=>0,'msg'=>'查单密码错误，请重试']); }
    } else {
      $email = strtolower(trim((string)post('email')));
      $own = strtolower(trim((string)($o['contact'] ?? '')));
      if ($own === '' || $email === '' || !hash_equals($own, $email)) {
        rate_hit($key);
        j(['ok'=>0,'msg'=>'请填写下单时使用的邮箱以核验身份']);
      }
    }
    fk_order_access_grant((string)$no);
    if ($o['status'] == 0) pay_poll($o);
    // 轮询后重新读取，避免刚确认支付仍返回"未支付"
    $st->execute([$no]); $o = $st->fetch();
    if (!$o) j(['ok'=>0,'msg'=>'订单不存在']);
    $status = (int)$o['status'];
    if ($status === 0) { j(['ok'=>1,'status'=>0,'msg'=>'订单尚未支付或支付确认中，请稍后刷新。']); }
    if ($status === 3) {
      j(['ok'=>1,'status'=>3,'msg'=>((string)($o['closed_reason'] ?? '') !== '' ? (string)$o['closed_reason'] : '订单已关闭'),
         'amount'=>money($o['amount']),'created'=>$o['created_at'],'method'=>(string)($o['pay_method'])]);
    }
    j(['ok'=>1,'status'=>$status,'result'=>(string)($o['result_html'] ?? ''),
       'msg'=>($status === 1 ? '已付款，等待补发' : '已发货'),
       'amount'=>money($o['amount']),'created'=>$o['created_at'],'method'=>(string)($o['pay_method'])]);
  }
  view('query');
}
