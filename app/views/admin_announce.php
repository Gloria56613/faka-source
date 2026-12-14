<?php require __DIR__.'/_admin.php'; admin_header('公告管理','announce'); ?>
<div class="panel" style="margin-bottom:16px;border-left:4px solid var(--c1)">
  <h2>📢 <?= $super ? '平台公告（发给所有商户）' : '我的公告' ?></h2>
  <div class="hint" style="line-height:1.9">
    <?php if ($super): ?>
      你发布的是<b>平台公告</b>，所有商户下次进后台都会强制阅读，必须读满设定秒数才能操作。<br>
      适合合规红线、规则变更、费率调整、系统维护等重要通知。
    <?php else: ?>
      你发布的是<b>店铺自己的公告</b>，只有你自己会在后台看到，不影响其他商家。<br>
      可以用来提醒自己待办事项、活动安排等。平台公告由平台方统一发布，你也能看到。
    <?php endif; ?>
  </div>
</div>

<div class="panel" style="margin-bottom:16px">
  <h2><?= $super ? '发布平台公告' : '发布我的公告' ?></h2>
  <form onsubmit="return annSave(event)">
    <input type="hidden" name="id" value="0">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
      <div class="fld" style="grid-column:1/-1"><label>公告标题 <span class="req">*</span></label>
        <input name="title" placeholder="如：关于禁止上架赌博/个人信息类商品的通知" maxlength="120" required></div>
      <div class="fld"><label>公告等级</label>
        <select name="level">
          <option value="danger">⛔ 红线禁令（红色，最醒目）</option>
          <option value="warn">⚠️ 重要提醒（橙色）</option>
          <option value="info" selected>📢 普通公告（蓝色）</option>
        </select></div>
      <?php if ($super): ?>
      <div class="fld"><label>发送对象</label>
        <select name="audience">
          <option value="merchants" selected>所有商户</option>
          <option value="all">所有商户 + 平台方</option>
          <option value="super">仅平台方</option>
        </select></div>
      <?php else: ?>
      <input type="hidden" name="audience" value="merchants">
      <?php endif; ?>
      <div class="fld"><label>强制阅读秒数（0 = 仅需点击）</label>
        <input name="force_sec" type="number" value="2" min="0" max="60"></div>
      <div class="fld"><label>状态</label>
        <select name="enabled"><option value="1" selected>立即生效</option><option value="0">暂不生效</option></select></div>
    </div>
    <div class="fld"><label>公告正文 <span class="req">*</span></label>
      <textarea name="body" rows="12" required placeholder="支持换行，纯文本展示。建议写清：禁止什么、允许什么、违反后果、生效时间。"></textarea>
      <div class="hint">正文会以等宽排版原样展示，换行会保留，适合写条款式内容。</div></div>
    <div style="display:flex;gap:10px;align-items:center">
      <button class="btn">📤 发布公告</button>
      <button type="button" class="btn gray" onclick="fillTemplate()">填入合规模板</button>
      <span class="hint">发布后商户需重新阅读（修改内容可勾选下方选项强制重读）</span>
    </div>
  </form>
</div>

<div class="panel">
  <h2>已发布公告（<?= count($list) ?>）</h2>
  <div style="overflow-x:auto">
  <table class="tbl" style="min-width:820px">
    <tr><th>ID</th><th>归属</th><th>标题</th><th>等级</th><th>强制</th><th>已读</th><th>状态</th><th>发布时间</th><th>操作</th></tr>
    <?php foreach ($list as $a): $m = ann_meta($a['level']); ?>
    <tr>
      <td><?= (int)$a['id'] ?></td>
      <td style="font-size:12px;white-space:nowrap"><?= (int)$a['merchant_id'] === 0
        ? '<span class="st s1">平台</span>'
        : '<span class="st s2">本店</span>' ?></td>
      <td style="max-width:220px;word-break:break-all"><b><?= e($a['title']) ?></b></td>
      <td><span class="st" style="background:<?= $m['bg'] ?>;color:<?= $m['color'] ?>"><?= $m['icon'] ?> <?= $m['label'] ?></span></td>
      <td><?= (int)$a['force_sec'] ?> 秒</td>
      <td><b><?= (int)$a['readcnt'] ?></b><span style="color:var(--tx2);font-size:12px"> / <?= (int)$a['totalcnt'] ?></span></td>
      <td><span class="st <?= (int)$a['enabled']?'s2':'s3' ?>"><?= (int)$a['enabled']?'生效中':'已停用' ?></span></td>
      <td style="font-size:11.5px;color:var(--tx2);white-space:nowrap"><?= e(substr($a['created_at'],0,16)) ?></td>
      <td style="white-space:nowrap">
        <?= adm_btn('/admin/announce?act=toggle',['id'=>(int)$a['id']],(int)$a['enabled']?'停用':'启用','btn sm gray','切换该公告的生效状态？') ?>
        <?= adm_btn('/admin/announce?act=reset',['id'=>(int)$a['id']],'重置已读','btn sm ghost','清空已读记录，所有商户需要重新阅读？') ?>
        <?= adm_btn('/admin/announce?act=del',['id'=>(int)$a['id']],'删除','btn sm err','彻底删除该公告？') ?>
      </td>
    </tr>
    <?php endforeach; if (!$list): ?>
    <tr><td colspan="9"><div class="empty"><div class="ic">📢</div>还没有发布公告</div></td></tr>
    <?php endif; ?>
  </table></div>
</div>

<script>
function annSave(e){
  e.preventDefault();
  var f = e.target, d = {};
  ['id','title','level','audience','force_sec','enabled','body'].forEach(function(k){
    var el = f.elements[k]; d[k] = el ? el.value : '';
  });
  apiPost('/admin/announce?act=save', d).then(function(r){
    if (r.ok) { toast('✅ ' + r.msg); setTimeout(function(){ location.reload(); }, 800); }
    else toast(r.msg || '发布失败', 1);
  });
  return false;
}
function fillTemplate(){
  var f = document.querySelector('form');
  f.elements['title'].value = '关于规范商品上架范围的通知';
  f.elements['level'].value = 'warn';
  f.elements['body'].value =
`【本平台允许上架】
· 知识库、教程资料（须拥有合法权利）
· 自有软件授权、正版卡密与激活码（须有合法来源）
· 自有服务类商品

【本平台严禁上架（一经发现立即下架 + 停用店铺 + 举报）】
· 博彩赌博、赌球、抽奖返利、传销、非法集资、洗钱、套现、跑分
· 色情低俗内容、色情会员、擦边引流
· 毒品、制毒原料、易制毒化学品、麻醉精神药品
· 公民个人信息：户籍、身份证号、行踪轨迹、开房记录、通话记录、
  快递面单、银行卡四要素/三要素、人脸照片、学籍医疗数据
· 黑客工具、木马病毒、钓鱼站、破解补丁、Keygen、外挂、私服、DDoS
· 买卖实名账号、营业执照、对公账户、手机卡/流量卡、支付账户
· 盗版资源、侵权内容、虚假充值卡、无法兑现的承诺型商品

【责任划分】
所售商品的合法性、真实性、售后责任全部由商户本人承担。
因违规产生的行政、民事、刑事责任与平台及平台运营者无关。
平台有权在不事先通知的情况下下架商品、停用店铺、删除数据。

请立即自查店铺内商品，不符合规定的请在本通知发布后 24 小时内下架。`;
}
</script>
<?php admin_footer(); ?>
