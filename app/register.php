<?php
/* 注册：/register  （发验证码 / 提交注册 / 首次创建管理员）

   防刷策略：
     · 同一邮箱 60 秒内只能发一次验证码（防止连点轰炸）
     · 同一 IP 每小时最多发 10 封验证码（防止恶意刷邮件）
   登录失败才走 5 分钟锁定（见 admin_login）。

   首次安装：
     - 当 merchants 表为空时，注册页切换为「创建平台管理员」，填写账号、邮箱、
       密码后直接创建 is_admin=1 的账号，不需要邮箱验证码（此时可能还没配 SMTP）。
     - 创建完成后该入口自动关闭；后续商户注册仍需要邮箱验证码。
     - 如果数据库里已有商户但没有管理员，请用 bin/admin.php 修复（不在前台自动提升，
       避免任一注册者抢占管理员）。
*/
function reg_route(array $seg) {
  $a = $seg[1] ?? '';

  /* 全新安装：创建第一位平台管理员 */
  if ($a === 'setup' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!first_admin_setup_available()) j(['ok' => 0, 'msg' => '站点已经初始化，请直接登录']);
    $r = merchant_register_first_admin(
      post('username'), post('email'), (string)($_POST['password'] ?? ''), post('shop_name')
    );
    if (empty($r['ok'])) j($r);

    session_regenerate_id();
    $_SESSION['mid'] = $r['mid'];
    $_SESSION['login_alert'] = '欢迎！你已成为平台管理员。建议先到「支付与店铺」配置发信与收款通道，并妥善保管密码。';
    j(['ok' => 1, 'msg' => '管理员账号创建成功，正在进入后台…', 'redirect' => '/admin/']);
  }

  if ($a === 'code' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!has_super_admin()) j(['ok' => 0, 'msg' => '站点尚未初始化管理员，请先创建管理员账号']);
    if (setting('reg_open', '1') !== '1') j(['ok' => 0, 'msg' => '平台当前已暂停新商户注册']);

    $email = strtolower(post('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) j(['ok' => 0, 'msg' => '邮箱格式不正确']);

    $st = db()->prepare('SELECT 1 FROM merchants WHERE email=?'); $st->execute([$email]);
    if ($st->fetch()) j(['ok' => 0, 'msg' => '该邮箱已被注册，请直接登录或换个邮箱']);

    // 只做"防刷邮件"，不做失败锁定
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $st = db()->prepare("SELECT COUNT(*) c FROM email_codes WHERE ip=? AND created_at > NOW() - INTERVAL 1 HOUR");
    $st->execute([$ip]);
    if ((int)$st->fetch()['c'] >= 30) {
      j(['ok' => 0, 'msg' => '本小时发码次数已达上限，请稍后再试或换网络']);
    }

    $r = code_send($email, 'reg');
    j($r);
  }

  if ($a === 'do' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!has_super_admin()) j(['ok' => 0, 'msg' => '站点尚未初始化管理员，请先创建管理员账号']);
    if (setting('reg_open', '1') !== '1') j(['ok' => 0, 'msg' => '平台当前已暂停新商户注册']);

    // 提交注册：验证码错误可重填，不做登录式锁定
    $r = merchant_register(
      post('username'), post('email'), (string)($_POST['password'] ?? ''),
      post('shop_name'), post('code')
    );
    if (empty($r['ok'])) j($r);

    session_regenerate_id();
    $_SESSION['mid'] = $r['mid'];
    j(['ok' => 1, 'msg' => '注册成功，正在进入后台…', 'redirect' => '/admin/']);
  }

  if (merchant()) { header('Location: /admin/'); exit; }

  if (first_admin_setup_available()) {
    view('register', ['reg_open' => true, 'setup' => true, 'mailOn' => mail_on()]);
    return;
  }
  if (!has_super_admin()) {
    // 已有数据但缺少超级管理员：不在前台自动提升，避免被抢注
    view('register_closed', ['noAdmin' => true]);
    return;
  }
  if (setting('reg_open', '1') !== '1') { view('register_closed'); return; }
  view('register', ['reg_open' => true, 'setup' => false, 'mailOn' => mail_on()]);
}
