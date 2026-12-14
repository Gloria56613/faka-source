<?php
/* 前台扩展效果：音乐播放器（含歌词滚动）/ 滚动字幕 / 倒计时 / 悬浮客服 */
function ext_frontend(): void {
  $music = music_cfg();
  $ext   = ext_cfg();

  $hasMarquee = !empty($ext['marquee_enabled']) && trim((string)$ext['marquee_text']) !== '';
  $hasCd = !empty($ext['cd_enabled']) && (string)$ext['cd_end'] !== '';
  $hasKf = !empty($ext['kf_enabled']) && (string)$ext['kf_value'] !== '';
  $hasMusic = !empty($music['enabled']);

  // 视觉特效
  $fxSnow   = !empty($ext['fx_snow']);
  $fxPart   = !empty($ext['fx_particle']);
  $fxAvatar = !empty($ext['fx_avatar']);
  $fxGlow   = !empty($ext['fx_glow']);
  $fxType   = (string)($ext['fx_type'] ?? 'snow');
  $fxDens   = max(10, min(120, (int)($ext['fx_snow_density'] ?? 40)));
  $hasFx    = $fxSnow || $fxPart || $fxAvatar || $fxGlow;

  if (!$hasMarquee && !$hasCd && !$hasKf && !$hasMusic && !$hasFx) return;
  ?>

<?php if ($hasMarquee): ?>
<div class="ext-marquee" style="background:<?= e($ext['marquee_color']) ?>">
  <div class="ext-marquee-in" style="animation-duration:<?= (int)$ext['marquee_speed'] ?>s">
    <span><?= e($ext['marquee_text']) ?></span>
    <span aria-hidden="true"><?= e($ext['marquee_text']) ?></span>
  </div>
</div>
<?php endif; ?>

<?php if ($hasCd): ?>
<div class="ext-cd" id="extCd" style="--cdc:<?= e($ext['cd_color']) ?>">
  <span class="ext-cd-ic">⏰</span>
  <b><?= e($ext['cd_title']) ?></b>
  <div class="ext-cd-nums" id="extCdNums">
    <i><em>00</em><small>天</small></i><i><em>00</em><small>时</small></i>
    <i><em>00</em><small>分</small></i><i><em>00</em><small>秒</small></i>
  </div>
</div>
<?php endif; ?>

<?php if ($hasMusic): ?>
<!-- 音乐播放器：悬浮球 + 展开面板 + 歌词 -->
<button class="ext-music" id="mpToggle" title="背景音乐" aria-label="背景音乐">
  <span class="mp-disc">🎵</span>
  <span class="mp-wave"><i></i><i></i><i></i><i></i></span>
</button>
<button class="ext-music-x" id="mpQuickOff" title="暂停/继续音乐" aria-label="暂停或继续音乐">❚❚</button>

<div class="mp-panel" id="mpPanel">
  <div class="mp-lrc-wrap" id="mpLrcWrap">
    <div class="mp-lrc" id="mpLrc"><div class="mp-lrc-empty">♪ 音乐加载中</div></div>
  </div>
  <div class="mp-cover" id="mpCover">🎵</div>
  <div class="mp-info">
    <div class="mp-title" id="mpTitle">准备播放</div>
    <div class="mp-artist" id="mpArtist">邓紫棋</div>
  </div>
  <div class="mp-progress" id="mpProg"><div class="mp-fill" id="mpFill"></div></div>
  <div class="mp-time"><span id="mpCur">0:00</span><span id="mpDur">0:00</span></div>
  <div class="mp-ctrl">
    <button class="mp-btn" id="mpPrev" title="上一首">⏮</button>
    <button class="mp-btn mp-play" id="mpPlay" title="播放/暂停">▶</button>
    <button class="mp-btn" id="mpNext" title="下一首">⏭</button>
    <button class="mp-btn mp-lrcbtn" id="mpLrcBtn" title="显示/隐藏歌词">词</button>
    <button class="mp-btn mp-off" id="mpOff" title="暂停音乐">❚❚</button>
  </div>
  <div class="mp-note">暂停后点悬浮球可继续播放</div>
</div>
<audio id="mpAudio" preload="none"></audio>
<?php endif; ?>

<?php if ($fxSnow || $fxPart): ?>
<canvas id="fxCanvas" class="fx-canvas" aria-hidden="true"></canvas>
<?php endif; ?>

<?php if ($hasKf): ?>
<a class="ext-kf" href="<?= $ext['kf_type'] === 'qq' ? 'https://wpa.qq.com/msgrd?v=3&uin=' . e($ext['kf_value']) . '&site=qq&menu=yes' : ($ext['kf_type'] === 'url' ? e($ext['kf_value']) : 'javascript:void(0)') ?>"
   <?= $ext['kf_type'] === 'url' ? 'target="_blank"' : '' ?>>
  <span>💬</span><em><?= e($ext['kf_text']) ?></em>
</a>
<?php endif; ?>

<style>
/* ===== 视觉特效（装饰层，永不拦截点击） ===== */
.fx-canvas{position:fixed;inset:0;pointer-events:none;z-index:1;opacity:.85}
/* 动态头像框：旋转光环 */
<?php if ($fxAvatar): ?>
.banner .avatar{position:relative;z-index:1}
.banner .box{position:relative}
.banner .box::before{
  content:"";position:absolute;left:26px;top:50%;transform:translateY(-50%);
  width:64px;height:64px;border-radius:50%;pointer-events:none;
  background:conic-gradient(from 0deg,#6d5efc,#9b6dff,#38bdf8,#6d5efc);
  animation:fxRing 4s linear infinite;filter:blur(6px);opacity:.75;
}
@keyframes fxRing{to{transform:translateY(-50%) rotate(360deg)}}
<?php endif; ?>
/* 卡片流光 */
<?php if ($fxGlow): ?>
.pc{position:relative;overflow:hidden}
.pc::after{
  content:"";position:absolute;top:0;left:-120%;width:60%;height:100%;pointer-events:none;
  background:linear-gradient(100deg,transparent,rgba(255,255,255,.65),transparent);
  transform:skewX(-18deg);transition:left .62s ease;
}
.pc:hover::after{left:130%}
<?php endif; ?>

/* 滚动字幕 */
.ext-marquee{overflow:hidden;padding:8px 0}
.ext-marquee-in{display:flex;gap:80px;white-space:nowrap;animation:marquee linear infinite;will-change:transform}
.ext-marquee-in span{color:#fff;font-size:13px;font-weight:600;padding-left:100%}
@keyframes marquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}

/* 倒计时 */
.ext-cd{display:flex;align-items:center;gap:11px;background:#fff;border:1.5px solid rgba(240,68,56,.25);
  border-radius:13px;padding:11px 15px;margin:14px auto;max-width:1180px;box-shadow:0 4px 16px rgba(240,68,56,.1);flex-wrap:wrap}
.ext-cd-ic{font-size:19px}
.ext-cd b{font-size:14px;color:var(--cdc);font-weight:800}
.ext-cd-nums{display:flex;gap:6px;margin-left:auto}
.ext-cd-nums i{display:flex;flex-direction:column;align-items:center;background:var(--cdc);color:#fff;
  border-radius:8px;padding:5px 9px;min-width:40px;font-style:normal}
.ext-cd-nums em{font-size:15px;font-weight:800;font-style:normal;line-height:1.1;font-variant-numeric:tabular-nums}
.ext-cd-nums small{font-size:9.5px;opacity:.85;margin-top:2px}

/* ===== 音乐悬浮球 ===== */
.ext-music{position:fixed;right:16px;bottom:92px;z-index:9200;width:52px;height:52px;border-radius:50%;
  border:0;background:linear-gradient(135deg,#6d5efc,#9b6dff);color:#fff;cursor:pointer;
  display:flex;align-items:center;justify-content:center;box-shadow:0 8px 26px rgba(109,94,252,.45);
  transition:.24s;-webkit-tap-highlight-color:transparent}
.ext-music:hover{transform:scale(1.07)}
.ext-music .mp-disc{font-size:21px;line-height:1;display:block}
.ext-music.playing .mp-disc{animation:mpSpin 3.4s linear infinite}
@keyframes mpSpin{to{transform:rotate(360deg)}}
.ext-music .mp-wave{display:none;gap:2.5px;align-items:flex-end;height:16px}
.ext-music.playing .mp-wave{display:flex}
.ext-music.playing .mp-disc{display:none}
.ext-music .mp-wave i{width:2.5px;background:#fff;border-radius:2px;animation:mpBar .95s ease-in-out infinite}
.ext-music .mp-wave i:nth-child(1){height:7px;animation-delay:0s}
.ext-music .mp-wave i:nth-child(2){height:14px;animation-delay:.16s}
.ext-music .mp-wave i:nth-child(3){height:9px;animation-delay:.32s}
.ext-music .mp-wave i:nth-child(4){height:12px;animation-delay:.48s}
@keyframes mpBar{0%,100%{transform:scaleY(.4)}50%{transform:scaleY(1)}}

/* 悬浮球右上角关闭角标 */
.ext-music-x{position:fixed;right:8px;bottom:132px;z-index:9201;
  width:22px;height:22px;border-radius:50%;border:0;background:#fff;color:#8a94a6;
  font-size:11px;line-height:1;cursor:pointer;box-shadow:0 2px 8px rgba(16,24,40,.2);
  display:flex;align-items:center;justify-content:center;transition:.16s;
  -webkit-tap-highlight-color:transparent}
.ext-music-x:hover{background:#f04438;color:#fff;transform:scale(1.1)}
.mp-note{text-align:center;font-size:10.5px;color:var(--tx2);margin-top:7px}
.mp-btn.mp-off{font-size:12px}
.mp-btn.mp-off:hover{border-color:#f04438;color:#f04438}

/* ===== 播放器面板 ===== */
.mp-panel{position:fixed;right:16px;bottom:154px;z-index:9199;width:300px;
  background:rgba(255,255,255,.97);backdrop-filter:blur(14px);border:1px solid rgba(233,236,244,.9);
  border-radius:18px;box-shadow:0 16px 50px rgba(16,24,40,.22);padding:14px;
  opacity:0;transform:translateY(14px) scale(.96);pointer-events:none;transition:.26s cubic-bezier(.22,.61,.36,1)}
.mp-panel.show{opacity:1;transform:none;pointer-events:auto}
.mp-cover{width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,#6d5efc,#9b6dff);
  display:flex;align-items:center;justify-content:center;font-size:21px;float:left;margin-right:11px;
  box-shadow:0 4px 12px rgba(109,94,252,.3)}
.mp-cover img{width:100%;height:100%;object-fit:cover;border-radius:12px}
.mp-info{overflow:hidden;padding-top:2px}
.mp-title{font-size:13.5px;font-weight:700;color:var(--tx);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mp-artist{font-size:11.5px;color:var(--tx2);margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mp-progress{height:4px;background:#eef0f7;border-radius:99px;margin:11px 0 5px;cursor:pointer;overflow:hidden;clear:both}
.mp-fill{height:100%;width:0;background:linear-gradient(90deg,#6d5efc,#9b6dff);border-radius:99px;transition:width .1s linear}
.mp-time{display:flex;justify-content:space-between;font-size:10.5px;color:var(--tx2);font-variant-numeric:tabular-nums}
.mp-ctrl{display:flex;align-items:center;justify-content:center;gap:9px;margin-top:9px}
.mp-btn{width:36px;height:36px;border-radius:50%;border:1.5px solid var(--line);background:#fff;
  cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:13px;color:#5b6479;transition:.16s}
.mp-btn:hover{border-color:var(--c1);color:var(--c1)}
.mp-btn.mp-play{width:44px;height:44px;background:linear-gradient(135deg,#6d5efc,#9b6dff);color:#fff;
  border:0;font-size:16px;box-shadow:0 5px 16px rgba(109,94,252,.36)}
.mp-btn.mp-play:hover{transform:scale(1.06)}
.mp-btn.mp-lrcbtn{font-size:12px;font-weight:700}
.mp-btn.mp-lrcbtn.on{background:rgba(109,94,252,.12);border-color:var(--c1);color:var(--c1)}

/* ===== 歌词滚动 ===== */
.mp-lrc-wrap{max-height:0;overflow:hidden;transition:max-height .3s ease;margin-bottom:0}
.mp-panel.lrc-on .mp-lrc-wrap{max-height:130px;margin-bottom:11px;
  border-bottom:1px solid var(--line);padding-bottom:10px}
.mp-lrc{height:118px;overflow-y:auto;scroll-behavior:smooth;text-align:center;
  font-size:12.5px;line-height:2;color:var(--tx2);padding:2px 0;
  -webkit-mask-image:linear-gradient(180deg,transparent,#000 22%,#000 78%,transparent);
  mask-image:linear-gradient(180deg,transparent,#000 22%,#000 78%,transparent)}
.mp-lrc::-webkit-scrollbar{width:0}
.mp-lrc-line{padding:1px 6px;transition:.22s;opacity:.55}
.mp-lrc-line.act{color:var(--c1);font-weight:700;opacity:1;font-size:13.5px;transform:scale(1.02)}
.mp-lrc-empty{text-align:center;color:var(--tx2);font-size:12px;padding:38px 0}

/* 暂停态：光环变灰、不旋转，播放器仍可点击继续 */
.ext-music.paused{background:linear-gradient(135deg,#9aa3b8,#b6bdcf);
  box-shadow:0 6px 18px rgba(120,130,150,.28)}
.ext-music.paused .mp-disc{animation:none}
.ext-music.paused .mp-wave{display:none}

/* 悬浮客服 */
.ext-kf{position:fixed;right:16px;bottom:26px;z-index:9200;display:flex;align-items:center;gap:7px;
  background:#fff;color:#3f4a63;border:1.5px solid var(--line);border-radius:99px;padding:9px 15px 9px 11px;
  text-decoration:none;box-shadow:0 6px 20px rgba(16,24,40,.14);font-size:13px;font-weight:600;transition:.2s}
.ext-kf:hover{border-color:var(--c1);color:var(--c1);transform:translateY(-2px)}
.ext-kf span{font-size:17px}
.ext-kf em{font-style:normal}

@media(max-width:700px){
  .ext-music-x{right:6px;bottom:120px;width:20px;height:20px;font-size:10px}
  .ext-cd{padding:10px 12px;gap:8px;border-radius:11px}
  .ext-cd b{font-size:13px}
  .ext-cd-nums{gap:4px;width:100%;margin-left:0}
  .ext-cd-nums i{flex:1;min-width:0;padding:4px 6px}
  .ext-music{right:12px;bottom:84px;width:46px;height:46px}
  .mp-panel{right:10px;left:10px;width:auto;bottom:140px}
  .ext-kf{right:12px;bottom:22px;padding:8px 13px 8px 10px;font-size:12.5px}
  .ext-marquee-in span{font-size:12px}
}
</style>

<script>
(function(){
  <?php if ($hasCd): ?>
  /* 倒计时 */
  var endTs = <?= (int)strtotime((string)$ext['cd_end']) ?> * 1000;
  var cdEl = document.getElementById('extCd');
  var nums = document.querySelectorAll('#extCdNums em');
  function tickCd(){
    var left = endTs - Date.now();
    if (left <= 0) { if (cdEl) cdEl.style.display = 'none'; return; }
    var s = Math.floor(left/1000);
    var pad = function(n){ return String(n).padStart(2,'0'); };
    if (nums[0]) { nums[0].textContent = pad(Math.floor(s/86400));
      nums[1].textContent = pad(Math.floor(s%86400/3600));
      nums[2].textContent = pad(Math.floor(s%3600/60));
      nums[3].textContent = pad(s%60); }
  }
  tickCd(); setInterval(tickCd, 1000);
  <?php endif; ?>


  <?php if ($fxSnow || $fxPart): ?>
  /* ===== 视觉特效：画布粒子（pointer-events:none，纯装饰） ===== */
  (function(){
    var cv = document.getElementById('fxCanvas');
    if (!cv) return;
    var ctx = cv.getContext('2d');
    var TYPE = <?= json_encode($fxType) ?>;
    var DENS = <?= $fxDens ?>;
    var useSnow = <?= $fxSnow ? 'true' : 'false' ?>;
    var usePart = <?= $fxPart ? 'true' : 'false' ?>;
    var W, H, items = [], raf = null, last = 0;

    function resize(){
      W = cv.width = window.innerWidth;
      H = cv.height = window.innerHeight;
    }
    resize();
    window.addEventListener('resize', function(){ resize(); build(); });

    function rnd(a, b){ return a + Math.random() * (b - a); }

    function mkSnow(){
      var r = rnd(1.2, 3.6);
      return {
        x: rnd(0, W), y: rnd(-H, H), r: r,
        vy: rnd(.35, 1.5) * (r / 2.4),
        vx: rnd(-.35, .35),
        sw: rnd(0, Math.PI * 2),
        sws: rnd(.008, .022),
        a: rnd(.45, .95)
      };
    }
    function mkSakura(){
      return {
        x: rnd(0, W), y: rnd(-H, 0), r: rnd(3, 6),
        vy: rnd(.5, 1.3), vx: rnd(-.7, .3),
        rot: rnd(0, Math.PI * 2), vr: rnd(-.02, .02),
        a: rnd(.5, .9), sz: rnd(.7, 1.3)
      };
    }
    function mkStar(){
      return {
        x: rnd(0, W), y: rnd(0, H), r: rnd(.7, 2.1),
        a: rnd(.2, .9), tw: rnd(.005, .028), ph: rnd(0, Math.PI * 2),
        vy: rnd(-.12, .12), vx: rnd(-.1, .1)
      };
    }
    function mkRain(){
      return {
        x: rnd(0, W), y: rnd(-H, H), len: rnd(10, 26),
        vy: rnd(7, 14), vx: rnd(-1.2, -.35), a: rnd(.12, .35)
      };
    }

    function build(){
      items = [];
      if (useSnow) {
        var n = TYPE === 'rain' ? Math.round(DENS * .8) : DENS;
        for (var i = 0; i < n; i++) {
          items.push(TYPE === 'sakura' ? mkSakura() : (TYPE === 'rain' ? mkRain() : mkSnow()));
        }
      }
      if (usePart) {
        for (var j = 0; j < Math.round(DENS * .6); j++) items.push(mkStar());
      }
    }
    build();

    function drawSnow(p){
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = 'rgba(255,255,255,' + p.a + ')';
      ctx.fill();
    }
    function drawSakura(p){
      ctx.save();
      ctx.translate(p.x, p.y);
      ctx.rotate(p.rot);
      ctx.globalAlpha = p.a;
      ctx.fillStyle = '#ffb7d5';
      ctx.beginPath();
      // 五瓣花
      for (var k = 0; k < 5; k++) {
        var ang = (Math.PI * 2 / 5) * k;
        ctx.ellipse(Math.cos(ang) * p.r * .55, Math.sin(ang) * p.r * .55,
          p.r * .52 * p.sz, p.r * .32 * p.sz, ang, 0, Math.PI * 2);
      }
      ctx.fill();
      ctx.globalAlpha = 1;
      ctx.restore();
    }
    function drawStar(p, t){
      var a = p.a * (0.45 + 0.55 * Math.sin(t * p.tw + p.ph));
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = 'rgba(255,255,255,' + Math.max(0, a) + ')';
      ctx.fill();
    }
    function drawRain(p){
      ctx.beginPath();
      ctx.strokeStyle = 'rgba(180,205,255,' + p.a + ')';
      ctx.lineWidth = 1;
      ctx.moveTo(p.x, p.y);
      ctx.lineTo(p.x + p.vx * 2.2, p.y + p.len);
      ctx.stroke();
    }

    var tAcc = 0;
    function frame(ts){
      if (typeof ts !== 'number') ts = performance.now();
      var dt = last ? Math.min(3, (ts - last) / 16.67) : 1;
      last = ts;
      tAcc += dt;
      ctx.clearRect(0, 0, W, H);

      for (var i = 0; i < items.length; i++) {
        var p = items[i];
        if (TYPE === 'rain' && p.len) {
          p.x += p.vx * dt; p.y += p.vy * dt;
          if (p.y > H + 30) { p.y = -30; p.x = rnd(0, W); }
          if (p.x < -30) p.x = W + 20;
          drawRain(p);
        } else if (TYPE === 'sakura' && p.sz && p.rot !== undefined) {
          p.sw = (p.sw || 0) + 0.014 * dt;
          p.x += (p.vx + Math.sin(p.sw) * .55) * dt;
          p.y += p.vy * dt;
          p.rot += p.vr * dt;
          if (p.y > H + 20) { p.y = -20; p.x = rnd(0, W); }
          if (p.x < -30) p.x = W + 20;
          if (p.x > W + 30) p.x = -20;
          drawSakura(p);
        } else if (p.tw) {
          // 星点
          p.x += p.vx * dt; p.y += p.vy * dt;
          if (p.x < -10) p.x = W + 5;
          if (p.x > W + 10) p.x = -5;
          if (p.y < -10) p.y = H + 5;
          if (p.y > H + 10) p.y = -5;
          drawStar(p, tAcc);
        } else {
          // 雪花
          p.sw += p.sws * dt;
          p.x += (p.vx + Math.sin(p.sw) * .42) * dt;
          p.y += p.vy * dt;
          if (p.y > H + 8) { p.y = -8; p.x = rnd(0, W); }
          if (p.x < -20) p.x = W + 10;
          if (p.x > W + 20) p.x = -10;
          drawSnow(p);
        }
      }
      raf = requestAnimationFrame(frame);
    }

    // 页面不可见时暂停，省电
    document.addEventListener('visibilitychange', function(){
      if (document.hidden) { if (raf) { cancelAnimationFrame(raf); raf = null; } }
      else if (!raf) { last = 0; raf = requestAnimationFrame(frame); }
    });

    // 移动端减半，降低耗电
    if (window.innerWidth < 700) {
      items = items.slice(0, Math.round(items.length * .55));
    }
    raf = requestAnimationFrame(frame);
  })();
  <?php endif; ?>

  <?php if ($hasMusic): ?>
  /* ================= 音乐播放器 ================= */
  var VOLUME = <?= (int)$music['volume'] ?> / 100;
  var LOOP   = <?= !empty($music['loop']) ? 'true' : 'false' ?>;
  var AUTO   = <?= !empty($music['autoplay']) ? 'true' : 'false' ?>;
  var MODE   = <?= json_encode($music['mode'] ?? 'gem') ?>;

  var audio = document.getElementById('mpAudio');
  var toggle = document.getElementById('mpToggle');
  var panel = document.getElementById('mpPanel');
  var playBtn = document.getElementById('mpPlay');
  var lrcBtn = document.getElementById('mpLrcBtn');
  var lrcBox = document.getElementById('mpLrc');
  var titleEl = document.getElementById('mpTitle');
  var artistEl = document.getElementById('mpArtist');
  var coverEl = document.getElementById('mpCover');
  var fillEl = document.getElementById('mpFill');
  var curEl = document.getElementById('mpCur');
  var durEl = document.getElementById('mpDur');
  var progEl = document.getElementById('mpProg');

  var list = [], idx = 0, lrcLines = [], lrcTimer = null;

  audio.volume = VOLUME;
  // 记忆用户调过的音量
  try {
    var savedV = localStorage.getItem('fkMusicVol');
    if (savedV !== null) audio.volume = Math.max(0, Math.min(1, parseFloat(savedV)));
  } catch(e) {}

  function fmt(s){
    if (!isFinite(s)) return '0:00';
    s = Math.floor(s);
    return Math.floor(s/60) + ':' + String(s%60).padStart(2,'0');
  }

  /* 拉取播放列表（服务端按商户配置生成，随机模式下为邓紫棋歌单） */
  async function loadList(){
    try{
      var r = await fetch('/api/music_playlist', {cache:'no-store'}).then(function(x){ return x.json(); });
      if (r && r.ok && r.list && r.list.length) {
        list = r.list;
        if (MODE !== 'fixed') idx = Math.floor(Math.random() * list.length);
        // 上次是暂停状态 → 只加载音源不自动播
        var shouldPlay = (AUTO !== false) && !window._wasPaused;
        playTrack(idx, shouldPlay);
        return;
      }
    }catch(e){}
    lrcBox.innerHTML = '<div class="mp-lrc-empty">暂无可用音乐</div>';
    titleEl.textContent = '未配置音乐';
  }

  async function resolveUrl(track){
    if (track.u) return track.u;
    if (!track.id) return '';
    try{
      var r = await fetch('/api/music_song?id=' + encodeURIComponent(track.id), {cache:'no-store'}).then(function(x){ return x.json(); });
      return (r && r.ok && r.url) ? r.url : '';
    }catch(e){ return ''; }
  }

  async function loadLrc(track){
    lrcLines = [];
    lrcBox.innerHTML = '<div class="mp-lrc-empty">♪ 纯音乐 / 暂无歌词</div>';
    if (!track.id) return;
    try{
      var r = await fetch('/api/music_lrc?id=' + encodeURIComponent(track.id), {cache:'no-store'}).then(function(x){ return x.json(); });
      if (r && r.ok && r.lines && r.lines.length) {
        lrcLines = r.lines;
        lrcBox.innerHTML = r.lines.map(function(l, i){
          var txt = String(l.s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
          return '<div class="mp-lrc-line" data-i="' + i + '">' + txt + '</div>';
        }).join('');
      }
    }catch(e){}
  }

  function syncLrc(){
    if (!lrcLines.length) return;
    var t = audio.currentTime, cur = -1;
    for (var i = 0; i < lrcLines.length; i++) {
      if (lrcLines[i].t <= t + 0.15) cur = i; else break;
    }
    if (cur < 0) return;
    var nodes = lrcBox.querySelectorAll('.mp-lrc-line');
    if (!nodes[cur] || nodes[cur].classList.contains('act')) return;
    nodes.forEach(function(n){ n.classList.remove('act'); });
    nodes[cur].classList.add('act');
    var wrap = document.getElementById('mpLrcWrap');
    var top = nodes[cur].offsetTop - lrcBox.clientHeight / 2 + nodes[cur].offsetHeight / 2;
    lrcBox.scrollTo({top: Math.max(0, top), behavior:'smooth'});
  }

  async function playTrack(i, autoplay){
    if (!list[i]) return;
    var tr = list[i];
    idx = i;
    titleEl.textContent = tr.t || '未知曲目';
    artistEl.textContent = tr.a || '';
    coverEl.innerHTML = tr.cover ? '<img src="' + tr.cover + '" alt="">' : '🎵';
    lrcBox.scrollTop = 0;
    loadLrc(tr);
    var url = await resolveUrl(tr);
    if (!url) { if (list.length > 1) nextTrack(); return; }
    audio.src = url;
    // 只要商户开了自动播放，就无条件尝试（AUTO 默认 true）
    if (autoplay !== false && AUTO) doPlay();
    else if (autoplay === true) doPlay();
  }

  function doPlay(){
    audio.play().then(function(){
      toggle.classList.add('playing');
      playBtn.textContent = '⏸';
      if (!lrcTimer) lrcTimer = setInterval(syncLrc, 250);
      try { localStorage.setItem('fkMusicOn', '1'); } catch(e) {}
    }).catch(function(){
      // 被浏览器拦截：先静音自动播，等用户首次点击再放开声音
      audio.muted = true;
      audio.play().then(function(){
        toggle.classList.add('playing');
        playBtn.textContent = '⏸';
        window._needUnmute = true;
        if (!lrcTimer) lrcTimer = setInterval(syncLrc, 250);
      }).catch(function(){
        toggle.classList.remove('playing');
        playBtn.textContent = '▶';
        window._needKick = true;
      });
    });
  }

  /* 用户第一次触摸/点击页面 → 解除静音并确保在播 */
  function userActivate(){
    if (window._needUnmute) {
      audio.muted = false;
      audio.volume = VOLUME;
  // 记忆用户调过的音量
  try {
    var savedV = localStorage.getItem('fkMusicVol');
    if (savedV !== null) audio.volume = Math.max(0, Math.min(1, parseFloat(savedV)));
  } catch(e) {}
      window._needUnmute = false;
      toast('🎵 音乐已开启');
    } else if (window._needKick || audio.paused) {
      if (audio.src) doPlay();
    }
  }
  ['click','touchstart','keydown'].forEach(function(ev){
    document.addEventListener(ev, userActivate, {passive:true});
  });
  function doPause(){
    audio.pause();
    toggle.classList.remove('playing');
    playBtn.textContent = '▶';
  }
  function nextTrack(){
    if (!list.length) return;
    playTrack((idx + 1) % list.length, true);
  }

  audio.addEventListener('timeupdate', function(){
    var d = audio.duration || 0;
    if (d > 0) {
      fillEl.style.width = (audio.currentTime / d * 100) + '%';
      curEl.textContent = fmt(audio.currentTime);
      durEl.textContent = fmt(d);
    }
  });
  audio.addEventListener('ended', function(){ if (LOOP && list.length === 1) { audio.currentTime = 0; doPlay(); } else nextTrack(); });
  audio.addEventListener('error', function(){ if (list.length > 1) nextTrack(); });

  playBtn.onclick = function(){ audio.paused ? doPlay() : doPause(); };
  document.getElementById('mpNext').onclick = nextTrack;
  document.getElementById('mpPrev').onclick = function(){
    if (!list.length) return;
    playTrack((idx - 1 + list.length) % list.length, true);
  };
  lrcBtn.onclick = function(){
    panel.classList.toggle('lrc-on');
    lrcBtn.classList.toggle('on');
  };
  progEl.onclick = function(e){
    var d = audio.duration || 0;
    if (!d) return;
    var r = progEl.getBoundingClientRect();
    audio.currentTime = Math.max(0, Math.min(d, (e.clientX - r.left) / r.width * d));
  };
  toggle.onclick = function(){
    panel.classList.toggle('show');
    if (panel.classList.contains('show') && audio.src === '') loadList();
  };
  // 键盘：面板打开时空格暂停/播放
  document.addEventListener('keydown', function(e){
    if (e.code === 'Space' && panel.classList.contains('show')
        && !/^(INPUT|TEXTAREA|SELECT)$/.test((e.target.tagName || '').toUpperCase())) {
      e.preventDefault();
      audio.paused ? doPlay() : doPause();
    }
  });

  // 点面板外收起
  document.addEventListener('click', function(e){
    if (!panel.classList.contains('show')) return;
    if (panel.contains(e.target) || toggle.contains(e.target)) return;
    panel.classList.remove('show');
  });

  // 进店立即加载并尝试自动播放
  /* ============ 暂停 / 继续（播放器始终保留，可随时恢复） ============ */
  function syncPausedUI(){
    var paused = audio.paused;
    toggle.classList.toggle('paused', paused);
    playBtn.textContent = paused ? '▶' : '⏸';
    var qx = document.getElementById('mpQuickOff');
    if (qx) {
      qx.textContent = paused ? '▶' : '❚❚';
      qx.title = paused ? '继续播放' : '暂停音乐';
    }
    var ob = document.getElementById('mpOff');
    if (ob) {
      ob.textContent = paused ? '▶' : '❚❚';
      ob.title = paused ? '继续播放' : '暂停音乐';
    }
  }

  function togglePlay(){
    if (!audio.src) {           // 还没加载过 → 先加载再播
      loadList();
      return;
    }
    if (audio.paused) {
      audio.muted = false;
      doPlay();
      toast('▶ 继续播放');
    } else {
      audio.pause();
      toast('❚❚ 已暂停音乐');
    }
    setTimeout(syncPausedUI, 60);
  }

  // 悬浮球右上角：暂停 / 继续
  var quickOff = document.getElementById('mpQuickOff');
  if (quickOff) quickOff.onclick = function(e){ e.stopPropagation(); togglePlay(); };
  // 面板里的按钮：同上
  var offBtn = document.getElementById('mpOff');
  if (offBtn) offBtn.onclick = function(){ togglePlay(); };

  // 记住上次是暂停状态：下次进店保持暂停（但不隐藏播放器）
  var wasPaused = false;
  try { wasPaused = localStorage.getItem('fkMusicPaused') === '1'; } catch(e) {}
  audio.addEventListener('pause', function(){
    try { localStorage.setItem('fkMusicPaused', '1'); } catch(e) {}
    syncPausedUI();
  });
  audio.addEventListener('play', function(){
    try { localStorage.setItem('fkMusicPaused', '0'); } catch(e) {}
    syncPausedUI();
  });

  // 长按悬浮球：重置为自动播放（清掉暂停记忆）
  var pressTimer = null;
  toggle.addEventListener('touchstart', function(){
    pressTimer = setTimeout(function(){
      try { localStorage.removeItem('fkMusicPaused'); } catch(e) {}
      toast('已恢复自动播放，下次进店会播');
    }, 1500);
  }, {passive:true});
  toggle.addEventListener('touchend', function(){ clearTimeout(pressTimer); }, {passive:true});

  window._wasPaused = wasPaused;

  loadList();
  <?php endif; ?>
})();
</script>
<?php
}
