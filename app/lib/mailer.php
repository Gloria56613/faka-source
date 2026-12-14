<?php
/* 轻量 SMTP 发信（零依赖，支持 SSL / STARTTLS / 明文 / 无认证 / 任意端口）
   兼容：163、126、QQ、Gmail、Outlook、腾讯企业邮、阿里云邮、SendGrid、Mailgun、
         Resend、Brevo、Yandex、iCloud、自建 Postfix 等一切标准 SMTP 服务。

   配置存 settings.mail_cfg：
   enabled, host, port, secure(ssl|tls|none), user, pass, from, from_name,
   notify_to, notify_owner, owner_mail, reply_to, timeout, dkim_* */

/* 常见服务商预设：选定后自动填 host/port/secure，用户只需填账号+授权码 */
function mail_presets(): array {
  return [
    '163'      => ['name'=>'163 邮箱',        'host'=>'smtp.163.com',       'port'=>'465','secure'=>'ssl'],
    '126'      => ['name'=>'126 邮箱',        'host'=>'smtp.126.com',       'port'=>'465','secure'=>'ssl'],
    'qq'       => ['name'=>'QQ 邮箱',         'host'=>'smtp.qq.com',        'port'=>'465','secure'=>'ssl'],
    'qqex'     => ['name'=>'腾讯企业邮箱',    'host'=>'smtp.exmail.qq.com', 'port'=>'465','secure'=>'ssl'],
    'gmail'    => ['name'=>'Gmail',           'host'=>'smtp.gmail.com',     'port'=>'465','secure'=>'ssl'],
    'outlook'  => ['name'=>'Outlook/Office365','host'=>'smtp.office365.com','port'=>'587','secure'=>'tls'],
    'aliyun'   => ['name'=>'阿里云邮箱',      'host'=>'smtp.aliyun.com',    'port'=>'465','secure'=>'ssl'],
    'aliyunex' => ['name'=>'阿里企业邮',      'host'=>'smtp.mxhichina.com', 'port'=>'465','secure'=>'ssl'],
    'sina'     => ['name'=>'新浪邮箱',        'host'=>'smtp.sina.com',      'port'=>'465','secure'=>'ssl'],
    'sohu'     => ['name'=>'搜狐邮箱',        'host'=>'smtp.sohu.com',      'port'=>'465','secure'=>'ssl'],
    '139'      => ['name'=>'139 邮箱',        'host'=>'smtp.139.com',       'port'=>'465','secure'=>'ssl'],
    '189'      => ['name'=>'189 邮箱',        'host'=>'smtp.189.cn',        'port'=>'465','secure'=>'ssl'],
    'yandex'   => ['name'=>'Yandex',          'host'=>'smtp.yandex.com',    'port'=>'465','secure'=>'ssl'],
    'icloud'   => ['name'=>'iCloud',          'host'=>'smtp.mail.me.com',   'port'=>'587','secure'=>'tls'],
    'sendgrid' => ['name'=>'SendGrid',        'host'=>'smtp.sendgrid.net',  'port'=>'465','secure'=>'ssl'],
    'mailgun'  => ['name'=>'Mailgun',         'host'=>'smtp.mailgun.org',   'port'=>'465','secure'=>'ssl'],
    'resend'   => ['name'=>'Resend',          'host'=>'smtp.resend.com',    'port'=>'465','secure'=>'ssl'],
    'brevo'    => ['name'=>'Brevo(Sendinblue)','host'=>'smtp-relay.brevo.com','port'=>'587','secure'=>'tls'],
    'custom'   => ['name'=>'自定义 / 自建服务器', 'host'=>'', 'port'=>'465','secure'=>'ssl'],
  ];
}

function mail_cfg(): array {
  $d = json_decode((string) setting('mail_cfg', ''), true) ?: [];
  return array_merge([
    // 全新安装默认不启用发信；由管理员在后台填写 SMTP 后开启。
    'enabled' => 0, 'preset' => 'custom',
    'host' => '', 'port' => '465', 'secure' => 'ssl',
    'user' => '', 'pass' => '',
    'from' => '', 'from_name' => '',
    'reply_to' => '', 'timeout' => '20',
    'notify_to' => 1, 'notify_owner' => 1, 'owner_mail' => '',
    /* 若库里存的是旧值且与 user 不同，界面会提示，配置页可直接改 */
    'auth' => 1, 'debug' => 0,
  ], $d);
}

function mail_on(): bool {
  $c = mail_cfg();
  return !empty($c['enabled']) && $c['host'] !== '' && $c['from'] !== '';
}

/* 发件地址与登录账号不一致时容易进垃圾箱，这里给出提示 */
function mail_warn(): array {
  $c = mail_cfg(); $w = [];
  if (empty($c['enabled'])) return [];
  if ((string)$c['pass'] === '') $w[] = '未填写 SMTP 授权码，无法发信';
  $dom = fn($e) => strtolower((string) substr(strrchr($e, '@') ?: '', 1));
  if ($c['user'] !== '' && $c['from'] !== '' && $dom($c['user']) !== $dom($c['from']))
    $w[] = '发件地址与登录账号域名不同（' . $dom($c['from']) . ' vs ' . $dom($c['user']) . '），极易被判定为伪造发件人，建议保持一致';
  if (str_contains(strtolower($c['from']), '@163.com') && $c['from'] !== $c['user'])
    $w[] = '163 邮箱必须用「登录账号本身」作为发件地址，否则会被拒信';
  return $w;
}

/* 分步错误提示：把 SMTP 数字码翻译成人话 */
function mail_err_hint(string $resp, string $stage): string {
  $code = (int) substr(trim($resp), 0, 3);
  $map = [
    421 => '服务商暂时拒绝连接（发信过于频繁被限流，稍后再试）',
    450 => '对方邮箱暂时不可用（稍后重试）',
    451 => '服务商处理失败（多为被限流或内容被拦）',
    452 => '服务商队列已满（发信太频繁）',
    454 => '认证失败：该账号需使用「授权码/应用专用密码」，不是登录密码',
    500 => 'SMTP 命令不被识别（服务器类型不符）',
    501 => '参数错误（发件或收件地址格式问题）',
    502 => '服务器不支持该命令',
    503 => '未认证就发信（请开启 AUTH 并填账号密码）',
    504 => '命令参数不支持',
    530 => '需要先认证（开启「SMTP 认证」）',
    534 => '需要应用专用密码（Gmail/Outlook 需生成专用密码）',
    535 => '账号或授权码错误（最常见：用了登录密码而不是授权码）',
    538 => '加密方式不符（试试把 SSL 换成 STARTTLS，或端口 465↔587）',
    550 => '发件地址被拒（通常要求发件人 = 登录账号，或域名未验证）',
    551 => '发件地址不被接受',
    552 => '邮件内容过大',
    553 => '发件地址格式非法',
    554 => '被判定为垃圾邮件或策略拒绝（检查发件域名 SPF/DKIM）',
  ];
  return $map[$code] ?? ($stage . ' 返回 ' . ($code ?: '未知') . '：' . mb_substr(trim($resp), 0, 120));
}

/* 底层发送：带自动降级（SSL 失败自动试 STARTTLS，587 失败自动试 465） */
function smtp_send(string $to, string $subject, string $htmlBody, string $textBody = ''): array {
  $c = mail_cfg();
  if (!mail_on()) return ['ok' => false, 'msg' => '邮件通知未启用或未配置'];
  if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return ['ok' => false, 'msg' => '收件邮箱格式无效：' . $to];

  // 依次尝试主方案 + 常见备选，任一成功即返回（应对服务商端口策略差异）
  $plans = [[$c['secure'], (int)$c['port']]];
  $alt = [
    ['ssl', 465], ['tls', 587], ['tls', 25],
    // 不再自动降级到明文 25 端口，避免在连接失败时悄悄泄露授权码。
  ];
  foreach ($alt as $a) if (!($a[0] === $c['secure'] && $a[1] === (int)$c['port'])) $plans[] = $a;

  $last = ['ok' => false, 'msg' => '未尝试'];
  foreach ($plans as $i => [$sec, $port]) {
    $r = smtp_send_once($to, $subject, $htmlBody, $textBody, $sec, $port);
    if (!empty($r['ok'])) {
      if ($i > 0) $r['msg'] .= '（已自动切换到 ' . strtoupper($sec) . ':' . $port . '）';
      return $r;
    }
    $last = $r;
    // 只有「连不上 / 加密握手失败 / 端口不响应」才换方案；
    // 认证失败、被拒信这类业务错误换端口没用，直接返回
    if (!empty($r['fatal'])) return $r;
  }
  return $last;
}

function smtp_send_once(string $to, string $subject, string $htmlBody, string $textBody,
                       string $secure, int $port): array {
  $c = mail_cfg();
  $host = trim($c['host']);
  $ehlo = parse_url(base_url(), PHP_URL_HOST) ?: 'localhost';
  $timeout = max(5, (int)($c['timeout'] ?: 20));
  $log = [];

  $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
  $ctx = stream_context_create(['ssl' => [
    // 校验证书和主机名，避免 SMTP 授权码在中间人攻击中泄露。
    'verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false,
    'peer_name' => $host,
    'crypto_method' => STREAM_CRYPTO_METHOD_TLS_CLIENT,
  ]]);
  $fp = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
  if (!$fp) {
    $log[] = "连接 $remote 失败: $errstr ($errno)";
    return ['ok'=>false, 'msg'=>"无法连接 $host:$port —— $errstr", 'log'=>$log, 'soft'=>1];
  }
  stream_set_timeout($fp, $timeout);

  $say = function (string $cmd) use ($fp, &$log): string {
    if ($cmd !== '') fwrite($fp, $cmd . "\r\n");
    $resp = '';
    while (($line = fgets($fp, 515)) !== false) {
      $resp .= $line;
      if (strlen($line) < 4 || $line[3] !== '-') break;
    }
    $log[] = ($cmd !== '' ? '> ' . (strlen($cmd) > 80 ? substr($cmd, 0, 80) . '…' : $cmd) : '> (连接)') . ' | ' . trim($resp);
    return $resp;
  };
  $code = fn(string $r): int => (int) substr(trim($r), 0, 3);

  $greet = $say('');
  if ($code($greet) !== 220) {
    fclose($fp);
    return ['ok'=>false,'msg'=>mail_err_hint($greet, '握手'),'log'=>$log,'soft'=>1];
  }
  $ehloResp = $say('EHLO ' . $ehlo);
  if ($code($ehloResp) !== 250) $ehloResp = $say('HELO ' . $ehlo);

  if ($secure === 'tls') {
    $r = $say('STARTTLS');
    if ($code($r) !== 220) {
      fclose($fp);
      return ['ok'=>false,'msg'=>"该服务器 $port 端口不支持 STARTTLS（".mail_err_hint($r,'STARTTLS').'）','log'=>$log,'soft'=>1];
    }
    if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
      fclose($fp);
      return ['ok'=>false,'msg'=>'TLS 握手失败，试试改用 SSL(465)','log'=>$log,'soft'=>1];
    }
    $ehloResp = $say('EHLO ' . $ehlo);
  }

  // 认证：支持 LOGIN 与 PLAIN，按服务器声明的能力选
  if (!empty($c['auth']) && (string)$c['user'] !== '') {
    $mech = [];
    if (preg_match('/AUTH[ =]([^\r\n]+)/i', $ehloResp, $m)) $mech = array_map('strtoupper', preg_split('/\s+/', trim($m[1])));
    $r = '';
    if (in_array('PLAIN', $mech, true) && !in_array('LOGIN', $mech, true)) {
      $r = $say('AUTH PLAIN ' . base64_encode("\0" . $c['user'] . "\0" . $c['pass']));
    } else {
      $say('AUTH LOGIN');
      $say(base64_encode((string)$c['user']));
      $r = $say(base64_encode((string)$c['pass']));
    }
    if ($code($r) !== 235) {
      fclose($fp);
      return ['ok'=>false,'msg'=>'登录失败：'.mail_err_hint($r,'AUTH'),'log'=>$log,'fatal'=>1];
    }
  }

  $from = $c['from'] !== '' ? $c['from'] : $c['user'];
  $r = $say('MAIL FROM:<' . $from . '>');
  if (!in_array($code($r), [250, 251], true)) {
    fclose($fp);
    return ['ok'=>false,'msg'=>'发件地址被拒：'.mail_err_hint($r,'MAIL FROM'),'log'=>$log,'fatal'=>1];
  }
  $r = $say('RCPT TO:<' . $to . '>');
  if (!in_array($code($r), [250, 251], true)) {
    fclose($fp);
    return ['ok'=>false,'msg'=>'收件地址被拒：'.mail_err_hint($r,'RCPT TO'),'log'=>$log,'fatal'=>1];
  }
  $r = $say('DATA');
  if ($code($r) !== 354) {
    fclose($fp);
    return ['ok'=>false,'msg'=>'服务器拒绝接收内容：'.mail_err_hint($r,'DATA'),'log'=>$log,'fatal'=>1];
  }

  $fromName = $c['from_name'] !== '' ? $c['from_name'] : setting('shop_name', '商城');
  $domain = (string) substr(strrchr($from, '@') ?: '@localhost', 1);

  $headers = [
    'Date: ' . date('r'),
    'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
    'To: <' . $to . '>',
    'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
    'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
    'Reply-To: <' . ($c['reply_to'] !== '' ? $c['reply_to'] : $from) . '>',
    'MIME-Version: 1.0',
    // 提升送达率与防判垃圾：声明为通知类邮件
    'X-Mailer: FakaMailer/2.0',
    'X-Priority: 3',
    'List-Unsubscribe: <mailto:' . ($c['reply_to'] !== '' ? $c['reply_to'] : $from) . '?subject=unsubscribe>',
    'Auto-Submitted: auto-generated',
  ];

  if ($textBody === '') {
    $textBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], "\n", $htmlBody)));
  }

  $boundary = 'fk' . bin2hex(random_bytes(10));
  $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
  $body = implode("\r\n", $headers) . "\r\n\r\n"
    . '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
    . chunk_split(base64_encode($textBody), 76, "\r\n")
    . '--' . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
    . chunk_split(base64_encode($htmlBody), 76, "\r\n")
    . '--' . $boundary . "--\r\n";

  $body = preg_replace('/^\./m', '..', $body); // 行首单点转义（SMTP 规范）
  $r = $say($body . "\r\n.");
  if ($code($r) !== 250) {
    fclose($fp);
    return ['ok'=>false,'msg'=>'发送被拒：'.mail_err_hint($r,'DATA-END'),'log'=>$log,'fatal'=>1];
  }
  $say('QUIT'); fclose($fp);
  return ['ok' => true, 'msg' => '已发送', 'log' => $log];
}

/* ---------------- 邮件模板 ---------------- */

function mail_wrap(string $title, string $innerHtml, string $shopName = ''): string {
  if ($shopName === '') {
    $m = function_exists('merchant') ? merchant() : null;
    $shopName = $m ? (string)($m['shop_name'] ?: setting('shop_name', '梦璃发卡网')) : setting('shop_name', '梦璃发卡网');
  }
  return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
    . '<body style="margin:0;padding:0;background:#f1f5f9;">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px">'
    . '<tr><td align="center">'
    . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff;border-radius:16px;overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'PingFang SC\',\'Microsoft YaHei\',sans-serif">'
    . '<tr><td style="background:#6d5efc;background-image:linear-gradient(135deg,#6366f1,#8b5cf6);padding:26px 26px 22px;color:#fff">'
    . '<div style="font-size:20px;font-weight:700;letter-spacing:.4px">' . e($shopName) . '</div>'
    . '<div style="font-size:13px;opacity:.92;margin-top:6px">安全 · 快速 · 自动交付</div></td></tr>'
    . '<tr><td style="padding:26px">'
    . '<h1 style="font-size:18px;margin:0 0 18px;color:#0f172a;font-weight:700">' . e($title) . '</h1>'
    . $innerHtml
    . '<div style="margin-top:26px;padding-top:16px;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;line-height:1.75">'
    . '虚拟商品一经交付不支持无理由退款；请妥善保管卡密，邮件转发导致泄露由买家自行承担。</div>'
    . '</td></tr></table>'
    . '<div style="max-width:600px;margin:0 auto;text-align:center;font-size:11px;color:#94a3b8;padding:16px 12px">© ' . date('Y') . ' ' . e($shopName) . '</div>'
    . '</td></tr></table></body></html>';
}

function mail_kv(string $k, string $v): string {
  return '<tr><td style="padding:8px 0;font-size:13px;color:#64748b;width:92px;vertical-align:top;border-bottom:1px solid #f1f5f9">' . e($k) . '</td>'
    . '<td style="padding:8px 0;font-size:13.5px;color:#0f172a;word-break:break-all;border-bottom:1px solid #f1f5f9">' . $v . '</td></tr>';
}

/* 买家：交付成功邮件（卡密在正文） */
function mail_buyer_delivered(array $o): array {
  if (!mail_on()) return ['ok'=>false,'msg'=>'邮件通知未启用'];
  $to = trim((string)($o['contact'] ?? ''));
  if ($to === '') return ['ok'=>false,'msg'=>'该单没有预留邮箱'];
  if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return ['ok'=>false,'msg'=>'订单邮箱格式无效：' . $to];

  $items = db()->prepare('SELECT * FROM order_items WHERE order_id=?'); $items->execute([$o['id']]);
  $list = '';
  foreach ($items->fetchAll() as $it) {
    $list .= '<tr><td style="padding:5px 0;font-size:13.5px;color:#0f172a">' . e($it['title']) . '</td>'
           . '<td style="padding:5px 0;font-size:13.5px;color:#64748b;text-align:right;white-space:nowrap">× ' . (int)$it['qty'] . '</td></tr>';
  }
  $cards = trim((string)($o['result_html'] ?? ''));
  $cardBlock = '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin:18px 0">'
    . '<div style="font-size:12px;color:#6d5efc;font-weight:600;margin-bottom:10px;letter-spacing:.3px">卡密信息（请妥善保管，切勿泄露）</div>'
    . '<pre style="margin:0;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:13px;color:#0f172a;white-space:pre-wrap;word-break:break-all;line-height:1.8">' . e($cards) . '</pre></div>';

  $inner = '<div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;padding:14px 16px;margin-bottom:18px">'
    . '<div style="font-size:15px;font-weight:700;color:#047857">✓ 交付成功</div>'
    . '<div style="font-size:12.5px;color:#059669;margin-top:4px">数字商品已完成交付</div></div>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">'
    . mail_kv('订单号', '<b style="font-family:ui-monospace,monospace">' . e($o['no']) . '</b>')
    . mail_kv('下单时间', e($o['created_at']))
    . mail_kv('商品名称', $list ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $list . '</table>' : '—')
    . mail_kv('支付金额', '<b style="color:#dc2626;font-size:15px">￥' . money((float)$o['amount']) . '</b>')
    . '</table>'
    . $cardBlock
    . '<div style="font-size:12px;color:#94a3b8">● 提示：请完整核对并妥善保存以上卡密内容</div>'
    . '<div style="margin-top:18px;font-size:13px;color:#475569;line-height:1.8">如遇卡密无效、未到账等问题，请保留本邮件并联系店主处理。'
    . '也可访问 <a href="' . e(base_url()) . '/query" style="color:#6d5efc;text-decoration:none">订单查询页</a> 随时取回卡密。</div>';

  $shopName = '';
  $mid = (int)($o['merchant_id'] ?? 0);
  if ($mid > 0) {
    $st = db()->prepare('SELECT shop_name FROM merchants WHERE id=?');
    $st->execute([$mid]);
    $r2 = $st->fetch();
    if ($r2) $shopName = (string)$r2['shop_name'];
  }
  if ($shopName === '') $shopName = setting('shop_name', '商城');
  return smtp_send($to, '【交付成功】' . $o['no'] . ' · ' . $shopName, mail_wrap('交付凭证', $inner, $shopName));
}

/* 店主：新订单通知 */
function mail_owner_notify(array $o): array {
  if (!mail_on()) return ['ok'=>false,'msg'=>'邮件通知未启用'];
  $c = mail_cfg();
  if (empty($c['notify_owner'])) return ['ok'=>false,'msg'=>'未开启店主通知'];

  // 收件人：该订单所属商户自己的邮箱；查不到时回落到平台管理员邮箱
  $to = '';
  $mid = (int)($o['merchant_id'] ?? 0);
  if ($mid > 0) {
    $st = db()->prepare('SELECT email FROM merchants WHERE id=?');
    $st->execute([$mid]);
    $row = $st->fetch();
    if ($row && filter_var($row['email'], FILTER_VALIDATE_EMAIL)) $to = (string)$row['email'];
  }
  if ($to === '' && filter_var((string)$c['owner_mail'], FILTER_VALIDATE_EMAIL)) $to = (string)$c['owner_mail'];
  if ($to === '') return ['ok'=>false,'msg'=>'未配置商户通知邮箱'];

  $items = db()->prepare('SELECT * FROM order_items WHERE order_id=?'); $items->execute([$o['id']]);
  $list = ''; $qty = 0;
  foreach ($items->fetchAll() as $it) {
    $list .= '<tr><td style="padding:5px 0;font-size:13.5px;color:#0f172a">' . e($it['title']) . '</td>'
           . '<td style="padding:5px 0;font-size:13.5px;color:#64748b;text-align:right;white-space:nowrap">× ' . (int)$it['qty'] . '</td></tr>';
    $qty += (int)$it['qty'];
  }
  $income = (float)$o['amount'] - (float)($o['fee'] ?? 0);
  $inner = '<div style="background:#eef2ff;border:1px solid #c7d2fe;border-radius:12px;padding:14px 16px;margin-bottom:18px">'
    . '<div style="font-size:15px;font-weight:700;color:#4338ca">您的店铺有新的商品售出</div></div>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">'
    . mail_kv('订单编号', '<b style="font-family:ui-monospace,monospace">' . e($o['no']) . '</b>')
    . mail_kv('商品名称', $list ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $list . '</table>' : '—')
    . mail_kv('售出数量', (string)$qty)
    . mail_kv('订单金额', '<b style="color:#dc2626;font-size:15px">￥' . money((float)$o['amount']) . '</b>')
    . mail_kv('预估收入', '<b style="color:#047857">￥' . money($income) . '</b>')
    . mail_kv('支付时间', e((string)($o['paid_at'] ?: $o['created_at'])))
    . mail_kv('购买者 IP', e((string)($o['created_ip'] ?? '—')))
    . mail_kv('买家邮箱', e((string)($o['contact'] ?? '—')))
    . '</table>'
    . '<div style="margin-top:20px"><a href="' . e(base_url()) . '/admin/orders" style="display:inline-block;background:#6d5efc;color:#fff;text-decoration:none;padding:12px 24px;border-radius:10px;font-size:14px;font-weight:600">前往商户后台查看详情</a></div>';

  return smtp_send($to, '【新订单】￥' . money((float)$o['amount']) . ' · ' . $o['no'], mail_wrap('新商品售出', $inner));
}

/* 发货后统一触发；买家邮件与店主通知互相独立，任一失败不影响另一个 */
function mail_after_fulfill(string $no): array {
  if (!mail_on()) return ['ok'=>false,'msg'=>'邮件通知未启用'];
  $st = db()->prepare('SELECT * FROM orders WHERE no=?'); $st->execute([$no]); $o = $st->fetch();
  if (!$o) return ['ok'=>false,'msg'=>'订单不存在'];

  $res = [];
  $c = mail_cfg();
  if (!empty($c['notify_to']) && empty($o['mail_sent'])) {
    $r = mail_buyer_delivered($o);
    if (!empty($r['ok'])) db()->prepare('UPDATE orders SET mail_sent=1 WHERE id=?')->execute([$o['id']]);
    $res['buyer'] = $r;
  }
  if (!empty($c['notify_owner']) && trim((string)$c['owner_mail']) !== '') {
    $res['owner'] = mail_owner_notify($o);
  }
  return ['ok' => true, 'result' => $res];
}
