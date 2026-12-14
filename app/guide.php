<?php
/* 收款配置指引：/admin/guide —— 商户照着填，钱才不会进错账户 */
function admin_guide() {
  $m = merchant();
  $ch = channels_all();
  $g = pay_config('epay');
  $platPid = (string)($g['pid'] ?? '');
  view('admin_guide', [
    'ch' => $ch,
    'm'  => $m,
    'platPid' => $platPid,
    'super' => is_super(),
  ]);
}
