<?php
/* 提现：余额查看 / 发起（自动=ezfp 代付，手动=线下记账）/ 状态查询 */
function wd_min(): float { return (float)setting('wd_min', '10'); }
function wd_fee(): float { return (float)setting('wd_fee_pct', '0'); }

function wd_create(string $type, string $account, string $name, float $amount, string $mode): array {
  if (!in_array($mode, ['auto','manual'], true)) return ['ok'=>0,'msg'=>'提现模式不正确'];
  // 自动打款只能由平台管理员发起；普通商户只能做自己的手动台账
  if ($mode === 'auto' && !is_super()) return ['ok'=>0,'msg'=>'只有平台管理员可以创建自动打款提现'];
  $amount = round($amount, 2);
  if (!is_finite($amount) || $amount <= 0) return ['ok'=>0,'msg'=>'提现金额无效'];
  if ($amount < wd_min()) return ['ok'=>0,'msg'=>'单笔提现最低 ¥'.money(wd_min())];
  if ($amount > 20000) return ['ok'=>0,'msg'=>'单笔提现最高 ¥20,000.00'];
  if (!in_array($type, ['alipay','wxpay','bank'])) return ['ok'=>0,'msg'=>'提现方式不正确'];
  if ($account === '') return ['ok'=>0,'msg'=>'请填写收款账号'];
  $out = 'WD' . date('YmdHis') . random_int(10,99);
  $st = db()->prepare("INSERT INTO withdraws(merchant_id,out_biz_no,amount,type,account,name,mode,status,created_at) VALUES(?,?,?,?,?,?,?," . ($mode==='auto'?'1':'0') . ",NOW())");
  $st->execute([mid_new(), $out, $amount, $type, $account, $name, $mode]);
  return ['ok'=>1,'id'=>(int)db()->lastInsertId(),'out'=>$out];
}

function wd_run_auto(int $id): array {
  // 代付接口走平台账户，必须同时满足：调用者是平台管理员、记录是自动模式、记录属于平台管理员
  if (!is_super()) return ['ok'=>0,'msg'=>'只有平台管理员可以执行自动打款'];
  $st = db()->prepare('SELECT * FROM withdraws WHERE id=?'); $st->execute([$id]); $w = $st->fetch();
  if (!$w) return ['ok'=>0,'msg'=>'记录不存在'];
  if (($w['mode'] ?? '') !== 'auto') return ['ok'=>0,'msg'=>'该记录为手动记账，不能自动打款'];
  $mst = db()->prepare('SELECT is_admin FROM merchants WHERE id=?'); $mst->execute([(int)$w['merchant_id']]);
  $mr = $mst->fetch();
  if (!$mr || (int)$mr['is_admin'] !== 1) return ['ok'=>0,'msg'=>'该记录不属于平台账户，不能自动打款'];
  if ((int)$w['status'] === 2) return ['ok'=>0,'msg'=>'该单已到账'];
  if ((int)$w['status'] === 1) return ['ok'=>0,'msg'=>'该单平台处理中，请刷新状态'];
  if ((int)$w['status'] === 3) return ['ok'=>0,'msg'=>'该单失败，请重新发起'];
  $amount = (float)$w['amount'];
  if (!is_finite($amount) || $amount <= 0) return ['ok'=>0,'msg'=>'提现金额无效'];
  $r = epay_transfer($w['type'], $w['account'], $w['name'], $amount, $w['out_biz_no']);
  $code = (int)($r['code'] ?? -1);
  if ($code === 0 && (int)($r['status'] ?? 0) === 1) {
    db()->prepare("UPDATE withdraws SET status=2, biz_no=?, done_at=NOW() WHERE id=?")->execute([(string)($r['biz_no'] ?? ''), $id]);
    return ['ok'=>1,'msg'=>'转账成功', 'cost'=>$r['cost_money'] ?? null];
  }
  if ($code === 0 && (int)($r['status'] ?? 0) === 0) {
    db()->prepare("UPDATE withdraws SET status=1, biz_no=?, err='' WHERE id=?")->execute([(string)($r['biz_no'] ?? ''), $id]);
    return ['ok'=>1,'msg'=>'平台处理中，稍后自动更新状态'];
  }
  if ($code === -99 || $code === -98) return ['ok'=>0,'msg'=>(string)($r['msg'] ?? '接口不可用')];
  db()->prepare("UPDATE withdraws SET status=3, err=? WHERE id=?")->execute([mb_substr((string)($r['msg'] ?? '转账失败'),0,200), $id]);
  return ['ok'=>0,'msg'=>'转账失败：' . (string)($r['msg'] ?? '未知原因')];
}

function wd_poll(int $id): array {
  if (!is_super()) return ['ok'=>0,'msg'=>'只有平台管理员可以查询代付状态'];
  $st = db()->prepare('SELECT * FROM withdraws WHERE id=?'); $st->execute([$id]); $w = $st->fetch();
  if (!$w || (int)$w['status'] !== 1) return ['ok'=>0,'msg'=>'无需查询'];
  $r = epay_transfer_query($w['out_biz_no']);
  if ((int)($r['code'] ?? -1) === 0) {
    $s = (int)($r['status'] ?? 0);
    if ($s === 1) { db()->prepare("UPDATE withdraws SET status=2, done_at=NOW() WHERE id=?")->execute([$id]); return ['ok'=>1,'status'=>2,'msg'=>'已到账']; }
    if ($s === 2) { db()->prepare("UPDATE withdraws SET status=3, err=? WHERE id=?")->execute([mb_substr((string)($r['errmsg'] ?? '失败'),0,200), $id]); return ['ok'=>1,'status'=>3,'msg'=>'转账失败']; }
    return ['ok'=>1,'status'=>1,'msg'=>'处理中'];
  }
  return ['ok'=>0,'msg'=>(string)($r['msg'] ?? '查询失败')];
}

function admin_withdraws() {
  $act = get('act');
  if ($act === 'create' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    // 商户只能手动记账（货款已进自己易支付账户，应自行去易支付提现）
    $mode = is_super() && pay_config('epay')['enabled'] && setting('wd_mode','auto') === 'auto' ? 'auto' : 'manual';
    $r = wd_create(post('type'), post('account'), post('name'), (float)post('amount'), $mode);
    j($r);
  }
  // 自动打款/代付查询只允许平台管理员
  if ($act === 'run' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    if (!is_super()) j(['ok'=>0,'msg'=>'只有平台管理员可以执行自动打款'], 403);
    j(wd_run_auto((int)post('id')));
  }
  if ($act === 'poll' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    if (!is_super()) j(['ok'=>0,'msg'=>'只有平台管理员可以查询代付状态'], 403);
    j(wd_poll((int)post('id')));
  }
  // 手动记账/删除：平台管理员可操作任意记录，普通商户只能操作自己的记录
  if ($act === 'manual_done' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $id = (int)post('id');
    $st = db()->prepare('SELECT merchant_id FROM withdraws WHERE id=?'); $st->execute([$id]); $w = $st->fetch();
    if (!$w) j(['ok'=>0,'msg'=>'提现记录不存在']);
    if (!is_super() && (int)$w['merchant_id'] !== (int)(merchant()['id'] ?? 0)) j(['ok'=>0,'msg'=>'无权操作该提现记录'], 403);
    db()->prepare("UPDATE withdraws SET status=2, done_at=NOW(), remark=CONCAT(remark,'（已线下打款）') WHERE id=? AND status IN(0,1)")->execute([$id]);
    j(['ok'=>1]);
  }
  if ($act === 'del' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $id = (int)post('id');
    $st = db()->prepare('SELECT merchant_id FROM withdraws WHERE id=?'); $st->execute([$id]); $w = $st->fetch();
    if (!$w) j(['ok'=>0,'msg'=>'提现记录不存在']);
    if (!is_super() && (int)$w['merchant_id'] !== (int)(merchant()['id'] ?? 0)) j(['ok'=>0,'msg'=>'无权操作该提现记录'], 403);
    db()->prepare('DELETE FROM withdraws WHERE id=? AND status=0')->execute([$id]);
    j(['ok'=>1]);
  }
  // 全局提现模式/限额仅平台管理员可改
  if ($act === 'mode' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    if (!is_super()) j(['ok'=>0,'msg'=>'只有平台管理员可以切换提现模式'], 403);
    set_setting('wd_mode', post('mode')==='manual' ? 'manual' : 'auto');
    j(['ok'=>1,'msg'=>'提现模式已切换']);
  }
  if ($act === 'cfg' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    if (!is_super()) j(['ok'=>0,'msg'=>'只有平台管理员可以修改提现限额'], 403);
    set_setting('wd_min', (string)max(0.01, (float)post('wd_min',10)));
    set_setting('wd_fee_pct', (string)max(0, (float)post('wd_fee_pct',0)));
    j(['ok'=>1,'msg'=>'已保存']);
  }
  $super = is_super();
  // 只有平台管理员才有权查看平台易支付余额；商户的钱在自己易支付账户里
  $bal = $super ? epay_balance() : ['ok'=>false, 'money'=>null, 'raw'=>['msg'=>'商户货款在自己易支付账户，请登录易支付后台查看']];
  $mid = (int)(merchant()['id'] ?? 0);
  $st = db()->prepare('SELECT * FROM withdraws WHERE merchant_id=? ORDER BY id DESC LIMIT 100');
  $st->execute([$mid]); $list = $st->fetchAll();
  $st = db()->prepare('SELECT IFNULL(SUM(amount),0) s FROM withdraws WHERE merchant_id=? AND status=2');
  $st->execute([$mid]); $done = $st->fetch()['s'];
  view('admin_withdraw', ['bal'=>$bal, 'list'=>$list, 'done'=>$done, 'super'=>$super]);
}
