<?php require __DIR__.'/_hd.php'; shop_header('免责声明'); ?>
<div class="panel" style="max-width:720px;margin:0 auto">
  <h2>⚖️ 购买前请阅读（<?= (int)$forceSec ?> 秒后可继续）</h2>

  <div style="font-size:13.5px;line-height:2;color:#3f4a63">
    <div style="background:#fff7e6;border:1px solid #ffe0a3;border-radius:11px;padding:12px 15px;color:#7c4a03;margin-bottom:14px">
      <b>本页面为交易平台免责声明。</b>「<?= e(shop_setting('shop_name','梦璃发卡网')) ?>」是第三方商户在本平台开设的店铺，
      平台仅提供发卡工具（商品展示、支付对接、自动发货），<b>不参与经营、不代收货款、不担保商品质量</b>。
    </div>

    <ol style="padding-left:20px;margin:0">
      <li><b>商品由商户自行发布。</b>商品的合法性、真实性、可用性、售后责任由该商户承担，平台不承担连带责任。</li>
      <li><b>虚拟商品特性。</b>卡密/激活码一经发出即视为交付完成，<b>不支持无理由退款</b>；请在下单前确认商品说明与适用环境。</li>
      <li><b>严禁违法交易。</b>本平台禁止上架博彩赌博、色情低俗、毒品违禁品、公民个人信息（户籍/身份证/行踪/开房/通话/快递/银行卡四要素等）、黑客破解工具、实名账号与两卡、盗版侵权及其他违法违规内容。发现即下架停用并向有关部门举报，责任由发布者自负。</li>
      <li><b>资金流向。</b>你支付的款项直接进入该商户在支付平台登记的账户，不经过本平台。退款、发票、结算事宜请与该商户协商。</li>
      <li><b>邮箱与隐私。</b>你填写的邮箱仅用于接收交付凭证与订单通知，平台不会用于其他用途或向第三方出售。</li>
      <li><b>风险自担。</b>因商品本身、商户行为、网络故障、支付通道异常等造成的损失，平台在法律法规允许范围内不承担赔偿责任。</li>
      <li><b>合法使用。</b>你承诺所购商品用于合法用途，不用于任何违法活动。因你的使用行为产生的一切后果由你本人承担。</li>
    </ol>

    <div style="background:#f8f9ff;border:1px dashed #d9dcf0;border-radius:11px;padding:12px 15px;margin-top:14px;font-size:12.5px;color:#5b6479">
      如发现本平台任何店铺存在违规商品，请立即通过店铺联系方式或平台客服举报，我们会在 24 小时内处理。
    </div>
  </div>

  <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--line);text-align:center">
    <button class="btn block" id="okbtn" disabled style="font-size:15px;padding:14px">
      请阅读 <span id="cd"><?= (int)$forceSec ?></span> 秒…
    </button>
    <div class="hint" style="margin-top:10px">点击即表示你已完整阅读并同意以上全部条款</div>
  </div>
</div>

<script>
(function(){
  var left = <?= (int)$forceSec ?>, btn = document.getElementById('okbtn'), cd = document.getElementById('cd');
  var t = setInterval(function(){
    left--;
    if (left > 0) { cd.textContent = left; return; }
    clearInterval(t);
    btn.disabled = false;
    btn.innerHTML = '✓ 我已阅读并同意，进入店铺';
  }, 1000);
  var going = false;
  btn.addEventListener('click', function(){
    if (btn.disabled || going) return;
    going = true;
    btn.disabled = true;
    btn.textContent = '正在进入…';
    var target = <?= json_encode($back) ?>;

    // 无论接口结果如何，最多 1.2 秒后一定跳转（防止 fetch 异常把人卡住）
    var jumped = false;
    function go(){
      if (jumped) return;
      jumped = true;
      location.replace(target);
    }
    var timer = setTimeout(go, 1200);

    var fd = new FormData();
    fd.append('_csrf', window.CSRF || '');
    fetch(<?= json_encode(sp('/accept')) ?>, {
      method: 'POST',
      headers: {'X-CSRF': window.CSRF || ''},
      body: fd,
      credentials: 'same-origin'
    })
    .then(function(r){ return r.json(); })
    .then(function(r){
      clearTimeout(timer);
      if (r && r.ok) { go(); }
      else {
        going = false; btn.disabled = false;
        btn.innerHTML = '✓ 我已阅读并同意，进入店铺';
        alert('确认失败，请刷新页面重试');
      }
    })
    .catch(function(){
      clearTimeout(timer);
      go(); // 网络异常也放行（cookie 可能已写入）
    });
  });
})();
</script>
<?php require __DIR__.'/_ft.php'; shop_footer(); ?>
