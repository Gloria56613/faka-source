<?php
/* 收款通道配置组件（在 admin_settings 中使用） */
$__kinds = channel_kinds();
$__chs = channels_all();
?>
<div class="panel" style="margin-bottom:16px" id="chpanel">
  <h2>💳 我的收款通道
    <button type="button" class="btn sm" style="margin-left:auto" onclick="chAdd()">＋ 添加通道</button>
  </h2>
  <div class="hint" style="margin-bottom:12px">
    买家付的钱<b>直接进你自己的支付账户</b>，本站不经手。最多可配 5 条通道，按顺序展示给买家。
  </div>

  <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:12px;padding:13px 15px;margin-bottom:14px">
    <div style="font-size:13px;font-weight:700;color:#92400e;margin-bottom:8px">⚠️ 配好 ≠ 能用！务必确认这 3 件事</div>
    <div style="font-size:12.5px;line-height:2;color:#78350f">
      <div><b>① 支付平台已审核通过你的「网站域名」</b><br>
        <span style="color:#a16207">去易支付/虎皮椒后台看「网站域名」或「授权域名」是否显示<b>已通过</b>。审核期间付款会报错。</span></div>
      <div style="margin-top:6px"><b>② 回调地址已填好</b><br>
        <span style="color:#a16207">填上面那两条 <code>notify_url</code> / <code>return_url</code>，不填钱收了也不会自动发货。</span></div>
      <div style="margin-top:6px"><b>③ 自己下过 0.01 元测试单成功</b><br>
        <span style="color:#a16207">没测过就开卖，出问题买家会直接找平台。</span></div>
      <div style="margin-top:9px;padding:9px 12px;background:#fef3f2;border-radius:8px;color:#b42318;font-weight:600">
        🚫 如果还没审核通过：把通道右边的「启用」勾掉并保存 → 买家会看到「该商户未配置收款信息」，不会付款失败。
      </div>
    </div>
  </div>

    <div style="background:#f0f7ff;border:1px solid #cfe4ff;border-radius:12px;padding:13px 15px;margin-bottom:14px">
    <div style="font-size:13px;font-weight:700;color:#1e4e8c;margin-bottom:8px">📌 在支付平台后台要填的地址（复制即用）</div>
    <div style="font-size:12.5px;line-height:2;color:#33507a">
      <div>异步回调 / notify_url：<code class="cburl" style="background:#fff;padding:2px 7px;border-radius:6px;border:1px solid #cfe4ff;user-select:all" data-u="notify"><?= e(base_url()) ?>/pay/notify</code>
        <span class="copy" onclick="copyTxt(document.querySelector('[data-u=notify]').textContent)">复制</span></div>
      <div>同步跳转 / return_url：<code class="cburl" style="background:#fff;padding:2px 7px;border-radius:6px;border:1px solid #cfe4ff;user-select:all" data-u="return"><?= e(base_url()) ?>/pay/return</code>
        <span class="copy" onclick="copyTxt(document.querySelector('[data-u=return]').textContent)">复制</span></div>
      <div style="margin-top:6px;color:#7c4a03;background:#fff7e6;border-radius:8px;padding:8px 11px;font-size:12px">
        ⚠️ <b>两个地址都是本平台域名，不是你自己的易支付域名。</b>去易支付后台「回调地址/网站域名」里填上面这两条即可；
        如果你的支付平台要求填「网站域名」，填 <code style="user-select:all"><?= e(base_url()) ?></code>。
      </div>
    </div>
  </div>
<div id="chlist"></div>

  <template id="chtpl">
    <div class="chcard" data-i="__I__">
      <div class="chhead">
        <span class="chnum">__N__</span>
        <input class="chname" placeholder="通道名称（买家看到的）" maxlength="20">
        <label class="sw" style="margin:0;padding:5px 10px;border-radius:8px">
          <input type="checkbox" class="chen" checked> 启用
        </label>
        <button type="button" class="btn sm err" onclick="chDel(this)">删除</button>
      </div>
      <div class="chbody">
        <div class="fld"><label>协议类型
          <a class="chapply" target="_blank" rel="noopener">去注册 / 申请 →</a></label>
          <select class="chkind" onchange="chKind(this)">
            <?php foreach ($__kinds as $k => $v): ?>
            <option value="<?= e($k) ?>"><?= e($v['name']) ?>（<?= e($v['sign']) ?>）</option>
            <?php endforeach; ?>
          </select>
          <div class="hint chtip"></div>
        </div>
        <div class="fld"><label>网关地址</label>
          <input class="chap i" placeholder="https://pay.example.com">
          <div class="hint">填平台域名，不要带 /submit.php</div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 12px">
          <div class="fld"><label class="lblpid">商户 ID / APPID</label><input class="chpid"></div>
          <div class="fld"><label class="lblkey">商户密钥 / APPSECRET</label><input class="chkey" type="password"></div>
        </div>
        <div class="fld chpubwrap"><label>平台 RSA 公钥（V2 才需要，可留空）</label>
          <textarea class="chpub" rows="2" placeholder="MIIBIjANBgkq..."></textarea>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 12px">
          <div class="fld"><label><input type="checkbox" class="cha" checked> 启用支付宝</label>
            <input class="chfa" type="number" step="0.1" value="0" placeholder="手续费%"></div>
          <div class="fld"><label><input type="checkbox" class="chw" checked> 启用微信</label>
            <input class="chfw" type="number" step="0.1" value="0" placeholder="手续费%"></div>
        </div>
        <button type="button" class="btn sm ghost" onclick="chTest(this)">🔍 测试连通</button>
        <span class="chtestout hint" style="margin-left:10px"></span>
      </div>
    </div>
  </template>

  <div style="display:flex;gap:10px;align-items:center;margin-top:14px;flex-wrap:wrap">
    <button type="button" class="btn" onclick="chSave(this)">💾 保存通道</button>
    <span class="hint" id="chcount"></span>
  </div>
</div>

<style>
.chcard{border:1px solid var(--line);border-radius:13px;margin-bottom:11px;overflow:hidden;background:#fff}
.chcard.on{border-color:#cfc4ff;box-shadow:0 0 0 3px rgba(109,94,252,.07)}
.chhead{display:flex;align-items:center;gap:9px;padding:10px 12px;background:#fbfcfe;border-bottom:1px solid var(--line)}
.chnum{width:22px;height:22px;border-radius:7px;background:var(--grad);color:#fff;font-size:11.5px;
  display:flex;align-items:center;justify-content:center;font-weight:700;flex:none}
.chname{flex:1;min-width:0;padding:7px 10px!important;font-size:13px!important;border-radius:8px!important}
.chbody{padding:13px}
.chbody .fld{margin-bottom:11px}
.chapply{float:right;font-size:11.5px;color:var(--c1);font-weight:600}
.chtip{font-size:11.5px;color:var(--tx2);line-height:1.6;margin-top:5px}
.chtestout{font-size:12px}
@media(max-width:700px){.chhead{flex-wrap:wrap}.chname{flex-basis:100%}}
</style>

<script>
var KINDS = <?= json_encode($__kinds, JSON_UNESCAPED_UNICODE) ?>;
var INIT  = <?= json_encode($__chs, JSON_UNESCAPED_UNICODE) ?>;

function chAdd(data){
  var tpl = document.getElementById('chtpl');
  var node = tpl.content.firstElementChild.cloneNode(true);
  node.dataset.i = document.querySelectorAll('.chcard').length;
  document.getElementById('chlist').appendChild(node);
  if (data) chFill(node, data); else chKind(node.querySelector('.chkind'));
  chRenumber();
}
function chFill(node, d){
  node.querySelector('.chname').value = d.name || '';
  node.querySelector('.chkind').value = d.kind || 'epay';
  node.querySelector('.chap').value = d.api || '';
  node.querySelector('.chpid').value = d.pid || '';
  node.querySelector('.chkey').value = d.key || '';
  node.querySelector('.chpub').value = d.pubkey || '';
  node.querySelector('.cha').checked = !!d.use_alipay;
  node.querySelector('.chw').checked = !!d.use_wxpay;
  node.querySelector('.chfa').value = d.fee_alipay || 0;
  node.querySelector('.chfw').value = d.fee_wxpay || 0;
  node.querySelector('.chen').checked = d.enabled !== 0;
  chKind(node.querySelector('.chkind'));
}
function chKind(sel){
  var card = sel.closest('.chcard');
  var k = KINDS[sel.value] || KINDS.epay;
  card.querySelector('.chapply').href = (k.apply && k.apply[0]) ? k.apply[0].url : '#';
  card.querySelector('.chapply').textContent = (k.apply && k.apply[0]) ? (k.apply[0].label + ' →') : '';
  var tip = card.querySelector('.chtip');
  var links = (k.apply || []).map(function(a){ return '<a href="'+a.url+'" target="_blank" rel="noopener" style="color:var(--c1)">'+a.label+'</a>'; }).join(' · ');
  tip.innerHTML = (k.tip || '') + (links ? '<br>可在这里注册：' + links : '');
  card.querySelector('.chap').placeholder = k.api_ph || 'https://...';
  var isV2 = sel.value === 'epayv2';
  card.querySelector('.chpubwrap').style.display = isV2 ? '' : 'none';
  card.querySelector('.lblpid').textContent = sel.value === 'xunhupay' ? 'APPID' : '商户 ID (pid)';
  card.querySelector('.lblkey').textContent = sel.value === 'xunhupay' ? 'APPSECRET' : '商户密钥 (key)';
  if (sel.value === 'xunhupay' && !card.querySelector('.chap').value)
    card.querySelector('.chap').value = 'https://api.xunhupay.com';
  if (!card.querySelector('.chname').value) card.querySelector('.chname').value = k.name.split('（')[0];
  card.classList.add('on');
}
function chDel(btn){
  btn.closest('.chcard').remove();
  chRenumber();
}
function chRenumber(){
  var cards = document.querySelectorAll('.chcard');
  cards.forEach(function(c,i){
    c.querySelector('.chnum').textContent = (i+1);
    c.dataset.i = i;
  });
  document.getElementById('chcount').textContent = '共 ' + cards.length + ' / 5 条通道';
}
function chCollect(){
  var out = [];
  document.querySelectorAll('.chcard').forEach(function(c){
    out.push({
      name: c.querySelector('.chname').value.trim(),
      kind: c.querySelector('.chkind').value,
      api: c.querySelector('.chap').value.trim(),
      pid: c.querySelector('.chpid').value.trim(),
      key: c.querySelector('.chkey').value.trim(),
      pubkey: c.querySelector('.chpub').value.trim(),
      use_alipay: c.querySelector('.cha').checked ? 1 : 0,
      use_wxpay: c.querySelector('.chw').checked ? 1 : 0,
      fee_alipay: parseFloat(c.querySelector('.chfa').value) || 0,
      fee_wxpay: parseFloat(c.querySelector('.chfw').value) || 0,
      enabled: c.querySelector('.chen').checked ? 1 : 0
    });
  });
  return out;
}
async function chSave(btn){
  var list = chCollect();
  if (list.length > 5) return toast('最多 5 条通道', 1);
  for (var i=0;i<list.length;i++){
    if (!list[i].api || !list[i].pid || !list[i].key)
      return toast('第 ' + (i+1) + ' 条：网关、商户号、密钥都要填', 1);
  }
  btn.disabled = true; var t = btn.textContent; btn.textContent = '保存中…';
  var r = await apiPost('/admin/settings?act=chsave', {channels: JSON.stringify(list)});
  btn.disabled = false; btn.textContent = t;
  if (r.ok) { toast('✅ ' + r.msg); setTimeout(function(){ location.reload(); }, 700); }
  else toast(r.msg || '保存失败', 1);
}
async function chTest(btn){
  var card = btn.closest('.chcard');
  var out = card.querySelector('.chtestout');
  out.textContent = '测试中…'; out.style.color = 'var(--tx2)';
  btn.disabled = true;
  var d = {
    idx: parseInt(card.dataset.i) + 1,
    kind: card.querySelector('.chkind').value,
    api: card.querySelector('.chap').value.trim(),
    pid: card.querySelector('.chpid').value.trim(),
    key: card.querySelector('.chkey').value.trim(),
    pubkey: card.querySelector('.chpub').value.trim()
  };
  // 先临时保存这条以便服务端能取到
  var list = chCollect();
  await apiPost('/admin/settings?act=chsave', {channels: JSON.stringify(list)});
  var r = await apiPost('/admin/settings?act=chtest', {idx: d.idx});
  btn.disabled = false;
  out.textContent = (r.ok ? '✅ ' : '❌ ') + (r.msg || '');
  out.style.color = r.ok ? '#12b76a' : '#f04438';
}
(function(){
  (INIT || []).forEach(function(d){ chAdd(d); });
  if (!(INIT || []).length) chRenumber();
  /* 兼容老配置：只按「当前商户自己的」pay_epay 带出，
     ⚠️ 绝不能回退平台全局配置，否则会把平台密钥泄露给所有商户 */
  <?php
  $__old = null;
  $__curMid = function_exists('effective_mid') ? effective_mid() : 0;
  if (!$__chs && $__curMid > 0) {
    $__raw = function_exists('msetting_for') ? msetting_for($__curMid, 'pay_epay', '') : '';
    $__tmp = $__raw !== '' ? json_decode($__raw, true) : null;
    if (is_array($__tmp) && !empty($__tmp['enabled'])) $__old = $__tmp;
  }
  if ($__old):
  ?>
  chAdd({
    name: '易支付', kind: '<?= !empty($__old['pubkey']) ? 'epayv2' : 'epay' ?>',
    api: <?= json_encode((string)($__old['api'] ?? '')) ?>,
    pid: <?= json_encode((string)($__old['pid'] ?? '')) ?>,
    key: <?= json_encode((string)($__old['key'] ?? '')) ?>,
    pubkey: <?= json_encode((string)($__old['pubkey'] ?? '')) ?>,
    use_alipay: <?= (int)!empty($__old['use_alipay']) ?>,
    use_wxpay: <?= (int)!empty($__old['use_wxpay']) ?>,
    fee_alipay: <?= (float)($__old['fee_alipay'] ?? 0) ?>,
    fee_wxpay: <?= (float)($__old['fee_wxpay'] ?? 0) ?>,
    enabled: 1
  });
  <?php endif; ?>
})();
</script>
