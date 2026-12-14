<?php
/* 计划任务：1) 支付中订单自动查单补发货 2) 超时未付自动关单。cron 每 5 分钟。 */
require dirname(__DIR__) . '/app/bootstrap.php';

// 补单：10 分钟前 ~ 24 小时内、走线上通道、仍未支付的
$st = db()->prepare("SELECT * FROM orders WHERE status=0 AND pay_method<>'offline'
  AND created_at BETWEEN NOW() - INTERVAL 24 HOUR AND NOW() - INTERVAL 60 SECOND
  ORDER BY id DESC LIMIT 50");
$st->execute();
$n = 0;
foreach ($st->fetchAll() as $o) {
  try { @pay_poll($o); } catch (Throwable $e) { error_log('[cron] poll ' . $o['no'] . ': ' . $e->getMessage()); }
  $c = db()->prepare('SELECT status FROM orders WHERE id=?'); $c->execute([$o['id']]);
  if ((int)$c->fetch()['status'] >= 1) $n++;
}
// 关单：超过 2 小时未支付
$cl = db()->prepare("UPDATE orders SET status=3, closed_reason='超时未支付自动关闭' WHERE status=0 AND pay_method<>'offline' AND created_at < NOW() - INTERVAL 2 HOUR");
$cl->execute();
// 自动补发：已付款但库存不足待补发的订单，库存补齐后自动补
$rd = db()->prepare("SELECT no FROM orders WHERE status=1 ORDER BY id DESC LIMIT 30");
$rd->execute(); $fixed = 0;
foreach ($rd->fetchAll() as $row) {
  $r = faka_redeliver($row['no']);
  if (!empty($r['ok'])) $fixed++;
}
// 限流表清理
db()->exec('DELETE FROM rate WHERE ts < NOW() - INTERVAL 1 DAY');
// 拉黑记录自动清理（失败 >=20 次的惯犯永不清理）
if (function_exists('ip_cleanup')) {
  $ipc = ip_cleanup(20, false);
  $cleanup = " ip_clean=" . $ipc['blocks'] . "/" . $ipc['offense'] . " keep=" . $ipc['skipped'];
} else { $cleanup = ''; }
echo date('c') . " poll_done=$n closed=" . $cl->rowCount() . " redelivered=$fixed" . ($cleanup ?? '') . "\n";
