<?php require_once __DIR__ . '/_ext.php'; ?>
<?php function shop_footer(): void { ?>
</div>
<?php
$__anns = function_exists('shop_anns') ? shop_anns() : [];
$__anns = array_values(array_filter($__anns, fn($x) => (int)$x['on'] === 1));
if ($__anns):
?>
<div class="myshop-anns">
  <div class="myshop-anns-hd">📢 店铺公告</div>
  <div class="myshop-anns-bd">
    <?php foreach ($__anns as $__a): ?>
    <div class="myshop-ann">
      <?php if ($__a['t'] !== ''): ?><div class="myshop-ann-t"><?= e($__a['t']) ?></div><?php endif; ?>
      <?php if ($__a['b'] !== ''): ?><div class="myshop-ann-b"><?= e($__a['b']) ?></div><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php
$__ci = function_exists('shop_contact_info') ? shop_contact_info() : [];
if (!empty($__ci['email']) || !empty($__ci['qq']) || !empty($__ci['wechat'])):
?>
<?php $__kftx = function_exists('ext_cfg') ? (ext_cfg()['kf_text'] ?? '联系商家') : '联系商家'; ?>
<?php if (!function_exists('ext_cfg') || !empty(ext_cfg()['kf_enabled'])): ?>
<button class="contact-fab" onclick="openContact()" title="<?= e($__kftx) ?>">
  <span class="cf-ic">💬</span><span class="cf-tx"><?= e($__kftx) ?></span>
</button>
<?php endif; ?>
<div class="contact-modal" id="contactModal" onclick="if(event.target===this)closeContact()">
  <div class="contact-box">
    <div class="contact-hd">
      <div><div class="contact-title"><?= e($__kftx) ?></div><div class="contact-sub"><?= e($__ci['name']) ?></div></div>
      <button class="contact-x" onclick="closeContact()">✕</button>
    </div>
    <div class="contact-body">
      <?php if (!empty($__ci['qq'])): ?>
      <div class="contact-row" onclick='copyTxt(<?= json_encode((string)$__ci['qq'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>,<?= json_encode('QQ号已复制', JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'>
        <span class="cr-ic">🐧</span><div class="cr-main"><div class="cr-label">联系 QQ</div><div class="cr-val"><?= e($__ci['qq']) ?></div></div><span class="cr-act">复制</span>
      </div>
      <?php endif; ?>
      <?php if (!empty($__ci['wechat'])): ?>
      <div class="contact-row" onclick='copyTxt(<?= json_encode((string)$__ci['wechat'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>,<?= json_encode('微信号已复制', JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'>
        <span class="cr-ic">💚</span><div class="cr-main"><div class="cr-label">微信号</div><div class="cr-val"><?= e($__ci['wechat']) ?></div></div><span class="cr-act">复制</span>
      </div>
      <?php endif; ?>
      <?php if (!empty($__ci['qqgroup'])): ?>
      <div class="contact-row" onclick='copyTxt(<?= json_encode((string)$__ci['qqgroup'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>,<?= json_encode('QQ群号已复制', JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'>
        <span class="cr-ic">👥</span><div class="cr-main"><div class="cr-label">客服 QQ 群</div><div class="cr-val"><?= e($__ci['qqgroup']) ?></div></div><span class="cr-act">复制</span>
      </div>
      <?php endif; ?>
      <?php if (!empty($__ci['email'])): ?>
      <a class="contact-row" href="mailto:<?= e($__ci['email']) ?>?subject=<?= rawurlencode('咨询商品问题') ?>">
        <span class="cr-ic">📧</span><div class="cr-main"><div class="cr-label">联系邮箱（点击直接发信）</div><div class="cr-val"><?= e($__ci['email']) ?></div></div><span class="cr-act">发送邮件</span>
      </a>
      <?php endif; ?>
    </div>
    <div class="contact-ft">有问题请直接联系商家，平台不参与交易纠纷</div>
  </div>
</div>
<style>
.contact-fab{position:fixed;right:16px;bottom:160px;z-index:9150;display:flex;align-items:center;gap:7px;
  background:linear-gradient(135deg,#6d5efc,#9b6dff);color:#fff;border:0;border-radius:99px;
  padding:11px 18px 11px 14px;font-size:13.5px;font-weight:600;cursor:pointer;
  box-shadow:0 8px 26px rgba(109,94,252,.42);transition:.2s;-webkit-tap-highlight-color:transparent}
.contact-fab:hover{transform:translateY(-2px)}
.contact-fab .cf-ic{font-size:17px}
.contact-modal{position:fixed;inset:0;z-index:99990;background:rgba(16,20,34,.55);backdrop-filter:blur(4px);
  display:none;align-items:center;justify-content:center;padding:16px}
.contact-modal.show{display:flex}
.contact-box{background:#fff;border-radius:18px;width:100%;max-width:400px;overflow:hidden;
  box-shadow:0 24px 70px rgba(0,0,0,.3);animation:cbIn .28s cubic-bezier(.22,.61,.36,1)}
@keyframes cbIn{from{opacity:0;transform:translateY(16px) scale(.96)}to{opacity:1;transform:none}}
.contact-hd{display:flex;justify-content:space-between;align-items:flex-start;
  padding:18px 18px 14px;background:linear-gradient(135deg,#6d5efc,#9b6dff);color:#fff}
.contact-title{font-size:17px;font-weight:800}
.contact-sub{font-size:12px;opacity:.85;margin-top:3px}
.contact-x{background:rgba(255,255,255,.2);border:0;color:#fff;width:30px;height:30px;
  border-radius:50%;font-size:14px;cursor:pointer;flex:none}
.contact-body{padding:10px 14px 4px}
.contact-row{display:flex;align-items:center;gap:12px;padding:13px 10px;border-radius:12px;
  cursor:pointer;transition:.16s;text-decoration:none;color:inherit}
.contact-row:hover{background:#f6f5ff}
.cr-ic{font-size:21px;width:26px;text-align:center;flex:none}
.cr-main{flex:1;min-width:0}
.cr-label{font-size:11.5px;color:var(--tx2)}
.cr-val{font-size:14.5px;font-weight:700;color:var(--tx);margin-top:2px;word-break:break-all}
.cr-act{font-size:11.5px;color:var(--c1);font-weight:600;flex:none;
  background:rgba(109,94,252,.1);padding:4px 10px;border-radius:99px}
.contact-ft{padding:12px 18px 16px;font-size:11px;color:var(--tx2);text-align:center;
  border-top:1px solid var(--line);margin-top:8px;line-height:1.7}
.myshop-anns{max-width:1180px;margin:14px auto;background:#fff;border:1px solid var(--line);
  border-radius:13px;overflow:hidden;box-shadow:0 3px 14px rgba(16,24,40,.05)}
.myshop-anns-hd{padding:10px 15px;background:linear-gradient(135deg,#f6f4ff,#fbf8ff);
  border-bottom:1px solid #e9e4ff;font-size:13px;font-weight:800;color:#5b4bd6}
.myshop-anns-bd{padding:4px 0}
.myshop-ann{padding:11px 15px;border-bottom:1px dashed var(--line)}
.myshop-ann:last-child{border-bottom:0}
.myshop-ann-t{font-size:13.5px;font-weight:700;color:var(--tx)}
.myshop-ann-b{font-size:12.5px;color:#4a5266;line-height:1.85;margin-top:3px;white-space:pre-wrap}
@media(max-width:700px){.contact-fab{right:12px;bottom:148px;padding:9px 14px 9px 11px;font-size:12.5px}.contact-box{max-width:100%}}
</style>
<script>
function openContact(){document.getElementById('contactModal').classList.add('show')}
function closeContact(){document.getElementById('contactModal').classList.remove('show')}
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeContact()});
</script>
<?php endif; ?>

<footer class="footer">
  <?= e(shop_setting('shop_footer','') ?: ('© '.date('Y').' '.shop_setting('shop_name','梦璃发卡网'))) ?>
  <div style="margin-top:4px">本店商品支付成功后自动发货 · 虚拟商品售出不退不换请确认后再拍</div>
</footer>
<div id="toast"></div>
<script>
window.CSRF='<?= csrf_token() ?>';
function toast(m,err){const t=document.getElementById('toast');t.textContent=m;t.className=err?'show err':'show';clearTimeout(t._h);t._h=setTimeout(()=>t.className='',2600)}
function fdOf(data){const fd=new FormData();
  if(data instanceof FormData)return data;
  Object.keys(data||{}).forEach(function(k){const v=data[k];fd.append(k,(v===undefined||v===null)?'':v)});
  return fd}
async function apiPost(url,data){
  let r=await fetch(url,{method:'POST',body:fdOf(data),headers:{'X-CSRF':window.CSRF}})
    .then(x=>x.json()).catch(()=>({ok:0,msg:'网络异常，请检查网络'}));
  if(!r.ok&&(r.msg||'').indexOf('过期')>=0){
    const t=await fetch('/api/csrf').then(x=>x.json()).catch(()=>null);
    if(t&&t.token){window.CSRF=t.token;
      r=await fetch(url,{method:'POST',body:fdOf(data),headers:{'X-CSRF':window.CSRF}})
        .then(x=>x.json()).catch(()=>({ok:0,msg:'网络异常，请检查网络'}))}
  }
  return r}
function openModal(id){var e=document.getElementById(id);if(e)e.classList.add('show')}
function closeModal(id){var e=document.getElementById(id);if(e)e.classList.remove('show')}
function copyTxt(s,msg){(navigator.clipboard?navigator.clipboard.writeText(s):Promise.reject()).then(()=>toast(msg||'已复制到剪贴板')).catch(()=>{const ta=document.createElement('textarea');ta.value=s;document.body.appendChild(ta);ta.select();document.execCommand('copy');ta.remove();toast(msg||'已复制到剪贴板')})}
</script>
<?php ext_frontend(); ?>
</body></html>
<?php }
