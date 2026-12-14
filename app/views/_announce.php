<?php
/* 后台强制阅读公告浮层：支持多条上下滑动切换
   平台公告在最前（必须看），商户自己的公告排在后面 */
function admin_announce_gate(): void {
  $list = anns_visible();
  if (!$list) return;
  $pending = 0;
  foreach ($list as $a) if ((int)$a['is_read'] === 0) $pending++;
  if ($pending === 0) return;   // 全部已读就不弹

  $total = count($list);
  ?>
<div class="anngate" id="anngate">
  <div class="annbox">
    <div class="annhead">
      <div class="anntabs" id="annTabs">
        <?php foreach ($list as $i => $a):
          $m = ann_meta($a['level']);
          $isPlat = (int)$a['merchant_id'] === 0;
          $read = (int)$a['is_read'] === 1; ?>
        <button type="button" class="anntab<?= $i === 0 ? ' on' : '' ?><?= $read ? ' read' : '' ?>"
                data-i="<?= $i ?>" onclick="annGo(<?= $i ?>)"
                style="--tabc:<?= $m['color'] ?>">
          <span class="anntab-dot"></span>
          <?= $isPlat ? '📢' : '🏪' ?> <?= e(mb_substr($a['title'], 0, 12)) ?>
        </button>
        <?php endforeach; ?>
      </div>
      <div class="anncount" id="annCount"><?= $pending ?> 条待读 / 共 <?= $total ?> 条</div>
    </div>

    <div class="annbody" id="annbody">
      <?php foreach ($list as $i => $a):
        $m = ann_meta($a['level']);
        $isPlat = (int)$a['merchant_id'] === 0;
        $sec = max(0, (int)($a['force_sec'] ?: 2)); ?>
      <div class="annpage<?= $i === 0 ? ' on' : '' ?>" data-i="<?= $i ?>" data-id="<?= (int)$a['id'] ?>"
           data-sec="<?= $sec ?>" data-read="<?= (int)$a['is_read'] ?>" data-next="<?= $i + 1 < $total ? $i + 1 : -1 ?>">
        <div class="annpage-head" style="background:<?= $m['bg'] ?>;border-bottom:1px solid <?= $m['border'] ?>">
          <span style="font-size:19px"><?= $m['icon'] ?></span>
          <div style="flex:1;min-width:0">
            <div class="annpage-tag" style="color:<?= $m['color'] ?>">
              <?= $isPlat ? '平台公告 · ' . $m['label'] : '我的公告' ?>
            </div>
            <div class="annpage-title"><?= e($a['title']) ?></div>
          </div>
          <?php if ((int)$a['is_read'] === 1): ?><span class="st s2" style="flex:none">已读</span><?php endif; ?>
        </div>
        <div class="annpage-body"><pre class="anntext"><?= e($a['body']) ?></pre></div>
        <div class="annfoot">
          <div class="annprog"><i></i></div>
          <div class="annbtns">
            <button type="button" class="btn gray" onclick="annPrev(<?= $i ?>)" <?= $i === 0 ? 'disabled' : '' ?>>← 上一条</button>
            <button type="button" class="btn ann-ok" data-i="<?= $i ?>" disabled
                    onclick="annOk(<?= $i ?>)">请阅读 <?= $sec ?> 秒…</button>
            <button type="button" class="btn ghost" onclick="annNext(<?= $i ?>)"
                    <?= $i + 1 >= $total ? 'disabled' : '' ?>>下一条 →</button>
          </div>
          <div class="hint" style="text-align:center;margin-top:8px">
            共 <?= $total ?> 条 · 第 <?= $i + 1 ?> 条 · 左右可滑动切换
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<style>
.anngate{position:fixed;inset:0;z-index:99998;background:rgba(16,20,34,.58);backdrop-filter:blur(4px);
  display:flex;align-items:center;justify-content:center;padding:14px}
.annbox{background:#fff;border-radius:18px;width:100%;max-width:660px;max-height:92vh;
  display:flex;flex-direction:column;box-shadow:0 24px 80px rgba(0,0,0,.36);overflow:hidden;
  animation:annIn .34s cubic-bezier(.22,.61,.36,1)}
@keyframes annIn{from{opacity:0;transform:translateY(18px) scale(.97)}to{opacity:1;transform:none}}

/* 顶部标签栏：可横向滑动 */
.annhead{padding:11px 13px 9px;border-bottom:1px solid var(--line);background:#fbfcfe}
.anntabs{display:flex;gap:6px;overflow-x:auto;padding-bottom:3px;-webkit-overflow-scrolling:touch}
.anntabs::-webkit-scrollbar{height:0}
.anntab{flex:none;display:inline-flex;align-items:center;gap:5px;border:1.5px solid var(--line);
  background:#fff;color:#5b6479;border-radius:99px;padding:6px 12px;font-size:12px;font-weight:600;
  cursor:pointer;transition:.16s;white-space:nowrap}
.anntab:hover{border-color:#c9cfeb}
.anntab.on{border-color:var(--tabc);color:var(--tabc);background:rgba(109,94,252,.06)}
.anntab-dot{width:6px;height:6px;border-radius:50%;background:var(--tabc);flex:none}
.anntab.read{opacity:.5}
.anntab.read .anntab-dot{background:#c3c9d6}
.anncount{font-size:11.5px;color:var(--tx2);margin-top:7px;text-align:center}

/* 页面容器：横向切页 */
.annbody{flex:1;overflow:hidden;position:relative}
.annpage{display:none;flex-direction:column;max-height:calc(92vh - 108px)}
.annpage.on{display:flex;animation:annSlide .26s ease}
@keyframes annSlide{from{opacity:0;transform:translateX(14px)}to{opacity:1;transform:none}}
.annpage-head{display:flex;gap:11px;align-items:center;padding:13px 17px}
.annpage-tag{font-size:11px;font-weight:700;letter-spacing:.03em}
.annpage-title{font-size:15.5px;font-weight:800;color:#111827;margin-top:2px}
.annpage-body{padding:16px 18px;overflow-y:auto;flex:1;-webkit-overflow-scrolling:touch}
.anntext{margin:0;white-space:pre-wrap;word-break:break-word;font-family:inherit;
  font-size:13.5px;line-height:2;color:#374151}
.annfoot{padding:13px 17px 15px;border-top:1px solid var(--line);background:#fbfcfe}
.annprog{height:3px;background:#e9ecf4;border-radius:3px;overflow:hidden;margin-bottom:11px}
.annprog i{display:block;height:100%;width:0;background:var(--grad);transition:width .5s linear}
.annbtns{display:flex;gap:8px}
.annbtns .btn{flex:1;padding:11px 8px;font-size:13px}
.annbtns .btn.ann-ok{background:var(--grad);color:#fff;flex:1.4}
.annbtns .btn[disabled]{opacity:.45}

@media(max-width:700px){
  .anngate{padding:0;align-items:flex-end}
  .annbox{max-width:100%;max-height:95vh;border-radius:18px 18px 0 0}
  .annpage{max-height:calc(95vh - 108px)}
  .anntext{font-size:13px;line-height:1.92}
  .anntab{padding:5px 10px;font-size:11.5px}
  .annbtns .btn{font-size:12.5px;padding:10px 6px}
}
</style>

<script>
(function(){
  var CUR = 0;
  var pages = [].slice.call(document.querySelectorAll('.annpage'));
  var tabs  = [].slice.call(document.querySelectorAll('.anntab'));
  var total = pages.length;
  var timers = {};
  var counted = {};

  function pad(n){ return String(n).padStart(2,'0'); }

  /* 启动某一条的倒计时 */
  function startTimer(i){
    var pg = pages[i];
    if (!pg || timers[i]) return;
    var sec = parseInt(pg.dataset.sec || '2', 10);
    var btn = pg.querySelector('.ann-ok');
    var bar = pg.querySelector('.annprog i');
    // 已读过：直接可点
    if (pg.dataset.read === '1') {
      btn.disabled = false; btn.textContent = '下一条 →';
      if (bar) bar.style.width = '100%';
      return;
    }
    if (sec <= 0) {
      btn.disabled = false; btn.textContent = '✓ 我已阅读并知晓';
      if (bar) bar.style.width = '100%';
      return;
    }
    var left = sec, t = sec;
    timers[i] = setInterval(function(){
      left--;
      if (bar) bar.style.width = Math.min(100, ((t - Math.max(left,0)) / t * 100)) + '%';
      if (left > 0) { btn.textContent = '请阅读 ' + left + ' 秒…'; return; }
      clearInterval(timers[i]);
      if (bar) bar.style.width = '100%';
      btn.disabled = false;
      btn.textContent = '✓ 我已阅读并知晓';
    }, 1000);
  }

  function show(i){
    if (i < 0 || i >= total) return;
    CUR = i;
    pages.forEach(function(p, k){ p.classList.toggle('on', k === i); });
    tabs.forEach(function(t, k){ t.classList.toggle('on', k === i); });
    // 标签栏自动滚到可见
    if (tabs[i]) tabs[i].scrollIntoView({block:'nearest', inline:'center', behavior:'smooth'});
    startTimer(i);
  }

  window.annGo = function(i){ show(i); };
  window.annPrev = function(i){ show(i - 1); };
  window.annNext = function(i){
    if (i + 1 < total) show(i + 1);
    else tryClose();
  };

  window.annOk = function(i){
    var pg = pages[i];
    if (!pg) return;
    var btn = pg.querySelector('.ann-ok');
    btn.disabled = true; btn.textContent = '处理中…';
    var fd = new FormData();
    fd.append('_csrf', window.CSRF || '');
    fd.append('id', pg.dataset.id);
    fetch('/admin/annread', {method:'POST', body:fd, headers:{'X-CSRF': window.CSRF || ''}})
      .then(function(r){ return r.json(); })
      .then(function(r){
        pg.dataset.read = '1';
        if (tabs[i]) tabs[i].classList.add('read');
        if (r && r.ok) {
          // 还有下一条未读 → 自动跳过去
          var nxt = -1;
          for (var k = i + 1; k < total; k++) { if (pages[k].dataset.read !== '1') { nxt = k; break; } }
          if (nxt < 0) for (var k2 = 0; k2 < i; k2++) { if (pages[k2].dataset.read !== '1') { nxt = k2; break; } }
          if (nxt >= 0) { show(nxt); toast('已记录，还有未读公告'); }
          else { tryClose(true); }
        } else {
          btn.disabled = false; btn.textContent = '✓ 我已阅读并知晓';
        }
      })
      .catch(function(){
        btn.disabled = false; btn.textContent = '✓ 我已阅读并知晓';
      });
  };

  function tryClose(force){
    var unread = pages.filter(function(p){ return p.dataset.read !== '1'; });
    if (unread.length && !force) {
      // 还有未读：跳到第一条未读
      var idx = pages.indexOf(unread[0]);
      show(idx);
      toast('还有 ' + unread.length + ' 条公告未读');
      return;
    }
    if (unread.length && force) return;   // 仍有未读就不关
    document.getElementById('anngate').remove();
  }

  /* 左右滑动切换 */
  var body = document.getElementById('annbody');
  var sx = 0, sy = 0, moved = false;
  body.addEventListener('touchstart', function(e){
    sx = e.touches[0].clientX; sy = e.touches[0].clientY; moved = false;
  }, {passive:true});
  body.addEventListener('touchmove', function(e){
    var dx = e.touches[0].clientX - sx;
    var dy = e.touches[0].clientY - sy;
    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) moved = true;
  }, {passive:true});
  body.addEventListener('touchend', function(e){
    if (!moved) return;
    var dx = (e.changedTouches[0] || {}).clientX - sx;
    if (dx < -50 && CUR + 1 < total) show(CUR + 1);
    else if (dx > 50 && CUR > 0) show(CUR - 1);
  }, {passive:true});

  /* 键盘左右切换 */
  document.addEventListener('keydown', function(e){
    if (!document.getElementById('anngate')) return;
    if (e.key === 'ArrowRight' && CUR + 1 < total) show(CUR + 1);
    if (e.key === 'ArrowLeft' && CUR > 0) show(CUR - 1);
  });

  startTimer(0);
})();
</script>
  <?php
}
