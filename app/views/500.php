<?php require __DIR__.'/_hd.php'; shop_header('500'); ?>
<div class="done"><div class="ring" style="background:#ef4444">💥</div><h2>服务器开了个小差</h2>
<p style="color:var(--tx2);margin:10px 0 20px">已记录错误日志，请稍后刷新重试。</p><a class="btn" href="<?= function_exists('sp') ? sp('/') : '/shop/' ?>">回到店铺首页</a></div>
<?php require __DIR__.'/_ft.php'; shop_footer(); ?>
