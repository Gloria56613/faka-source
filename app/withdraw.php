<?php
/* 提现
   - auto     平台管理员自动代付（ezfp）
   - manual   商户自收的手动台账
   - platform 平台代收余额提现申请（平台统一收款）
   状态：0=待处理 1=打款中/平台处理中 2=已完成 3=失败/已拒绝 */

function wd_min(): float { return (float)setting('wd_min', '10'); }
function wd_fee(): float { return (float)setting('wd_fee_pct', '0'); }

/* 金额转分（内部统一用整数分计算） */
function wd_cents($v): int {
  if ($v === null || $v === '' || !is_numeric($v)) return 0;
  return (int)round(((float)$v) * 100);
}
function wd_parse_amount_cents($v): ?int {
  if (is_int($v) || is_float($v)) {
    if (!is_finite((float)$v)) return null;
    return (int)round(((float)$v) * 100);
  }
  $s = trim((string)$v);
  if ($s === '' || !is_numeric($s)) return null;
  $f = (float)$s;
  if (!is_finite($f)) return null;
  return (int)round($f * 100);
}
function wd_min_cents(): int { return (int)round(wd_min() * 100); }
function wd_max_cents(): int { return 2000000; } // ¥20,000.00
function wd_cents_str(int $cents): string {
  $sign = $cents < 0 ? '-' : '';
  $cents = abs($cents);
  return $sign . intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
}

/* 后台当前生效的商户（与 mset_setting / 提现申请的 mid 保持一致） */
function wd_actor_mid(): int {
  if (function_exists('effective_mid')) {
    $m = (int)effective_mid();
    if ($m > 0) return $m;
  }
  return (int)(merchant()['id'] ?? 0);
}

/* 平台代收商户不能使用自收台账/自行配置收款；平台管理员账号豁免 */
function wd_platform_locked(int $mid): bool {
  if ($mid <= 0) return false;
  if (!function_exists('merchant_uses_platform_collect') || !merchant_uses_platform_collect($mid)) return false;
  if (function_exists('is_super') && is_super() && function_exists('platform_owner_id') && $mid === (int)platform_owner_id()) return false;
  return true;
}

/* MySQL 命名锁：用于串行化同一商户的提现申请、以及同一条记录的并发操作 */
function wd_get_lock(string $name, int $timeout = 5): bool {
  try {
    $timeout = max(0, (int)$timeout);
    $st = db()->prepare("SELECT GET_LOCK(?, $timeout) AS l");
    $st->execute([$name]);
    $r = $st->fetch();
    return $r && (int)($r['l'] ?? 0) === 1;
  } catch (Throwable $e) {
    error_log('[withdraw] GET_LOCK failed ' . $name . ': ' . $e->getMessage());
    return false;
  }
}
function wd_release_lock(string $name): void {
  try {
    $st = db()->prepare('SELECT RELEASE_LOCK(?)');
    $st->execute([$name]);
  } catch (Throwable $e) {
    // 释放失败不影响本次结果；连接关闭时 MySQL 会自动释放
  }
}

/* 平台代收余额（分）：earned - reserved - paid */
function wd_platform_balance_cents(int $mid): array {
  $out = ['earned'=>0, 'reserved'=>0, 'paid'=>0, 'available'=>0];
  if ($mid <= 0) return $out;
  $st = db()->prepare("SELECT
      (SELECT IFNULL(SUM(settle_amount),0) FROM orders
        WHERE merchant_id=? AND collect_mode=1 AND paid_verified=1 AND status IN (1,2)) AS earned,
      (SELECT IFNULL(SUM(amount),0) FROM withdraws
        WHERE merchant_id=? AND mode='platform' AND status IN (0,1)) AS reserved,
      (SELECT IFNULL(SUM(amount),0) FROM withdraws
        WHERE merchant_id=? AND mode='platform' AND status=2) AS paid");
  $st->execute([$mid, $mid, $mid]);
  $r = $st->fetch();
  if (!$r) return $out;
  $out['earned'] = wd_cents($r['earned'] ?? 0);
  $out['reserved'] = wd_cents($r['reserved'] ?? 0);
  $out['paid'] = wd_cents($r['paid'] ?? 0);
  $out['available'] = max(0, $out['earned'] - $out['reserved'] - $out['paid']);
  return $out;
}
function wd_platform_balance(int $mid): array {
  $c = wd_platform_balance_cents($mid);
  return [
    'earned' => $c['earned'] / 100,
    'reserved' => $c['reserved'] / 100,
    'paid' => $c['paid'] / 100,
    'available' => $c['available'] / 100,
  ];
}

/* 手动/自动提现（商户自收台账或平台管理员自动代付） */
function wd_create(string $type, string $account, string $name, float $amount, string $mode): array {
  if (!in_array($mode, ['auto','manual'], true)) return ['ok'=>0,'msg'=>'提现模式不正确'];
  $actor = function_exists('mid_new') ? (int)mid_new() : (int)(merchant()['id'] ?? 0);
  if ($actor <= 0) return ['ok'=>0,'msg'=>'商户不存在'];
  if (wd_platform_locked($actor)) return ['ok'=>0,'msg'=>'本店已开启平台统一收款，请使用余额提现申请'];
  // 自动打款只能由平台管理员发起；普通商户只能做自己的手动台账
  if ($mode === 'auto' && !is_super()) return ['ok'=>0,'msg'=>'只有平台管理员可以创建自动打款提现'];
  $cents = wd_parse_amount_cents($amount);
  if ($cents === null || $cents <= 0) return ['ok'=>0,'msg'=>'提现金额无效'];
  if ($cents < wd_min_cents()) return ['ok'=>0,'msg'=>'单笔提现最低 ¥'.money(wd_min())];
  if ($cents > wd_max_cents()) return ['ok'=>0,'msg'=>'单笔提现最高 ¥20,000.00'];
  if (!in_array($type, ['alipay','wxpay','bank'], true)) return ['ok'=>0,'msg'=>'提现方式不正确'];
  $account = trim($account);
  if ($account === '') return ['ok'=>0,'msg'=>'请填写收款账号'];
  $account = mb_substr($account, 0, 191);
  $name = mb_substr(trim($name), 0, 64);
  $out = 'WD' . date('YmdHis') . random_int(10,99);
  // 记录先以待处理(status=0)落库；自动模式由管理员在列表中点击“自动打款”触发，
  // 成功后进入 status=2，平台处理中进入 status=1，失败进入 status=3。
  $st = db()->prepare("INSERT INTO withdraws(merchant_id,out_biz_no,amount,type,account,name,mode,status,created_at) VALUES(?,?,?,?,?,?,?,0,NOW())");
  $st->execute([$actor, $out, wd_cents_str($cents), $type, $account, $name, $mode]);
  return ['ok'=>1,'id'=>(int)db()->lastInsertId(),'out'=>$out];
}

/* 平台代收余额提现申请：按商户加锁 -> 重新读余额 -> 校验 -> 插入，防止并发超额申请 */
function wd_platform_apply(int $mid, string $type, string $account, string $name, $amountInput): array {
  if ($mid <= 0) return ['ok'=>0,'msg'=>'商户不存在'];
  if (!in_array($type, ['alipay','wxpay','bank'], true)) return ['ok'=>0,'msg'=>'提现方式不正确'];
  $account = trim($account);
  if ($account === '') return ['ok'=>0,'msg'=>'请填写收款账号'];
  $cents = wd_parse_amount_cents($amountInput);
  if ($cents === null || $cents <= 0) return ['ok'=>0,'msg'=>'提现金额无效'];
  if ($cents < wd_min_cents()) return ['ok'=>0,'msg'=>'单笔提现最低 ¥'.money(wd_min())];
  if ($cents > wd_max_cents()) return ['ok'=>0,'msg'=>'单笔提现最高 ¥20,000.00'];

  $lockName = 'wd_apply_' . $mid;
  if (!wd_get_lock($lockName, 5)) return ['ok'=>0,'msg'=>'系统繁忙，请稍后重试'];
  try {
    // 拿锁后重新读取余额，避免两个并发申请同时通过校验
    $bal = wd_platform_balance_cents($mid);
    if ($cents > $bal['available']) {
      return ['ok'=>0,'msg'=>'可申请余额不足，当前可申请 ¥'.money($bal['available'] / 100)];
    }
    $account = mb_substr($account, 0, 191);
    $name = mb_substr(trim($name), 0, 64);
    $amountStr = wd_cents_str($cents);
    for ($i = 0; $i < 6; $i++) {
      $out = 'WD' . date('YmdHis') . str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
      try {
        $ins = db()->prepare("INSERT INTO withdraws(merchant_id,out_biz_no,amount,type,account,name,mode,status,created_at) VALUES(?,?,?,?,?,?,'platform',0,NOW())");
        $ins->execute([$mid, $out, $amountStr, $type, $account, $name]);
        return ['ok'=>1,'id'=>(int)db()->lastInsertId(),'out'=>$out];
      } catch (PDOException $e) {
        if ((string)$e->getCode() === '23000' && $i < 5) continue; // out_biz_no 偶发碰撞，换一个
        throw $e;
      }
    }
    return ['ok'=>0,'msg'=>'申请提交失败，请重试'];
  } catch (Throwable $e) {
    error_log('[withdraw] platform apply failed mid=' . $mid . ': ' . $e->getMessage());
    return ['ok'=>0,'msg'=>'申请提交失败，请稍后重试'];
  } finally {
    wd_release_lock($lockName);
  }
}

function wd_run_auto(int $id): array {
  // 代付接口走平台账户，仅平台管理员可执行
  if (!is_super()) return ['ok'=>0,'msg'=>'只有平台管理员可以执行自动打款'];
  $lockName = 'wd_rec_' . $id;
  if (!wd_get_lock($lockName, 20)) return ['ok'=>0,'msg'=>'该记录正在处理中，请稍后重试'];
  try {
    $st = db()->prepare('SELECT * FROM withdraws WHERE id=?'); $st->execute([$id]); $w = $st->fetch();
    if (!$w) return ['ok'=>0,'msg'=>'记录不存在'];
    $mode = (string)($w['mode'] ?? '');
    if (!in_array($mode, ['auto','platform'], true)) {
      return ['ok'=>0,'msg'=>'该记录为手动记账，不能自动打款'];
    }
    if ($mode === 'auto') {
      // 自动模式只允许平台管理员自己的提现（保持原有行为）
      $mst = db()->prepare('SELECT is_admin FROM merchants WHERE id=?');
      $mst->execute([(int)$w['merchant_id']]);
      $mr = $mst->fetch();
      if (!$mr || (int)$mr['is_admin'] !== 1) return ['ok'=>0,'msg'=>'该记录不属于平台账户，不能自动打款'];
    }
    $status = (int)$w['status'];
    if ($status === 2) return ['ok'=>0,'msg'=>$mode === 'platform' ? '该申请已打款' : '该单已到账'];
    if ($status === 1) return ['ok'=>0,'msg'=>$mode === 'platform' ? '该申请打款处理中，请刷新状态' : '该单平台处理中，请刷新状态'];
    if ($status === 3) return ['ok'=>0,'msg'=>$mode === 'platform' ? '该申请已拒绝/失败，商户需重新申请' : '该单失败，请重新发起'];
    if ($status !== 0) return ['ok'=>0,'msg'=>'仅待处理记录可执行自动打款'];
    $cents = wd_cents($w['amount']);
    if ($cents <= 0) return ['ok'=>0,'msg'=>'提现金额无效'];
    $r = epay_transfer($w['type'], $w['account'], $w['name'], $cents / 100, $w['out_biz_no']);
    $code = (int)($r['code'] ?? -1);
    if ($code === 0 && (int)($r['status'] ?? 0) === 1) {
      db()->prepare("UPDATE withdraws SET status=2, biz_no=?, done_at=NOW(), err='' WHERE id=?")
        ->execute([(string)($r['biz_no'] ?? ''), $id]);
      return ['ok'=>1,'msg'=>'转账成功', 'cost'=>$r['cost_money'] ?? null];
    }
    if ($code === 0 && (int)($r['status'] ?? 0) === 0) {
      db()->prepare("UPDATE withdraws SET status=1, biz_no=?, err='' WHERE id=?")
        ->execute([(string)($r['biz_no'] ?? ''), $id]);
      return ['ok'=>1,'msg'=>'平台处理中，稍后自动更新状态'];
    }
    // -98 无有效响应、-97 转账响应验签失败：结果不确定，可能已经出款。
    // 绝不能直接标失败并释放余额（商户重新申请会换 out_biz_no，可能重复打款）。
    // 保持“打款中”并冻结额度，由管理员刷新查询/核对收款账户后再确认到账。
    if ($code === -97 || $code === -98) {
      $err = mb_substr((string)($r['msg'] ?? '网关响应异常，转账结果待核对'), 0, 200);
      db()->prepare("UPDATE withdraws SET status=1, err=? WHERE id=? AND status=0")->execute([$err, $id]);
      return ['ok'=>1,'msg'=>'转账结果待核对，已保持“打款中”并冻结余额；请刷新状态或核对收款账户后再处理：' . $err];
    }
    // auto 保持原行为：-99（未配置）不写失败；平台代收申请按失败处理并释放余额
    if ($code === -99 && $mode !== 'platform') {
      return ['ok'=>0,'msg'=>(string)($r['msg'] ?? '接口不可用')];
    }
    $err = mb_substr((string)($r['msg'] ?? ($code === -99 ? '接口不可用' : '转账失败')), 0, 200);
    db()->prepare("UPDATE withdraws SET status=3, err=? WHERE id=?")->execute([$err, $id]);
    return ['ok'=>0,'msg'=>'转账失败：' . ($err !== '' ? $err : '未知原因')];
  } catch (Throwable $e) {
    error_log('[withdraw] run auto failed id=' . $id . ': ' . $e->getMessage());
    return ['ok'=>0,'msg'=>'打款操作失败，请稍后刷新核对'];
  } finally {
    wd_release_lock($lockName);
  }
}

function wd_poll(int $id): array {
  if (!is_super()) return ['ok'=>0,'msg'=>'只有平台管理员可以查询代付状态'];
  $lockName = 'wd_rec_' . $id;
  if (!wd_get_lock($lockName, 20)) return ['ok'=>0,'msg'=>'该记录正在处理中，请稍后重试'];
  try {
    $st = db()->prepare('SELECT * FROM withdraws WHERE id=?'); $st->execute([$id]); $w = $st->fetch();
    if (!$w || (int)$w['status'] !== 1) return ['ok'=>0,'msg'=>'无需查询'];
    $r = epay_transfer_query($w['out_biz_no']);
    if ((int)($r['code'] ?? -1) === 0) {
      $s = (int)($r['status'] ?? 0);
      if ($s === 1) {
        db()->prepare("UPDATE withdraws SET status=2, done_at=NOW(), err='' WHERE id=? AND status=1")->execute([$id]);
        return ['ok'=>1,'status'=>2,'msg'=>'已到账'];
      }
      if ($s === 2) {
        db()->prepare("UPDATE withdraws SET status=3, err=? WHERE id=? AND status=1")
          ->execute([mb_substr((string)($r['errmsg'] ?? '失败'), 0, 200), $id]);
        return ['ok'=>1,'status'=>3,'msg'=>'转账失败'];
      }
      return ['ok'=>1,'status'=>1,'msg'=>'处理中'];
    }
    return ['ok'=>0,'msg'=>(string)($r['msg'] ?? '查询失败')];
  } catch (Throwable $e) {
    error_log('[withdraw] poll failed id=' . $id . ': ' . $e->getMessage());
    return ['ok'=>0,'msg'=>'查询失败，请稍后重试'];
  } finally {
    wd_release_lock($lockName);
  }
}

function admin_withdraws() {
  $act = get('act');
  $super = is_super();
  $mid = wd_actor_mid();

  /* 手动/自动提现（仅自收商户；平台代收商户走余额申请） */
  if ($act === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (wd_platform_locked($mid)) j(['ok'=>0,'msg'=>'本店已开启平台统一收款，请使用「余额提现申请」']);
    // 商户只能手动记账（货款已进自己收款账户）；平台管理员自动/手动由 wd_mode 决定
    $mode = $super && !empty(pay_config('epay')['enabled']) && setting('wd_mode','auto') === 'auto' ? 'auto' : 'manual';
    j(wd_create(post('type'), post('account'), post('name'), (float)post('amount'), $mode));
  }

  /* 平台代收余额提现申请（任意商户，只能申请自己的账户） */
  if ($act === 'apply' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($mid <= 0) j(['ok'=>0,'msg'=>'商户不存在']);
    j(wd_platform_apply($mid, post('type'), post('account'), post('name'), post('amount')));
  }

  // 自动打款/代付查询只允许平台管理员
  if ($act === 'run' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_super()) j(['ok'=>0,'msg'=>'只有平台管理员可以执行自动打款'], 403);
    j(wd_run_auto((int)post('id')));
  }
  if ($act === 'poll' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_super()) j(['ok'=>0,'msg'=>'只有平台管理员可以查询代付状态'], 403);
    j(wd_poll((int)post('id')));
  }

  /* 手动记账/线下已付：平台代收申请只有平台管理员可以确认；自动/手动保持 owner-or-super */
  if ($act === 'manual_done' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id');
    $st = db()->prepare('SELECT * FROM withdraws WHERE id=?'); $st->execute([$id]); $w = $st->fetch();
    if (!$w) j(['ok'=>0,'msg'=>'提现记录不存在']);
    $mode = (string)($w['mode'] ?? '');
    if ($mode === 'platform') {
      if (!is_super()) j(['ok'=>0,'msg'=>'平台代收提现申请只能由平台管理员确认打款'], 403);
    } elseif (!$super && (int)$w['merchant_id'] !== $mid) {
      j(['ok'=>0,'msg'=>'无权操作该提现记录'], 403);
    }
    $lockName = 'wd_rec_' . $id;
    if (!wd_get_lock($lockName, 20)) j(['ok'=>0,'msg'=>'该记录正在处理中，请稍后重试']);
    $res = ['ok'=>0,'msg'=>'操作失败'];
    try {
      $st->execute([$id]); $w2 = $st->fetch();
      if (!$w2) {
        $res = ['ok'=>0,'msg'=>'提现记录已不存在'];
      } elseif (!in_array((int)$w2['status'], [0,1], true)) {
        $res = ['ok'=>0,'msg'=>'该记录当前状态不可标记为已打款'];
      } else {
        // 平台代收 status=1 用于“自动打款处理中/结果待核对”；管理员核对收款账户后
        // 可在这里确认到账（不会再次发起转账，只是把申请落为已打款）。
        $label = ($mode === 'platform') ? '（已确认到账）' : '（已线下打款）';
        $u = db()->prepare("UPDATE withdraws SET status=2, done_at=NOW(), remark=CONCAT(IFNULL(remark,''),?) WHERE id=? AND status IN (0,1)");
        $u->execute([$label, $id]);
        $msg = ($mode === 'platform' && (int)$w2['status'] === 1) ? '已确认到账' : '已标记为线下打款';
        $res = $u->rowCount() ? ['ok'=>1,'msg'=>$msg] : ['ok'=>0,'msg'=>'该记录状态已变化，请刷新'];
      }
    } catch (Throwable $e) {
      error_log('[withdraw] manual_done failed id=' . $id . ': ' . $e->getMessage());
      $res = ['ok'=>0,'msg'=>'操作失败，请重试'];
    } finally {
      wd_release_lock($lockName);
    }
    j($res);
  }

  /* 删除/取消：平台代收只有待处理可由本人取消、平台管理员可删除待处理/已拒绝；自动/手动保持原有仅待处理可删 */
  if ($act === 'del' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id');
    $st = db()->prepare('SELECT * FROM withdraws WHERE id=?'); $st->execute([$id]); $w = $st->fetch();
    if (!$w) j(['ok'=>0,'msg'=>'提现记录不存在']);
    $mode = (string)($w['mode'] ?? '');
    $status = (int)$w['status'];
    if ($mode === 'platform') {
      if (!$super && (int)$w['merchant_id'] !== $mid) j(['ok'=>0,'msg'=>'无权操作该提现记录'], 403);
      if (!$super && $status !== 0) j(['ok'=>0,'msg'=>'只能取消待处理的提现申请'], 403);
      if ($super && !in_array($status, [0,3], true)) j(['ok'=>0,'msg'=>'处理中或已打款的申请不可删除']);
    } else {
      if (!$super && (int)$w['merchant_id'] !== $mid) j(['ok'=>0,'msg'=>'无权操作该提现记录'], 403);
    }
    $lockName = 'wd_rec_' . $id;
    if (!wd_get_lock($lockName, 20)) j(['ok'=>0,'msg'=>'该记录正在处理中，请稍后重试']);
    $res = ['ok'=>0,'msg'=>'操作失败'];
    try {
      $st->execute([$id]); $w2 = $st->fetch();
      if (!$w2) {
        $res = ['ok'=>0,'msg'=>'提现记录已不存在'];
      } else {
        $status2 = (int)$w2['status'];
        $mode2 = (string)($w2['mode'] ?? '');
        $can = false;
        if ($mode2 === 'platform') $can = ($status2 === 0) || ($super && $status2 === 3);
        else $can = ($status2 === 0);
        if (!$can) {
          $res = ['ok'=>0,'msg'=>'该记录当前状态不可删除或取消'];
        } else {
          $u = db()->prepare('DELETE FROM withdraws WHERE id=? AND status=?');
          $u->execute([$id, $status2]);
          if ($u->rowCount()) {
            $res = ['ok'=>1,'msg'=> ($mode2 === 'platform' && $status2 === 0) ? '申请已取消，额度已退回可申请余额' : '记录已删除'];
          } else {
            $res = ['ok'=>0,'msg'=>'该记录状态已变化，请刷新'];
          }
        }
      }
    } catch (Throwable $e) {
      error_log('[withdraw] delete failed id=' . $id . ': ' . $e->getMessage());
      $res = ['ok'=>0,'msg'=>'操作失败，请重试'];
    } finally {
      wd_release_lock($lockName);
    }
    j($res);
  }

  /* 拒绝平台代收申请（仅平台管理员）：status 0 -> 3，释放申请中余额 */
  if ($act === 'reject' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_super()) j(['ok'=>0,'msg'=>'只有平台管理员可以拒绝平台代收提现申请'], 403);
    $id = (int)post('id');
    $reason = trim((string)post('reason'));
    if ($reason === '') $reason = '平台审核未通过';
    $reason = mb_substr($reason, 0, 200);
    $lockName = 'wd_rec_' . $id;
    if (!wd_get_lock($lockName, 20)) j(['ok'=>0,'msg'=>'该记录正在处理中，请稍后重试']);
    $res = ['ok'=>0,'msg'=>'操作失败'];
    try {
      $st = db()->prepare('SELECT * FROM withdraws WHERE id=?'); $st->execute([$id]); $w = $st->fetch();
      if (!$w) {
        $res = ['ok'=>0,'msg'=>'提现记录不存在'];
      } elseif (($w['mode'] ?? '') !== 'platform') {
        $res = ['ok'=>0,'msg'=>'只有平台代收提现申请可以拒绝'];
      } elseif ((int)$w['status'] !== 0) {
        $res = ['ok'=>0,'msg'=>'只有待处理的申请可以拒绝'];
      } else {
        $u = db()->prepare("UPDATE withdraws SET status=3, err=? WHERE id=? AND mode='platform' AND status=0");
        $u->execute([$reason, $id]);
        $res = $u->rowCount()
          ? ['ok'=>1,'msg'=>'已拒绝该申请，额度已退回商户可申请余额']
          : ['ok'=>0,'msg'=>'该申请状态已变化，请刷新'];
      }
    } catch (Throwable $e) {
      error_log('[withdraw] reject failed id=' . $id . ': ' . $e->getMessage());
      $res = ['ok'=>0,'msg'=>'操作失败，请重试'];
    } finally {
      wd_release_lock($lockName);
    }
    j($res);
  }

  // 全局提现模式/限额仅平台管理员可改
  if ($act === 'mode' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_super()) j(['ok'=>0,'msg'=>'只有平台管理员可以切换提现模式'], 403);
    set_setting('wd_mode', post('mode') === 'manual' ? 'manual' : 'auto');
    j(['ok'=>1,'msg'=>'提现模式已切换']);
  }
  if ($act === 'cfg' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_super()) j(['ok'=>0,'msg'=>'只有平台管理员可以修改提现限额'], 403);
    set_setting('wd_min', (string)max(0.01, (float)post('wd_min', 10)));
    set_setting('wd_fee_pct', (string)max(0, (float)post('wd_fee_pct', 0)));
    j(['ok'=>1,'msg'=>'已保存']);
  }

  /* ---- 页面数据 ---- */
  $platformCollected = function_exists('merchant_uses_platform_collect') ? merchant_uses_platform_collect($mid) : false;
  $pbalC = wd_platform_balance_cents($mid);
  $pbal = [
    'earned' => $pbalC['earned'] / 100,
    'reserved' => $pbalC['reserved'] / 100,
    'paid' => $pbalC['paid'] / 100,
    'available' => $pbalC['available'] / 100,
  ];
  $hasPlatformHistory = ($pbalC['earned'] > 0 || $pbalC['reserved'] > 0 || $pbalC['paid'] > 0);
  $canApply = ($pbalC['available'] > 0 && $pbalC['available'] >= wd_min_cents());

  // 只有平台管理员才有权查看平台易支付余额；商户的钱在自己收款账户里
  $bal = $super
    ? epay_balance()
    : ['ok'=>false, 'money'=>null, 'raw'=>['msg'=>'商户货款在自己的收款账户中，请登录对应支付平台查看']];

  $st = db()->prepare('SELECT * FROM withdraws WHERE merchant_id=? ORDER BY id DESC LIMIT 100');
  $st->execute([$mid]); $list = $st->fetchAll();
  // 自有/手动台账已提现累计（平台代收已提现单独在余额面板显示）
  $st = db()->prepare("SELECT IFNULL(SUM(amount),0) s FROM withdraws WHERE merchant_id=? AND mode<>'platform' AND status=2");
  $st->execute([$mid]); $done = $st->fetch()['s'] ?? 0;

  $queue = [];
  if ($super) {
    $st = db()->prepare("SELECT w.*, m.username, m.shop_name
      FROM withdraws w LEFT JOIN merchants m ON m.id = w.merchant_id
      WHERE w.mode = 'platform'
      ORDER BY CASE WHEN w.status=0 THEN 0 WHEN w.status=1 THEN 1 WHEN w.status=2 THEN 2 ELSE 3 END, w.id DESC
      LIMIT 200");
    $st->execute(); $queue = $st->fetchAll();
  }

  // 平台管理员自己的自动/手动控件（保持原逻辑）
  $epay = function_exists('mpay_config') ? mpay_config('epay', $mid) : [];
  $autoOk = !empty($epay['enabled']);
  // 平台代收自动打款能力：走 ezfp 平台代付接口
  $pcfg = function_exists('epay_platform_cfg') ? epay_platform_cfg() : [];
  $queueAutoOk = $super && !empty($pcfg['enabled']) && !empty($pcfg['api']) && !empty($pcfg['pid']) && !empty($pcfg['key']);
  $pf = function_exists('platform_fee_cfg')
    ? platform_fee_cfg()
    : ['pct'=>(float)setting('platform_fee_pct','0'), 'side'=>(string)setting('platform_fee_side','buyer')];

  view('admin_withdraw', [
    'bal' => $bal, 'list' => $list, 'done' => $done, 'super' => $super, 'mid' => $mid,
    'platformCollected' => $platformCollected, 'pbalC' => $pbalC, 'pbal' => $pbal,
    'hasPlatformHistory' => $hasPlatformHistory, 'canApply' => $canApply,
    'queue' => $queue, 'autoOk' => $autoOk, 'queueAutoOk' => $queueAutoOk,
    'pf' => $pf, 'wdMin' => wd_min(),
  ]);
}
