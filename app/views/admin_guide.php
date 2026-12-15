<?php require __DIR__ . '/_admin.php'; admin_header('收款配置教程', 'guide'); ?>

<?php if (function_exists('merchant_uses_platform_collect') && merchant_uses_platform_collect((int)(merchant()['id'] ?? 0))): ?>
<div class="panel" style="margin-bottom:16px;border-left:4px solid #12b76a;background:linear-gradient(135deg,#f2fdf7,#fff)">
  <h2>✅ 你的店铺已开启平台统一收款</h2>
  <div style="font-size:13.5px;line-height:2;color:#065f46">
    买家付款使用<b>平台管理员的收款通道</b>，你不需要、也不能自行配置下面的收款通道；本页教程主要供「商户自收」店铺参考。<br>
    平台按当前手续费率结算后计入你的余额，请到 <a href="/admin/withdraws" style="color:var(--c1);font-weight:700">余额与提现</a> 提交提现申请。
  </div>
</div>
<?php endif; ?>

<div class="panel" style="margin-bottom:16px">
  <h2>📖 收款配置完整教程</h2>
  <div class="hint" style="line-height:2">
    这份教程手把手教你把第三方收款接到店铺。<b>钱直接进你的账户，平台不碰你的钱</b>。<br>
    建议按顺序看完再动手，全程大约 20 分钟。
  </div>
</div>

<?php
/* ========== 重要声明 ========== */
?>
<div class="panel" style="margin-bottom:16px;background:#fffbeb;border-color:#fde68a">
  <h2 style="color:#92400e">⚠️ 关于第三方平台收费（务必先看）</h2>
  <div style="font-size:13.5px;line-height:2;color:#78350f">
    <p style="margin:0 0 10px"><b>1. 平台不收取任何开通费用。</b>「梦璃发卡网」只提供发卡工具，<u>不会</u>以任何名义收取开户费、保证金、审核费、年费、押金。</p>
    <p style="margin:0 0 10px"><b>2. 第三方平台可能收费，那是他们的规定。</b>易支付、虎皮椒这类支付服务商可能会收取：
      <span style="display:inline-block;background:#fef3c7;padding:1px 7px;border-radius:5px;margin:0 3px">通道开通费</span>
      <span style="display:inline-block;background:#fef3c7;padding:1px 7px;border-radius:5px;margin:0 3px">结算手续费（约 0.4%～3%）</span>
      <span style="display:inline-block;background:#fef3c7;padding:1px 7px;border-radius:5px;margin:0 3px">提现费</span>
      <span style="display:inline-block;background:#fef3c7;padding:1px 7px;border-radius:5px;margin:0 3px">会员年费</span>
      —— <b>这些费用与我们无关，我们一分钱不收，也不参与你和支付平台之间的任何资金往来。</b></p>
    <p style="margin:0 0 10px"><b>3. 你和支付平台是独立的合作关系。</b>你的账户安全、资金结算、发票税务、合规责任，都由你和那个平台直接处理。</p>
    <p style="margin:0"><b>4. 我们没有和任何支付平台有推广分成。</b>下面列出的平台只是常见的可选方案，你完全可以选别的。</p>
  </div>
</div>

<?php
/* ========== 三条主流路线 ========== */
?>
<div class="panel" style="margin-bottom:16px">
  <h2>🗺 三条路线，挑一条就行</h2>
  <div style="display:grid;gap:12px;margin-top:6px">
    <div style="border:1px solid var(--line);border-radius:11px;padding:13px 15px;background:#f8f9ff">
      <b style="color:#4338ca">① 易支付协议（推荐新手）</b>
      <div style="font-size:12.5px;color:#4a5266;line-height:1.9;margin-top:5px">
        最容易上手。一个接口同时支持支付宝 + 微信，填 3 个字段就完事。
        <b>个人可以申请</b>，适合刚起步。
      </div>
    </div>
    <div style="border:1px solid var(--line);border-radius:11px;padding:13px 15px;background:#f8f9ff">
      <b style="color:#4338ca">② 虎皮椒 XunHuPay</b>
      <div style="font-size:12.5px;color:#4a5266;line-height:1.9;margin-top:5px">
        个人可申请的微信/支付宝通道，审核相对宽松。适合没有营业执照的个人卖家。
      </div>
    </div>
    <div style="border:1px solid var(--line);border-radius:11px;padding:13px 15px;background:#f8f9ff">
      <b style="color:#4338ca">③ 官方直连（适合有营业执照的）</b>
      <div style="font-size:12.5px;color:#4a5266;line-height:1.9;margin-top:5px">
        直接对接支付宝/微信官方，费率最低但需要企业资质，审核严格。
      </div>
    </div>
  </div>
</div>

<?php
/* ========== 教程一：易支付 ========== */
?>
<div class="panel" style="margin-bottom:16px">
  <h2>📘 教程一：易支付（详细步骤）</h2>

  <div style="font-size:13.5px;line-height:2;color:#374151">
    <div style="background:#eef2ff;border-left:4px solid #6366f1;padding:11px 14px;border-radius:8px;margin:12px 0">
      <b>你要准备的东西：</b>一个能收钱的支付宝/微信（或银行卡）、一个手机号、一个邮箱。
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 1 步：选一个易支付服务商</h3>
    <p>易支付不是一个统一平台，而是<b>一套通用的接口标准</b>，很多家都在用它。常见的有：</p>
    <div style="display:grid;gap:7px;margin:10px 0">
      <div style="padding:9px 12px;background:#fafbfe;border-radius:8px;font-size:13px">
        <b>彩虹易支付</b> · <code>cccyun.com</code> · 老牌，生态最全
      </div>
      <div style="padding:9px 12px;background:#fafbfe;border-radius:8px;font-size:13px">
        <b>蓝兔支付</b> · <code>ltzf.cn</code> · 界面清爽，到账快
      </div>
      <div style="padding:9px 12px;background:#fafbfe;border-radius:8px;font-size:13px">
        <b>皓臻支付 / XArrPay</b> · 也都是同协议，任选
      </div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 2 步：注册并实名</h3>
    <div style="padding-left:18px;line-height:2">
      <div>① 打开上面任一网站，点「注册」，填手机号 + 邮箱</div>
      <div>② 登录后进「个人中心 / 商户中心」</div>
      <div>③ 完成<b>实名认证</b>：上传身份证正反面 + 人脸识别</div>
      <div>④ 绑定<b>收款账户</b>：填入你要收钱的支付宝账号或银行卡</div>
    </div>
    <div style="background:#fef3f2;border-left:4px solid #f04438;padding:10px 13px;border-radius:8px;margin:10px 0;font-size:12.5px;color:#b42318">
      ⚠️ 实名认证是对方平台的合规要求，信息只在他们那边，我们看不到也拿不到。
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 3 步：可能产生的费用（对方收，不是我们收）</h3>
    <div style="overflow:auto">
      <table style="width:100%;border-collapse:collapse;font-size:12.5px">
        <tr style="background:#f8f9ff"><th style="padding:8px;text-align:left;border:1px solid var(--line)">项目</th><th style="padding:8px;text-align:left;border:1px solid var(--line)">常见金额</th><th style="padding:8px;text-align:left;border:1px solid var(--line)">说明</th></tr>
        <tr><td style="padding:8px;border:1px solid var(--line)">开户/接入费</td><td style="padding:8px;border:1px solid var(--line)">0～300 元</td><td style="padding:8px;border:1px solid var(--line)">部分平台免，部分收一次性</td></tr>
        <tr><td style="padding:8px;border:1px solid var(--line)">交易手续费</td><td style="padding:8px;border:1px solid var(--line)">0.4%～3%</td><td style="padding:8px;border:1px solid var(--line)">每笔订单按比例扣</td></tr>
        <tr><td style="padding:8px;border:1px solid var(--line)">提现费</td><td style="padding:8px;border:1px solid var(--line)">0～2 元/笔</td><td style="padding:8px;border:1px solid var(--line)">提现到银行卡时扣</td></tr>
        <tr><td style="padding:8px;border:1px solid var(--line)">会员/年费</td><td style="padding:8px;border:1px solid var(--line)">部分平台有</td><td style="padding:8px;border:1px solid var(--line)">不买也能用基础功能</td></tr>
      </table>
    </div>
    <p style="font-size:12.5px;color:#b45309;margin-top:9px"><b>再次强调：以上费用全部由第三方平台收取，与梦璃发卡网无关。我们不代收、不抽成、不分账。</b></p>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 4 步：拿到 3 个关键参数</h3>
    <p>登录商户后台，找到「API 信息 / 开发者信息 / 商户信息」页面，抄下这三个：</p>
    <div style="display:grid;gap:9px;margin:10px 0">
      <div style="padding:11px 13px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:9px">
        <b style="color:#166534">① 商户 ID（PID）</b>
        <div style="font-size:12.5px;color:#166534;margin-top:3px">一串数字，通常 4～6 位，比如 <code>10001</code></div>
      </div>
      <div style="padding:11px 13px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:9px">
        <b style="color:#166534">② 商户密钥（KEY）</b>
        <div style="font-size:12.5px;color:#166534;margin-top:3px">一串长字符，通常 30 位左右。<b>这是你的密码，别给任何人</b></div>
      </div>
      <div style="padding:11px 13px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:9px">
        <b style="color:#166534">③ 网关地址</b>
        <div style="font-size:12.5px;color:#166534;margin-top:3px">你注册那个网站的域名，比如 <code>https://www.ezfp.cn</code><br>注意：<b>不要带 /submit.php</b>，只填域名</div>
      </div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 5 步：填到我们后台</h3>
    <div style="padding-left:18px;line-height:2">
      <div>① 进「⚙️ 支付与店铺」→ 找到「💳 我的收款通道」</div>
      <div>② 点「＋ 添加通道」→ 类型选「易支付 V1」</div>
      <div>③ 把上一步的 PID / KEY / 网关填进去</div>
      <div>③ 保存后，右侧会显示两个回调地址</div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 6 步：回到对方平台填回调地址（最容易漏！）</h3>
    <div style="background:#fef3f2;border-left:4px solid #f04438;padding:12px 14px;border-radius:8px;margin:10px 0">
      <b style="color:#b42318">这一步不做，钱收了但订单不会自动发货！</b>
      <div style="font-size:13px;color:#7f1d1d;line-height:1.95;margin-top:7px">
        回到易支付后台 → 找到「网站设置 / 回调设置 / 异步通知」，把这两个填进去：
        <div style="margin-top:8px;background:#fff;padding:9px 12px;border-radius:6px;font-family:monospace;font-size:12px;word-break:break-all">
          <div style="margin-bottom:5px"><b>异步通知（notify_url）</b><br><?= e(base_url() . '/pay/notify') ?></div>
          <div><b>同步跳转（return_url）</b><br><?= e(base_url() . '/pay/return') ?></div>
        </div>
      </div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 7 步：测试</h3>
    <div style="padding-left:18px;line-height:2">
      <div>① 回到「支付与店铺」点「▶ 立即检测」</div>
      <div>② 看到「网关连通、签名有效」就成功了</div>
      <div>③ 再自己下一单 0.01 元试试，能自动出卡就完全没问题</div>
    </div>

    <div style="background:#eff6ff;border-left:4px solid #3b82f6;padding:11px 14px;border-radius:8px;margin:16px 0 0">
      <b style="color:#1e40af">常见报错对照</b>
      <div style="font-size:12.5px;color:#1e3a8a;line-height:1.95;margin-top:6px">
        <b>「签名错误」</b> → KEY 填错了，重新复制一遍（注意别带空格）<br>
        <b>「商户不存在」</b> → PID 填错了，或者网关域名不对<br>
        <b>「回调验证失败」</b> → 对方平台没填回调地址，回第 6 步<br>
        <b>「无法访问」</b> → 网关地址带了 /submit.php，只留域名
      </div>
    </div>
  </div>
</div>

<?php
/* ========== 教程二：虎皮椒 ========== */
?>
<div class="panel" style="margin-bottom:16px">
  <h2>📗 教程二：虎皮椒 XunHuPay（详细步骤）</h2>
  <div style="font-size:13.5px;line-height:2;color:#374151">

    <div style="background:#eef2ff;border-left:4px solid #6366f1;padding:11px 14px;border-radius:8px;margin:12px 0">
      <b>适合谁：</b>没有营业执照的个人卖家。虎皮椒对个人用户审核相对宽松，支持支付宝 + 微信。
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 1 步：注册</h3>
    <div style="padding-left:18px;line-height:2">
      <div>① 打开 <code>xunhupay.com</code>，点右上角「注册」</div>
      <div>② 填手机号 + 验证码 + 密码</div>
      <div>③ 进「控制台 / 商户中心」</div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 2 步：创建应用</h3>
    <div style="padding-left:18px;line-height:2">
      <div>① 找到「应用管理」→「创建应用」</div>
      <div>② 应用名称随便填，比如「我的发卡店」</div>
      <div>③ 应用类型选「网站应用 / H5 支付」</div>
      <div>④ 提交后会生成一组 <b>APPID</b> 和 <b>APPSECRET</b></div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 3 步：开通支付通道</h3>
    <div style="padding-left:18px;line-height:2">
      <div>① 进「支付通道 / 通道管理」</div>
      <div>② 分别开通「支付宝」和「微信支付」</div>
      <div>③ 每个通道需要提交收款账号信息（你的支付宝/微信商户号或收款码）</div>
      <div>④ 提交后等待审核，一般 1～2 个工作日</div>
    </div>
    <div style="background:#fef3f2;border-left:4px solid #f04438;padding:10px 13px;border-radius:8px;margin:10px 0;font-size:12.5px;color:#b42318">
      ⚠️ 虎皮椒开通部分通道可能需要<b>缴纳通道费或保证金</b>，具体金额以他们页面为准。<b>这笔钱是虎皮椒收的，不是我们收的</b>，我们全程不参与。
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 4 步：抄下两个参数</h3>
    <div style="display:grid;gap:9px;margin:10px 0">
      <div style="padding:11px 13px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:9px">
        <b style="color:#166534">APPID</b>
        <div style="font-size:12.5px;color:#166534;margin-top:3px">在应用详情页，一串字母数字组合</div>
      </div>
      <div style="padding:11px 13px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:9px">
        <b style="color:#166534">APPSECRET</b>
        <div style="font-size:12.5px;color:#166534;margin-top:3px">在同一个页面，点「查看」才显示。<b>别泄露</b></div>
      </div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 5 步：填到我们后台</h3>
    <div style="padding-left:18px;line-height:2">
      <div>① 「⚙️ 支付与店铺」→「💳 我的收款通道」→「＋ 添加通道」</div>
      <div>② 类型选「虎皮椒 XunHuPay」</div>
      <div>③ APPID 填刚才的 APPID</div>
      <div>④ 密钥填 APPSECRET（<b>不是</b> APPID）</div>
      <div>⑤ 网关固定 <code>https://api.xunhupay.com</code>，不用改</div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 6 步：填回调地址</h3>
    <div style="background:#fef3f2;border-left:4px solid #f04438;padding:12px 14px;border-radius:8px;margin:10px 0">
      <b style="color:#b42318">同样必须做，否则订单不会发货</b>
      <div style="font-size:13px;color:#7f1d1d;margin-top:7px">
        回虎皮椒控制台 →「应用详情」→ 找到「异步通知地址 / 回调 URL」：
        <div style="margin-top:8px;background:#fff;padding:9px 12px;border-radius:6px;font-family:monospace;font-size:12px;word-break:break-all">
          <?= e(base_url() . '/pay/notify') ?>
        </div>
      </div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">第 7 步：测试</h3>
    <div style="padding-left:18px;line-height:2">
      <div>① 后台点「▶ 立即检测」</div>
      <div>② 自己下一单 0.01 元验证</div>
    </div>
  </div>
</div>

<?php
/* ========== 教程三：官方直连 ========== */
?>
<div class="panel" style="margin-bottom:16px">
  <h2>📙 教程三：支付宝/微信官方直连（有营业执照）</h2>
  <div style="font-size:13.5px;line-height:2;color:#374151">
    <div style="background:#eef2ff;border-left:4px solid #6366f1;padding:11px 14px;border-radius:8px;margin:12px 0">
      <b>适合谁：</b>有个体工商户或公司营业执照，想省费率。官方费率约 0.38%～0.6%，比聚合支付便宜，但接入门槛高。
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">支付宝当面付</h3>
    <div style="padding-left:18px;line-height:2">
      <div>① 打开 <code>open.alipay.com</code>，用支付宝账号登录</div>
      <div>② 进「控制台」→「创建应用」→ 选「网页/移动应用」</div>
      <div>③ 提交营业执照、法人身份证、经营场所照片</div>
      <div>④ 审核通过后，开通「当面付」能力（免费）</div>
      <div>⑤ 进「开发设置」→ 生成 RSA2 密钥对</div>
      <div>⑥ 把<b>应用私钥</b>填到我们后台，<b>支付宝公钥</b>也填进去</div>
    </div>
    <div style="background:#fef3f2;border-left:4px solid #f04438;padding:10px 13px;border-radius:8px;margin:10px 0;font-size:12.5px;color:#b42318">
      ⚠️ 官方直连需要企业资质，个人基本申请不下来。支付宝收取的交易手续费（约 0.6%）由支付宝直接扣，与我们无关。
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">微信支付 V2</h3>
    <div style="padding-left:18px;line-height:2">
      <div>① 打开 <code>pay.weixin.qq.com</code>，注册商户号</div>
      <div>② 提交营业执照、法人信息、结算银行卡</div>
      <div>③ 审核通过后，进「产品中心」开通「Native 支付」</div>
      <div>④ 进「账户中心」→「API 安全」，设置 <b>API 密钥</b>（32 位）</div>
      <div>⑤ 把商户号、AppID、API 密钥填到我们后台</div>
    </div>
  </div>
</div>

<?php
/* ========== 提现配置引导 ========== */
?>
<div class="panel" style="margin-bottom:16px">
  <h2>💰 余额提现：钱怎么到你手里？</h2>
  <div style="font-size:13.5px;line-height:2;color:#374151">

    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px 16px;margin:10px 0">
      <b style="color:#166534;font-size:14.5px">核心原则：钱不经过我们</b>
      <div style="font-size:13px;color:#166534;line-height:1.95;margin-top:6px">
        买家付款 → 钱直接进入<b>你的第三方支付账户</b> → 你在那边提现到银行卡。<br>
        我们的系统只负责「通知发货」，全程不接触、不代收、不保管任何资金。
      </div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">提现流程（以易支付为例）</h3>
    <div style="padding-left:18px;line-height:2.05">
      <div><b>① 买家付款</b> → 钱进你易支付账户余额，即时到账</div>
      <div><b>② 平台自动通知</b> → 我们收到回调，立刻发卡给买家</div>
      <div><b>③ 你登录易支付后台</b> → 看「账户余额 / 我的钱包」</div>
      <div><b>④ 申请提现</b> → 填金额、选银行卡或支付宝</div>
      <div><b>⑤ 到账</b> → 一般 T+1 或 T+0，具体看平台规则</div>
    </div>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">各平台提现规则对比</h3>
    <div style="overflow:auto">
      <table style="width:100%;border-collapse:collapse;font-size:12.5px">
        <tr style="background:#f8f9ff">
          <th style="padding:8px;text-align:left;border:1px solid var(--line)">平台</th>
          <th style="padding:8px;text-align:left;border:1px solid var(--line)">到账速度</th>
          <th style="padding:8px;text-align:left;border:1px solid var(--line)">提现门槛</th>
          <th style="padding:8px;text-align:left;border:1px solid var(--line)">手续费</th>
        </tr>
        <tr>
          <td style="padding:8px;border:1px solid var(--line)">易支付类</td>
          <td style="padding:8px;border:1px solid var(--line)">T+1 居多</td>
          <td style="padding:8px;border:1px solid var(--line)">常见 10～100 元起</td>
          <td style="padding:8px;border:1px solid var(--line)">0～2 元/笔</td>
        </tr>
        <tr>
          <td style="padding:8px;border:1px solid var(--line)">虎皮椒</td>
          <td style="padding:8px;border:1px solid var(--line)">T+1</td>
          <td style="padding:8px;border:1px solid var(--line)">按平台规则</td>
          <td style="padding:8px;border:1px solid var(--line)">按平台规则</td>
        </tr>
        <tr>
          <td style="padding:8px;border:1px solid var(--line)">支付宝官方</td>
          <td style="padding:8px;border:1px solid var(--line)">实时到支付宝</td>
          <td style="padding:8px;border:1px solid var(--line)">无门槛</td>
          <td style="padding:8px;border:1px solid var(--line)">提现免费</td>
        </tr>
        <tr>
          <td style="padding:8px;border:1px solid var(--line)">微信官方</td>
          <td style="padding:8px;border:1px solid var(--line)">T+1 到银行卡</td>
          <td style="padding:8px;border:1px solid var(--line)">无门槛</td>
          <td style="padding:8px;border:1px solid var(--line)">按银行规则</td>
        </tr>
      </table>
    </div>
    <p style="font-size:12.5px;color:#b45309;margin-top:9px">
      以上规则会随平台政策变化，<b>以你注册的那个平台页面显示为准</b>。我们无法干涉也无法代你操作。
    </p>

    <h3 style="font-size:14.5px;color:#1f2937;margin:18px 0 8px">常见问题</h3>
    <div style="display:grid;gap:10px">
      <div style="padding:11px 14px;background:#fafbfe;border-radius:9px;border-left:3px solid #6366f1">
        <b style="font-size:13px">Q：为什么我的后台「余额提现」是空的？</b>
        <div style="font-size:12.5px;color:#4a5266;line-height:1.9;margin-top:4px">
          A：因为钱在第三方平台那边，不在我们系统里。请登录你注册的支付平台查看余额并申请提现。这里的「余额提现」是平台方给商户的余额结算功能，只有平台方开启了代付才会用到。
        </div>
      </div>
      <div style="padding:11px 14px;background:#fafbfe;border-radius:9px;border-left:3px solid #6366f1">
        <b style="font-size:13px">Q：买家付款了但我没收到钱？</b>
        <div style="font-size:12.5px;color:#4a5266;line-height:1.9;margin-top:4px">
          A：先查「订单管理」看订单是否已支付。已支付说明回调正常，钱在你的支付平台账户里。如果订单一直未支付，多半是回调地址没填，回上面第 6 步检查。
        </div>
      </div>
      <div style="padding:11px 14px;background:#fafbfe;border-radius:9px;border-left:3px solid #6366f1">
        <b style="font-size:13px">Q：能直接用我的个人收款码吗？</b>
        <div style="font-size:12.5px;color:#4a5266;line-height:1.9;margin-top:4px">
          A：技术上做不到自动确认到账。个人收款码没有回调接口，系统无法知道你收没收到钱，就没法自动发货。必须用带 API 的支付通道。
        </div>
      </div>
      <div style="padding:11px 14px;background:#fafbfe;border-radius:9px;border-left:3px solid #6366f1">
        <b style="font-size:13px">Q：开通支付要花钱吗？</b>
        <div style="font-size:12.5px;color:#4a5266;line-height:1.9;margin-top:4px">
          A：<b>我们一分钱不收。</b>第三方平台可能收开通费/通道费/保证金，那是他们的商业行为。你可以货比三家，找不收开户费的平台。
        </div>
      </div>
    </div>
  </div>
</div>

<?php
/* ========== 配置自检清单 ========== */
?>
<div class="panel">
  <h2>✅ 配置自检清单</h2>
  <div class="hint" style="margin-bottom:10px">配置完对照这份清单，全部打勾就没问题了</div>
  <div style="display:grid;gap:8px;font-size:13.5px">
    <label style="display:flex;gap:9px;align-items:flex-start;padding:9px 12px;background:#fafbfe;border-radius:8px">
      <input type="checkbox" style="margin-top:3px"> <span>已在第三方平台注册并完成实名认证</span></label>
    <label style="display:flex;gap:9px;align-items:flex-start;padding:9px 12px;background:#fafbfe;border-radius:8px">
      <input type="checkbox" style="margin-top:3px"> <span>已绑定收款账户（支付宝/银行卡）</span></label>
    <label style="display:flex;gap:9px;align-items:flex-start;padding:9px 12px;background:#fafbfe;border-radius:8px">
      <input type="checkbox" style="margin-top:3px"> <span>已抄下 PID/APPID 和密钥</span></label>
    <label style="display:flex;gap:9px;align-items:flex-start;padding:9px 12px;background:#fafbfe;border-radius:8px">
      <input type="checkbox" style="margin-top:3px"> <span>已填到「支付与店铺 → 我的收款通道」</span></label>
    <label style="display:flex;gap:9px;align-items:flex-start;padding:9px 12px;background:#fef3f2;border-radius:8px;border:1px solid #fecdc9">
      <input type="checkbox" style="margin-top:3px"> <span style="color:#b42318;font-weight:600">已在第三方平台填了回调地址 notify_url</span></label>
    <label style="display:flex;gap:9px;align-items:flex-start;padding:9px 12px;background:#fafbfe;border-radius:8px">
      <input type="checkbox" style="margin-top:3px"> <span>点「▶ 立即检测」显示「网关连通、签名有效」</span></label>
    <label style="display:flex;gap:9px;align-items:flex-start;padding:9px 12px;background:#fafbfe;border-radius:8px">
      <input type="checkbox" style="margin-top:3px"> <span>自己下了 0.01 元测试单，成功自动出卡</span></label>
  </div>
  <div style="margin-top:14px;display:flex;gap:9px;flex-wrap:wrap">
    <a class="btn" href="/admin/settings">⚙️ 去配置收款</a>
    <a class="btn ghost" href="/admin/withdraws">💰 查看余额提现</a>
  </div>
</div>

<?php admin_footer(); ?>
