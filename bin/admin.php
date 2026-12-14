#!/usr/bin/env php
<?php
/**
 * 管理员账号命令行工具（仅在服务器上运行）
 * 用法：
 *   php bin/admin.php list
 *   php bin/admin.php promote <username>                 # 把已有账号设为平台管理员
 *   php bin/admin.php create-admin <username> <email> [password] [shop_name]
 *   php bin/admin.php reset-password <username> [password]
 *
 * 密码建议在终端中输入（留空会提示输入），不要把密码写进脚本或提交到仓库。
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

function usage(): void {
    echo "用法：\n";
    echo "  php bin/admin.php list\n";
    echo "  php bin/admin.php promote <username>\n";
    echo "  php bin/admin.php create-admin <username> <email> [password] [shop_name]\n";
    echo "  php bin/admin.php reset-password <username> [password]\n";
}

function ask_password(string $label = '请输入密码（至少 8 位，输入时不回显）：'): string {
    if (function_exists('shell_exec')) {
        @shell_exec('stty -echo 2>/dev/null');
    }
    echo $label;
    $line = fgets(STDIN);
    if (function_exists('shell_exec')) {
        @shell_exec('stty echo 2>/dev/null');
    }
    echo "\n";
    return trim((string)$line);
}

$cmd = $argv[1] ?? '';
try {
    if ($cmd === 'list') {
        $rows = db()->query('SELECT id,username,email,is_admin,status,created_at FROM merchants ORDER BY is_admin DESC,id ASC')->fetchAll();
        foreach ($rows as $r) {
            printf("#%d %-20s %-30s admin=%d status=%d created=%s\n",
                (int)$r['id'], (string)$r['username'], (string)$r['email'],
                (int)$r['is_admin'], (int)$r['status'], (string)$r['created_at']);
        }
        exit(0);
    }

    if ($cmd === 'promote') {
        $username = trim((string)($argv[2] ?? ''));
        if ($username === '') { usage(); exit(1); }
        $st = db()->prepare('SELECT id FROM merchants WHERE username=?');
        $st->execute([$username]);
        $row = $st->fetch();
        if (!$row) { fwrite(STDERR, "账号不存在：{$username}\n"); exit(1); }
        db()->prepare('UPDATE merchants SET is_admin=1 WHERE id=?')->execute([(int)$row['id']]);
        echo "已把 {$username} 设为平台管理员。\n";
        exit(0);
    }

    if ($cmd === 'create-admin') {
        $username = trim((string)($argv[2] ?? ''));
        $email = strtolower(trim((string)($argv[3] ?? '')));
        $password = trim((string)($argv[4] ?? ''));
        $shopName = trim((string)($argv[5] ?? ''));
        if ($username === '' || $email === '') { usage(); exit(1); }
        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) { fwrite(STDERR, "账号格式不正确（3-20 位字母、数字或下划线）。\n"); exit(1); }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "邮箱格式不正确。\n"); exit(1); }
        if ($password === '') $password = ask_password();
        if (strlen($password) < 8) { fwrite(STDERR, "管理员密码至少 8 位。\n"); exit(1); }
        if ($shopName === '') $shopName = $username . '的小店';
        if (mb_strlen($shopName) > 30) { fwrite(STDERR, "店铺名称最多 30 字。\n"); exit(1); }

        $st = db()->prepare('SELECT 1 FROM merchants WHERE username=?'); $st->execute([$username]);
        if ($st->fetch()) { fwrite(STDERR, "账号已存在：{$username}\n"); exit(1); }
        $st = db()->prepare('SELECT 1 FROM merchants WHERE email=?'); $st->execute([$email]);
        if ($st->fetch()) { fwrite(STDERR, "邮箱已存在：{$email}\n"); exit(1); }

        $slug = slug_make($username);
        db()->beginTransaction();
        db()->prepare('INSERT INTO merchants(username,pass_hash,email,email_verified,shop_name,slug,status,is_admin,reg_ip,created_at)
          VALUES(?,?,?,0,?,?,1,1,?,NOW())')
          ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $email, $shopName, $slug, 'cli']);
        $mid = (int)db()->lastInsertId();
        db()->prepare('INSERT INTO categories(merchant_id,name,sort,hidden) VALUES(?,?,?,0)')
          ->execute([$mid, '默认分类', 100]);
        db()->commit();
        echo "管理员已创建：{$username}（ID {$mid}，店铺 /s/{$slug}）。\n";
        exit(0);
    }

    if ($cmd === 'reset-password') {
        $username = trim((string)($argv[2] ?? ''));
        if ($username === '') { usage(); exit(1); }
        $st = db()->prepare('SELECT id FROM merchants WHERE username=?');
        $st->execute([$username]);
        $row = $st->fetch();
        if (!$row) { fwrite(STDERR, "账号不存在：{$username}\n"); exit(1); }
        $password = trim((string)($argv[3] ?? ''));
        if ($password === '') $password = ask_password();
        if (strlen($password) < 8) { fwrite(STDERR, "新密码至少 8 位。\n"); exit(1); }
        db()->prepare('UPDATE merchants SET pass_hash=? WHERE id=?')
          ->execute([password_hash($password, PASSWORD_DEFAULT), (int)$row['id']]);
        echo "已重置 {$username} 的密码。如该账号当前已登录，建议让旧会话退出。\n";
        exit(0);
    }

    usage();
    exit(1);
} catch (Throwable $e) {
    fwrite(STDERR, "执行失败：" . $e->getMessage() . "\n");
    exit(1);
}
