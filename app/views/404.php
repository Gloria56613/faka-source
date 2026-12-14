<?php http_response_code(404); require __DIR__.'/_hd.php'; shop_header('404'); ?>
<div class="done"><div class="ring" style="background:#94a3b8">🧭</div><h2>404 · 页面不存在</h2>
<p style="color:var(--tx2);margin:10px 0 20px">你访问的页面飞走了。</p><a class="btn" href="<?= function_exists('sp') ? sp('/') : '/shop/' ?>">回到店铺首页</a></div>
<?php require __DIR__.'/_ft.php'; shop_footer(); ?>
