<?php require __DIR__.'/_hd.php'; shop_header('店铺暂停营业'); ?>
<div class="empty" style="padding:60px 16px;text-align:center">
  <div class="ic" style="font-size:52px;margin-bottom:16px">🚧</div>
  <h2 style="font-size:19px;font-weight:800;margin-bottom:10px">该店铺暂停营业</h2>
  <div style="color:var(--tx2);font-size:13.5px;line-height:1.9;max-width:420px;margin:0 auto">
    此店铺目前暂时无法访问，可能是店主暂停了营业。<br>请稍后再来，或联系店主了解情况。
  </div>
  <div style="margin-top:22px"><a class="btn" href="<?= e(base_url()) ?>/shop/">返回平台首页</a></div>
</div>
<?php require __DIR__.'/_ft.php'; shop_footer(); ?>
