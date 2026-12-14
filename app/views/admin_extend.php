<?php require __DIR__.'/_admin.php'; admin_header('扩展中心','extend'); ?>
<div class="panel" style="margin-bottom:16px;background:linear-gradient(135deg,#f6f4ff,#fbf8ff);border:1px solid #e3ddff">
  <h2>🧩 扩展中心</h2>
  <div class="hint" style="line-height:1.9">
    这里的功能是店铺的加分项：背景音乐、滚动字幕、促销倒计时、悬浮客服等。
    每个商户独立配置，只影响你自己的店铺前台。
  </div>
</div>

<!-- ============ 音乐点播 ============ -->
<div class="panel" style="margin-bottom:16px">
  <h2>🎵 音乐点播 <span class="st <?= !empty($music['enabled'])?'s2':'s3' ?>" style="margin-left:auto"><?= !empty($music['enabled'])?'已启用':'未启用' ?></span></h2>

  <form onsubmit="return saveMusic(event)" id="mf">
    <label class="sw"><input type="checkbox" name="enabled" value="1" <?= !empty($music['enabled'])?'checked':'' ?>> 启用店铺背景音乐</label>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
      <div class="fld"><label>播放模式</label>
        <select name="mode" id="mmode" onchange="modeSwitch()">
          <option value="gem" <?= ($music['mode']??'gem')==='gem'?'selected':'' ?>>🎲 邓紫棋随机播放（默认）</option>
          <option value="fixed" <?= $music['mode']==='fixed'?'selected':'' ?>>📌 固定播放一首</option>
          <option value="custom" <?= $music['mode']==='custom'?'selected':'' ?>>🎼 只播我上传的歌单</option>
        </select>
        <div class="hint">邓紫棋模式：随机抽取她的歌，带歌词滚动</div>
      </div>
      <div class="fld"><label>音量 <span id="volShow"><?= (int)$music['volume'] ?></span>%</label>
        <input type="range" name="volume" id="mvol" min="0" max="100" value="<?= (int)$music['volume'] ?>"
          oninput="document.getElementById('volShow').textContent=this.value" style="width:100%;accent-color:var(--c1)">
      </div>
    </div>

    <!-- 固定曲目 -->
    <div id="fixedBox" style="display:<?= $music['mode']==='fixed'?'':'none' ?>">
      <div class="fld"><label>音乐地址（选填，可用下面的上传）</label>
        <input name="track" id="mtrack" value="<?= e($music['track']) ?>" placeholder="https://... 或 /music/xxx.mp3">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
        <div class="fld"><label>曲名</label><input name="title" value="<?= e($music['title']) ?>" placeholder="光年之外"></div>
        <div class="fld"><label>歌手</label><input name="artist" value="<?= e($music['artist']) ?>" placeholder="邓紫棋"></div>
      </div>
      <div class="fld"><label>上传音频（MP3/M4A/OGG/WAV/FLAC/AAC，≤20MB）</label>
        <label class="btn sm ghost" style="cursor:pointer">📁 选择文件<input type="file" hidden accept="audio/*,.mp3,.m4a,.ogg,.wav,.flac,.aac" onchange="upAudio(this)"></label>
        <span class="hint" id="upState" style="margin-left:8px"></span>
      </div>

      <div class="fld"><label>在线搜索歌曲（自动带歌词）</label>
        <div style="display:flex;gap:7px">
          <input id="msearch" placeholder="输入歌名或歌手，如：邓紫棋 泡沫" style="flex:1">
          <button type="button" class="btn sm" onclick="doSearch()">搜索</button>
        </div>
        <div id="mres" style="margin-top:9px;display:grid;gap:6px;max-height:230px;overflow:auto"></div>
      </div>

      <div class="fld"><label>或者从内置歌单挑一首</label>
        <div style="display:flex;gap:7px;flex-wrap:wrap">
          <?php foreach ($gem['tracks'] as $t): ?>
          <button type="button" class="btn sm gray" onclick='pickGem(<?= json_encode((string)$t['u'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>,<?= json_encode((string)$t['t'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>,<?= json_encode((string)$t['a'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'>
            <?= e($t['t']) ?>
          </button>
          <?php endforeach; ?>
        </div>
        <div class="hint" style="margin-top:6px">这些是内置歌单位置，如果没有上传对应文件，建议用上面的上传功能</div>
      </div>
    </div>

    <!-- 自定义歌单 -->
    <div class="fld"><label>自定义歌单（可选，会优先播放；最多 20 首）</label>
      <div id="customList" style="display:grid;gap:7px;margin-bottom:8px"></div>
      <button type="button" class="btn sm ghost" onclick="addCustom()">＋ 添加一首</button>
      <input type="hidden" name="custom" id="customData">
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
      <div class="fld"><label>播放范围</label>
        <select name="scene">
          <option value="shop" <?= $music['scene']==='shop'?'selected':'' ?>>仅店铺前台</option>
          <option value="all" <?= $music['scene']==='all'?'selected':'' ?>>前台 + 订单页</option>
        </select>
      </div>
      <div class="fld"><label>播放选项</label>
        <label style="display:block;font-size:13px"><input type="checkbox" name="autoplay" value="1" <?= !empty($music['autoplay'])?'checked':'' ?>> 自动尝试播放</label>
        <label style="display:block;font-size:13px"><input type="checkbox" name="loop" value="1" <?= !empty($music['loop'])?'checked':'' ?>> 循环播放</label>
        <label style="display:block;font-size:13px"><input type="checkbox" name="show_float" value="1" <?= !empty($music['show_float'])?'checked':'' ?>> 显示悬浮播放器</label>
      </div>
    </div>

    <div style="display:flex;gap:10px;align-items:center;margin-top:6px">
      <button class="btn">💾 保存音乐设置</button>
      <button type="button" class="btn ghost sm" onclick="previewMusic()">▶ 本地试听</button>
      <span class="hint">浏览器限制：必须用户点过页面才能出声，悬浮播放器首次点击即可播放</span>
    </div>
  </form>
</div>

<!-- ============ 其它扩展 ============ -->
<div class="panel" style="margin-bottom:16px">
  <h2>📢 滚动字幕条</h2>
  <form onsubmit="return saveExt(event)" class="extform">
    <label class="sw"><input type="checkbox" name="marquee_enabled" value="1" <?= !empty($ext['marquee_enabled'])?'checked':'' ?>> 启用顶部滚动字幕</label>
    <div class="fld"><label>字幕内容</label>
      <textarea name="marquee_text" rows="2" placeholder="例：全站满 50 减 5，付款后自动发货，售后请加 QQ"><?= e($ext['marquee_text']) ?></textarea></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
      <div class="fld"><label>滚动速度（秒/圈，越小越快）</label>
        <input name="marquee_speed" type="number" min="8" max="60" value="<?= (int)$ext['marquee_speed'] ?>"></div>
      <div class="fld"><label>背景颜色</label>
        <input name="marquee_color" type="color" value="<?= e($ext['marquee_color']) ?>" style="height:42px;padding:4px"></div>
    </div>
    <button class="btn sm">💾 保存字幕设置</button>
  </form>
</div>

<div class="panel" style="margin-bottom:16px">
  <h2>⏰ 限时促销倒计时</h2>
  <form onsubmit="return saveExt(event)" class="extform">
    <label class="sw"><input type="checkbox" name="cd_enabled" value="1" <?= !empty($ext['cd_enabled'])?'checked':'' ?>> 启用倒计时横幅</label>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
      <div class="fld"><label>活动标题</label>
        <input name="cd_title" value="<?= e($ext['cd_title']) ?>" placeholder="限时特惠"></div>
      <div class="fld"><label>结束时间</label>
        <input name="cd_end" type="datetime-local" value="<?= e($ext['cd_end']) ?>"></div>
      <div class="fld"><label>主色</label>
        <input name="cd_color" type="color" value="<?= e($ext['cd_color']) ?>" style="height:42px;padding:4px"></div>
    </div>
    <div class="hint" style="margin-bottom:10px">到期后横幅自动隐藏，不影响商品价格</div>
    <button class="btn sm">💾 保存倒计时设置</button>
  </form>
</div>


<div class="panel" style="margin-bottom:16px">
  <h2>🏪 开店推广</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:12px">
    这是你店铺里的「免费开店」推广位，引导访客也来开店。<br>
    不想给别人导流就关掉——关掉后你店铺里完全看不到任何开店提示。
  </div>
  <form onsubmit="return saveExt(event)" class="extform">
    <label class="sw"><input type="checkbox" name="open_banner" value="1" <?= !empty($ext['open_banner'])?'checked':'' ?>> 首页底部显示「免费开店」横幅</label>
    <label class="sw"><input type="checkbox" name="open_nav" value="1" <?= !empty($ext['open_nav'])?'checked':'' ?>> 顶部导航显示 🏪 开店图标</label>
    <div style="display:grid;gap:0 14px;margin-top:6px">
      <div class="fld"><label>横幅主标题</label>
        <input name="open_banner_tx" value="<?= e($ext['open_banner_tx'] ?: '想拥有自己的发卡店铺？') ?>" placeholder="想拥有自己的发卡店铺？"></div>
      <div class="fld"><label>横幅副标题</label>
        <input name="open_banner_sub" value="<?= e($ext['open_banner_sub'] ?: '免费开店 · 上传商品自动发货 · 收款直接进你账户 · 3 分钟上线') ?>"></div>
    </div>
    <button class="btn sm">💾 保存开店推广设置</button>
  </form>
</div>

<div class="panel" style="margin-bottom:16px">
  <h2>💬 联系商家</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:12px">
    买家在前台右下角会看到一个「联系商家」悬浮按钮，点开显示你配置的所有联系方式。<br>
    <b>邮箱为必填项</b>，QQ / 微信填了就会显示，点一下直接复制。
  </div>
  <form onsubmit="return saveExt(event)" class="extform">
    <label class="sw"><input type="checkbox" name="kf_enabled" value="1" <?= !empty($ext['kf_enabled'])?'checked':'' ?>> 在店铺显示「联系商家」按钮</label>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
      <div class="fld" style="grid-column:1/-1"><label>联系邮箱 <span class="req">*</span></label>
        <input name="shop_email" value="<?= e(msetting('shop_email','') ?: (merchant()['email'] ?? '')) ?>" placeholder="你的邮箱，买家会看到并能直接发信">
        <div class="hint">点击后直接调起发邮件，买家遇到问题第一时间联系到你</div></div>
      <div class="fld"><label>联系 QQ</label>
        <input name="shop_contact" value="<?= e(msetting('shop_contact','')) ?>" placeholder="选填，如 12345678">
        <div class="hint">点击直接复制 QQ 号</div></div>
      <div class="fld"><label>微信号</label>
        <input name="shop_wechat" value="<?= e(msetting('shop_wechat','')) ?>" placeholder="选填">
        <div class="hint">点击直接复制微信号</div></div>
      <div class="fld"><label>客服 QQ 群</label>
        <input name="shop_qqgroup" value="<?= e(msetting('shop_qqgroup','')) ?>" placeholder="选填">
        <div class="hint">点击直接复制群号</div></div>
      <div class="fld"><label>按钮文字</label>
        <input name="kf_text" value="<?= e($ext['kf_text'] ?: '联系商家') ?>" placeholder="联系商家"></div>
    </div>
    <button class="btn sm">💾 保存联系商家设置</button>
  </form>
</div>


<div class="panel" style="margin-bottom:16px">
  <h2>✨ 视觉特效（纯装饰，不影响点击）</h2>
  <form onsubmit="return saveExt(event)" class="extform">
    <div class="hint" style="margin-bottom:12px">这些特效只是背景装饰层，设置了 <code>pointer-events:none</code>，绝不会挡住按钮或商品卡片的点击。</div>
    <label class="sw"><input type="checkbox" name="fx_snow" value="1" <?= !empty($ext['fx_snow'])?'checked':'' ?>> ❄️ 开启全屏飘落特效</label>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
      <div class="fld"><label>特效样式</label>
        <select name="fx_type">
          <option value="snow" <?= ($ext['fx_type']??'snow')==='snow'?'selected':'' ?>>❄️ 雪花飘落</option>
          <option value="sakura" <?= ($ext['fx_type']??'')==='sakura'?'selected':'' ?>>🌸 樱花花瓣</option>
          <option value="rain" <?= ($ext['fx_type']??'')==='rain'?'selected':'' ?>>🌧 细雨</option>
          <option value="star" <?= ($ext['fx_type']??'')==='star'?'selected':'' ?>>❄️ 白色圆点</option>
        </select></div>
      <div class="fld"><label>密度（10-120，越大越多）</label>
        <input name="fx_snow_density" type="number" min="10" max="120" value="<?= (int)($ext['fx_snow_density']??40) ?>"></div>
    </div>
    <label class="sw"><input type="checkbox" name="fx_particle" value="1" <?= !empty($ext['fx_particle'])?'checked':'' ?>> ✨ 星光粒子（背景闪烁点）</label>
    <label class="sw"><input type="checkbox" name="fx_avatar" value="1" <?= !empty($ext['fx_avatar'])?'checked':'' ?>> 💫 动态头像框（店铺头像旋转光环）</label>
    <label class="sw"><input type="checkbox" name="fx_glow" value="1" <?= !empty($ext['fx_glow'])?'checked':'' ?>> 🌈 卡片流光（商品hover时扫光）</label>
    <div class="hint" style="margin-bottom:10px">手机上会自动降低密度，页面切到后台时动画暂停以省电。</div>
    <button class="btn sm">💾 保存特效设置</button>
  </form>
</div>
<div class="panel">
  <h2>🧩 已启用的扩展</h2>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:11px">
    <?php foreach ($mods as $k => $m): ?>
    <div style="border:1px solid var(--line);border-radius:12px;padding:13px;background:#fbfcfe">
      <div style="font-size:19px;margin-bottom:5px"><?= $m['icon'] ?></div>
      <b style="font-size:13.5px"><?= e($m['name']) ?></b>
      <div class="hint" style="margin-top:4px;line-height:1.6"><?= e($m['desc']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
var CUSTOM = <?= json_encode(array_values((array)($music['custom'] ?? (object)[])), JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
var PLAYLIST = <?= json_encode(music_playlist(), JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;

function modeSwitch(){
  document.getElementById('fixedBox').style.display =
    document.getElementById('mmode').value === 'fixed' ? '' : 'none';
}
function pickGem(u, t, a){
  document.getElementById('mtrack').value = u;
  document.querySelector('#mf input[name=title]').value = t;
  document.querySelector('#mf input[name=artist]').value = a;
  toast('已选择：' + t);
}
async function upAudio(inp){
  if (!inp.files[0]) return;
  var st = document.getElementById('upState');
  st.textContent = '上传中…';
  var fd = new FormData(); fd.append('file', inp.files[0]);
  try {
    var r = await fetch('/admin/extend?act=music_upload', {method:'POST', body:fd, headers:{'X-CSRF': window.CSRF}}).then(x => x.json());
    if (r.ok) {
      document.getElementById('mtrack').value = r.url;
      if (!document.querySelector('#mf input[name=title]').value)
        document.querySelector('#mf input[name=title]').value = inp.files[0].name.replace(/\.[^.]+$/, '');
      st.textContent = '✅ 已上传 ' + r.kb + 'KB';
      toast('音频已上传');
    } else { st.textContent = ''; toast(r.msg || '上传失败', 1); }
  } catch(e){ st.textContent = ''; toast('上传失败', 1); }
  inp.value = '';
}
function renderCustom(){
  var box = document.getElementById('customList');
  box.innerHTML = CUSTOM.map(function(t, i){
    return '<div style="display:flex;gap:7px;align-items:center">'
      + '<input value="' + esc(t.t||'') + '" placeholder="曲名" oninput="CUSTOM['+i+'].t=this.value" style="flex:1;padding:7px 10px;font-size:13px">'
      + '<input value="' + esc(t.a||'') + '" placeholder="歌手" oninput="CUSTOM['+i+'].a=this.value" style="width:110px;padding:7px 10px;font-size:13px">'
      + '<input value="' + esc(t.u||'') + '" placeholder="音频地址" oninput="CUSTOM['+i+'].u=this.value" style="flex:1.4;padding:7px 10px;font-size:13px;font-family:monospace">'
      + '<label class="btn sm ghost" style="cursor:pointer;flex:none">上传<input type="file" hidden accept="audio/*" onchange="upCustom(this,'+i+')"></label>'
      + '<button type="button" class="btn sm err" onclick="CUSTOM.splice('+i+',1);renderCustom()">删</button>'
      + '</div>';
  }).join('');
}
function addCustom(){ if (CUSTOM.length >= 20) return toast('最多 20 首', 1); CUSTOM.push({t:'',a:'',u:''}); renderCustom(); }
async function upCustom(inp, i){
  if (!inp.files[0]) return;
  var fd = new FormData(); fd.append('file', inp.files[0]);
  var r = await fetch('/admin/extend?act=music_upload', {method:'POST', body:fd, headers:{'X-CSRF': window.CSRF}}).then(x=>x.json());
  if (r.ok) { CUSTOM[i].u = r.url; if (!CUSTOM[i].t) CUSTOM[i].t = inp.files[0].name.replace(/\.[^.]+$/, ''); renderCustom(); toast('已上传'); }
  else toast(r.msg||'失败',1);
}
async function saveMusic(e){
  e.preventDefault();
  var f = e.target, d = {
    enabled: f.enabled.checked ? 1 : 0,
    mode: f.mode.value,
    track: f.track.value.trim(),
    title: f.title.value.trim(),
    artist: f.artist.value.trim(),
    volume: f.volume.value,
    autoplay: f.autoplay.checked ? 1 : 0,
    loop: f.loop.checked ? 1 : 0,
    show_float: f.show_float.checked ? 1 : 0,
    scene: f.scene.value,
    song_id: window._pickedId || '',
    custom: JSON.stringify(CUSTOM)
  };
  var r = await apiPost('/admin/extend?act=music_save', d);
  if (r.ok) { toast('✅ ' + r.msg); setTimeout(function(){ location.reload(); }, 700); }
  else toast(r.msg || '保存失败', 1);
  return false;
}
function previewMusic(){
  var f = document.getElementById('mf');
  var url = f.track.value.trim();
  if (!url && PLAYLIST.length) url = PLAYLIST[0].u;
  if (!url) return toast('还没有可试听的音乐', 1);
  var a = new Audio(url);
  a.volume = (parseInt(f.volume.value) || 45) / 100;
  a.play().then(()=>toast('正在试听…')).catch(()=>toast('试听失败：文件不存在或格式不支持', 1));
}
async function saveExt(e){
  e.preventDefault();
  var f = e.target, d = {};
  Array.prototype.forEach.call(f.elements, function(el){
    if (!el.name) return;
    d[el.name] = (el.type === 'checkbox') ? (el.checked ? 1 : 0) : el.value;
  });
  // 三个表单共用一个保存接口，需要合并其它表单的当前值，避免相互覆盖
  document.querySelectorAll('.extform').forEach(function(form){
    Array.prototype.forEach.call(form.elements, function(el){
      if (!el.name) return;
      d[el.name] = (el.type === 'checkbox') ? (el.checked ? 1 : 0) : el.value;
    });
  });
  var r = await apiPost('/admin/extend?act=ext_save', d);
  if (r.ok) { toast('✅ ' + r.msg); setTimeout(function(){ location.reload(); }, 700); }
  else toast(r.msg || '保存失败', 1);
  return false;
}
function esc(s){
  return String(s == null ? '' : s)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}
async function doSearch(){
  var kw = document.getElementById('msearch').value.trim();
  if (!kw) return toast('请输入歌名或歌手', 1);
  var box = document.getElementById('mres');
  box.innerHTML = '<div class="hint">搜索中…</div>';
  try{
    var r = await fetch('/api/music_search?k=' + encodeURIComponent(kw)).then(function(x){ return x.json(); });
    if (!r.ok || !r.list.length) { box.innerHTML = '<div class="hint">没找到结果，换个关键词试试</div>'; return; }
    box.innerHTML = r.list.map(function(x, i){
      return '<div style="display:flex;gap:9px;align-items:center;padding:8px 10px;border:1px solid var(--line);border-radius:9px;background:#fff">'
        + '<div style="flex:1;min-width:0"><div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">'
        + esc(x.t) + '</div><div style="font-size:11.5px;color:var(--tx2)">'
        + esc(x.a) + '</div></div>'
        + '<button type="button" class="btn sm ghost" onclick="pickSong(' + i + ')">选它</button></div>';
    }).join('');
    window._found = r.list;
  }catch(e){ box.innerHTML = '<div class="hint">搜索失败，请重试</div>'; }
}
function pickSong(i){
  var x = (window._found || [])[i];
  if (!x) return;
  document.getElementById('mmode').value = 'fixed';
  modeSwitch();
  document.querySelector('#mf input[name=title]').value = x.t;
  document.querySelector('#mf input[name=artist]').value = x.a;
  document.getElementById('mtrack').value = '';
  window._pickedId = x.id;
  toast('已选择：' + x.t + '（保存后生效）');
}

renderCustom();
modeSwitch();
</script>
<?php admin_footer(); ?>
