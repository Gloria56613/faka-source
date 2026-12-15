<?php
/* 发货核心：扣库存/出卡密/拼模板
   状态语义：0=待支付  1=已付款待发货(库存不足等)  2=已发货完成  3=已关闭 */
function faka_fulfill(string $no, string $trade_no = ''): bool {
  db()->beginTransaction();
  $st = db()->prepare('SELECT * FROM orders WHERE no=? FOR UPDATE');
  $st->execute([$no]); $o = $st->fetch();
  if (!$o) { db()->rollBack(); return false; }

  if ((int)$o['status'] === 2) { db()->commit(); return true; }   // 已发货，幂等返回
  if ((int)$o['status'] === 3) { db()->rollBack(); return false; } // 已关闭，不再发货

  $ist = db()->prepare('SELECT * FROM order_items WHERE order_id=?'); $ist->execute([$o['id']]);
  $items = $ist->fetchAll();

  $body = '';
  $short = [];      // 库存不足的商品
  foreach ($items as $it) {
    $pst = db()->prepare('SELECT * FROM products WHERE id=?'); $pst->execute([$it['product_id']]);
    $p = $pst->fetch();
    if (!$p) continue;
    /* 订单商户必须与商品商户一致，否则拒绝发货（防止历史脏数据串台） */
    if ((int)$p['merchant_id'] !== (int)$o['merchant_id']) {
      error_log('[fulfill] merchant mismatch order=' . $no . ' omid=' . $o['merchant_id'] . ' pmid=' . $p['merchant_id']);
      db()->rollBack(); return false;
    }

    if ($p['delivery_type'] === 'card') {
      // 已经给这张订单发过的卡密（补发时不能重复占用新卡）
      $got = db()->prepare('SELECT * FROM cards WHERE order_id=? AND product_id=? AND merchant_id=?');
      $got->execute([$o['id'], (int)$p['id'], (int)$p['merchant_id']]);
      $have = $got->fetchAll();

      $need = (int)$it['qty'] - count($have);
      if ($need > 0) {
        /* 卡密必须属于该商品「和该商户」，双重条件杜绝串台扣卡 */
        $cst = db()->prepare('SELECT * FROM cards WHERE product_id=? AND merchant_id=? AND status=0
          ORDER BY id ASC LIMIT ? FOR UPDATE');
        $cst->bindValue(1, (int)$p['id']);
        $cst->bindValue(2, (int)$p['merchant_id']);
        $cst->bindValue(3, $need, PDO::PARAM_INT);
        $cst->execute();
        $fresh = $cst->fetchAll();
        if (count($fresh) < $need) {
          $short[] = $p['title'] . '（需 ' . $need . ' 张，现有 ' . count($fresh) . ' 张）';
          // 部分卡密仍先锁定给该订单，避免被其他订单抢走
          if ($fresh) {
            $ids = array_map(fn($c) => (int)$c['id'], $fresh);
            db()->prepare('UPDATE cards SET status=1, order_id=? WHERE id IN (' . implode(',', $ids) . ')')
              ->execute([$o['id']]);
            db()->prepare('UPDATE products SET sales=sales+? WHERE id=?')->execute([count($fresh), $p['id']]);
            $have = array_merge($have, $fresh);
          }
          continue;
        }
        $ids = array_map(fn($c) => (int)$c['id'], $fresh);
        db()->prepare('UPDATE cards SET status=1, order_id=? WHERE id IN (' . implode(',', $ids) . ')')
          ->execute([$o['id']]);
        db()->prepare('UPDATE products SET sales=sales+? WHERE id=?')->execute([$need, $p['id']]);
        $have = array_merge($have, $fresh);
      }

      $txt = implode("\n", array_map(fn($c) => $c['content'], $have));
      $tpl = (string)($p['template_text'] ?? '');
      // 卡密商品模板必须含 {card}，否则用户付款后看不到卡密
      if ($tpl === '' || strpos($tpl, '{card}') === false) $tpl = "{card}";
      $body .= str_replace(['{card}', '{count}', '{title}'], [$txt, $it['qty'], $p['title']], $tpl) . "\n\n";

    } elseif ($p['delivery_type'] === 'template') {
      $body .= str_replace(['{title}', '{count}', '{no}'], [$p['title'], $it['qty'], $no], (string)($p['template_text'] ?? '')) . "\n\n";
      db()->prepare('UPDATE products SET sales=sales+? WHERE id=?')->execute([$it['qty'], $p['id']]);

    } else { // manual 手动发货
      $body .= "「{$p['title']}」为人工发货商品，店主将尽快处理，可稍后在订单查询页刷新结果。\n\n";
      db()->prepare('UPDATE products SET sales=sales+? WHERE id=?')->execute([$it['qty'], $p['id']]);
    }
  }

  $tn = $trade_no !== '' ? $trade_no : (string)$o['trade_no'];

  if ($short) {
    // 钱已到账但货不全：落「已付款待补发」，绝不停在待支付（否则用户重复付款会被平台拒）
    db()->prepare("UPDATE orders SET status=1, paid_verified=1, trade_no=?, paid_at=IFNULL(paid_at,NOW()), result_html=? WHERE id=?")
      ->execute([$tn, "【已付款 · 库存不足待补发】缺货：" . implode('；', $short) . "\n店主补货后会自动补发，也可联系店主。", $o['id']]);
    db()->commit();
    return false;
  }

  $result = trim($body) ?: '支付成功，等待店主处理。';
  db()->prepare("UPDATE orders SET status=2, paid_verified=1, trade_no=?, result_html=?, paid_at=IFNULL(paid_at,NOW()) WHERE id=?")
    ->execute([$tn, $result, $o['id']]);
  db()->commit();

  // 发货完成 → 给买家预留邮箱发交付凭证 + 给店主发新单通知
  try {
    if (function_exists('mail_after_fulfill') && mail_on()) {
      $m = mail_after_fulfill($no);
      if (empty($m['ok'])) error_log('[mail] ' . $no . ' ' . ($m['msg'] ?? ''));
      else foreach (($m['result'] ?? []) as $k => $r) {
        if (empty($r['ok'])) error_log("[mail] $no $k: " . ($r['msg'] ?? ''));
      }
    }
  } catch (Throwable $e) { error_log('[mail] ' . $e->getMessage()); }

  return true;
}

/* 补发：已付款但卡密不全的订单，补货后调用 */
function faka_redeliver(string $no): array {
  $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
  if (!$o) return ['ok' => 0, 'msg' => '订单不存在'];
  if ((int)$o['status'] === 2) return ['ok' => 1, 'msg' => '该单已发货，无需补发'];
  if ((int)$o['status'] === 3) return ['ok' => 0, 'msg' => '该单已关闭'];
  if ((int)$o['status'] === 0) return ['ok' => 0, 'msg' => '该单尚未付款，不能补发'];
  $ok = faka_fulfill($no, (string)$o['trade_no']);
  $st->execute([$no]); $o2 = $st->fetch();
  if ($ok && (int)$o2['status'] === 2) return ['ok' => 1, 'msg' => '补发成功，卡密已生成'];
  return ['ok' => 0, 'msg' => trim(strip_tags((string)($o2['result_html'] ?? '补发失败')))];
}
