<?php
/**
 * 本地配置示例
 * ------------------------------------------------------------
 * 复制为 app/config.local.php 后填写真实值。
 * config.local.php 已被 .gitignore 忽略，请勿提交到版本库。
 *
 * 也支持环境变量（适合容器部署）：FK_DB_HOST / FK_DB_NAME /
 * FK_DB_USER / FK_DB_PASS / FK_DB_PORT / FK_APP_URL / FK_APP_TIMEZONE / FK_DEBUG /
 * FK_FEEDBACK_EMAIL
 */
return [
    // 【必须替换】数据库连接
    'db_host'     => '127.0.0.1',
    'db_port'     => 3306,
    'db_name'     => 'faka',
    'db_user'     => 'faka',
    'db_pass'     => 'CHANGE_ME',

    // 【建议替换】对外访问地址，例如 https://faka.example.com
    // 留空时会根据当前请求的 Host 推导；生产环境建议显式配置，避免 Host 头注入。
    'app_url'     => 'https://faka.example.com',

    // 【可替换】站点时区，PHP 与页面展示会统一使用该时区
    'app_timezone' => 'Asia/Shanghai',

    // 【可替换】生产环境必须为 false；true 时异常会输出堆栈到页面
    'debug'       => false,

    // 【可替换】商户后台「建议反馈」入口的收件邮箱（所有商户后台共用）。
    // 默认是原作者邮箱；下载部署或二改时请改成你自己的邮箱，留空则隐藏该入口。
    'feedback_email' => 'gloriastudio@163.com',
];
