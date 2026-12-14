#!/usr/bin/env php
<?php
/**
 * 安装数据库结构（仅命令行运行）
 * 用法：php bin/install.php
 *
 * 执行前请先：
 *   1. 复制 app/config.example.php 为 app/config.local.php，填写数据库信息；
 *   2. 手动创建空数据库（例如 CREATE DATABASE faka DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci;）。
 *
 * 脚本只创建缺失的表（CREATE TABLE IF NOT EXISTS），不会写入任何演示数据或管理员账号。
 * 安装完成后访问 /register：第一个创建的账号会自动成为平台管理员。
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

$schemaFile = dirname(__DIR__) . '/schema.sql';
if (!is_file($schemaFile)) {
    fwrite(STDERR, "找不到 schema.sql：{$schemaFile}\n");
    exit(1);
}
$schema = (string)file_get_contents($schemaFile);
// 去掉整行 SQL 注释，避免第一条 CREATE TABLE 与表头注释粘在一起被误判为注释
$schema = (string)preg_replace('/^\s*--.*$/m', '', $schema);

try {
    $pdo = db();
    $count = 0;
    foreach (array_filter(array_map('trim', explode(';', $schema))) as $stmt) {
        if ($stmt === '') continue;
        $pdo->exec($stmt);
        $count++;
    }
    echo "数据库结构执行完成，共处理 {$count} 条语句。\n";

    if (has_super_admin()) {
        echo "检测到平台管理员已存在，可直接访问 /admin/login 登录。\n";
    } else {
        echo "尚未创建平台管理员：请打开 /register 创建第一个管理员账号（无需邮箱验证码）。\n";
        echo "也可以在服务器上运行：php bin/admin.php create-admin\n";
    }
    echo "提示：生产环境请确保 public/ 是 Web 根目录，并让 data/ 目录对 PHP-FPM 用户可写。\n";
} catch (Throwable $e) {
    fwrite(STDERR, "安装失败：" . $e->getMessage() . "\n");
    fwrite(STDERR, "请检查 app/config.local.php 中的数据库配置、数据库连接权限，以及 MySQL 版本（需 8.0+）。\n");
    exit(1);
}
