<?php
/* ============================================================
   扩展中心：音乐点播 + 若干实用模块
   每个商户独立配置，前端与后台联动
   ============================================================ */

/* 内置歌单：邓紫棋（G.E.M.）默认随机播放 */
function music_builtin(): array {
  return [
    'gem' => [
        'name' => '邓紫棋 · 默认歌单',
        'tracks' => [
            ['t' => '光年之外',   'a' => '邓紫棋', 'u' => '/music/gem/guangnianzhiwai.mp3'],
            ['t' => '泡沫',       'a' => '邓紫棋', 'u' => '/music/gem/paomo.mp3'],
            ['t' => '喜欢你',     'a' => '邓紫棋', 'u' => '/music/gem/xihuanni.mp3'],
            ['t' => '倒数',       'a' => '邓紫棋', 'u' => '/music/gem/daoshu.mp3'],
            ['t' => '我的秘密',   'a' => '邓紫棋', 'u' => '/music/gem/wodemimi.mp3'],
            ['t' => '句号',       'a' => '邓紫棋', 'u' => '/music/gem/juhao.mp3'],
        ],
    ],
  ];
}

/* 音乐配置（商户级） */
function music_cfg(): array {
  $raw = msetting('music_cfg', '');
  $d = $raw !== '' ? (json_decode($raw, true) ?: []) : [];
  return array_merge([
    'enabled'   => 0,
    'mode'      => 'gem',      // gem(邓紫棋随机) | fixed | custom
    'track'     => '',         // 固定播放的曲目 URL
    'song_id'   => '',         // 固定曲目的网易云 ID（用于取歌词）
    'title'     => '',         // 固定曲目名
    'artist'    => '',
    'volume'    => 45,         // 0-100
    'autoplay'  => 1,
    'loop'      => 1,
    'show_float'=> 1,          // 显示右下角悬浮播放器
    'scene'     => 'shop',     // shop | all
    'custom'    => [],         // 商户自己上传的曲目 [{t,a,u}]
  ], $d);
}

function music_save(array $c): void {
  mset_setting('music_cfg', json_encode($c, JSON_UNESCAPED_UNICODE));
}

/* 生成前端播放列表 */
/* 播放列表优先级（严格互斥，不会混播）：
     1. mode=fixed 且填了曲目  → 只播这一首
     2. mode=custom 且有自定义曲目 → 只播商户上传的歌单
     3. 其它情况（含 mode=gem 或未设置） → 邓紫棋随机歌单
   商户在后台指定过，就绝不会插播邓紫棋。 */
function music_playlist(): array {
  $c = music_cfg();
  if (empty($c['enabled'])) return [];

  $mode = $c['mode'] ?? 'gem';

  // ① 固定单曲：支持「在线选歌」或「上传文件」两种来源，都为空才跳过
  if ($mode === 'fixed') {
    $hasOnline = !empty($c['song_id']);
    $hasFile   = !empty($c['track']);
    if ($hasOnline || $hasFile) {
      return [[
        't'  => (string)($c['title'] ?: '背景音乐'),
        'a'  => (string)($c['artist'] ?? ''),
        'u'  => (string)($c['track'] ?? ''),        // 在线歌留空，前端用 id 现取
        'id' => (string)($c['song_id'] ?? ''),
      ]];
    }
    // 固定模式但两者都没配 → 退回默认歌单（不报错）
  }

  // ② 商户自己的歌单
  if ($mode === 'custom') {
    $list = [];
    foreach ((array)($c['custom'] ?? []) as $t) {
      if (empty($t['u'])) continue;
      $list[] = ['t' => (string)($t['t'] ?: '未命名'), 'a' => (string)($t['a'] ?? ''), 'u' => (string)$t['u'], 'id' => ''];
    }
    if ($list) return $list;
    // 选了 custom 但一首都没上传 → 退回默认
  }

  // ③ 默认：邓紫棋随机（在线曲库，带歌词）
  if (function_exists('music_gem_pool')) {
    $list = [];
    foreach (music_gem_pool(16) as $g) {
      $list[] = ['t' => $g['t'], 'a' => $g['a'], 'u' => '', 'id' => $g['id']];
    }
    if ($list) return $list;
  }

  // 最后兜底：内置静态歌单
  $out = [];
  foreach (music_builtin()['gem']['tracks'] as $t) $out[] = ['t'=>$t['t'], 'a'=>$t['a'], 'u'=>$t['u'], 'id'=>''];
  return $out;
}

/* ---------- 扩展模块注册表 ---------- */
function ext_modules(): array {
  return [
    'music' => [
      'name'  => '音乐点播',
      'icon'  => '🎵',
      'desc'  => '买家进入店铺自动播放背景音乐，支持固定曲目或随机歌单',
      'ready' => true,
    ],
    'marquee' => [
      'name'  => '滚动字幕条',
      'icon'  => '📢',
      'desc'  => '顶部滚动播放店铺公告，比静态公告更醒目',
      'ready' => true,
    ],
    'countdown' => [
      'name'  => '限时促销倒计时',
      'icon'  => '⏰',
      'desc'  => '店铺顶部显示促销倒计时，制造紧迫感提升转化',
      'ready' => true,
    ],
    'random_name' => [
      'name'  => '买家昵称脱敏播报',
      'icon'  => '🔔',
      'desc'  => '实时成交播报，邮箱自动打码保护隐私',
      'ready' => true,
    ],
    'qr_share' => [
      'name'  => '店铺二维码分享',
      'icon'  => '📱',
      'desc'  => '一键生成店铺二维码，方便发朋友圈和群里',
      'ready' => true,
    ],
    'fx_snow' => [
      'name'  => '飘雪/花瓣特效',
      'icon'  => '❄️',
      'desc'  => '全屏飘落雪花或樱花，纯视觉装饰，不影响任何点击操作',
      'ready' => true,
    ],
    'fx_particle' => [
      'name'  => '星光粒子',
      'icon'  => '✨',
      'desc'  => '背景漂浮星点，鼠标经过会轻微摆动（不拦截点击）',
      'ready' => true,
    ],
    'fx_avatar' => [
      'name'  => '动态头像框',
      'icon'  => '💫',
      'desc'  => '店铺头像外圈旋转光环，让店铺看起来更精致',
      'ready' => true,
    ],
    'fx_glow' => [
      'name'  => '卡片流光',
      'icon'  => '🌈',
      'desc'  => '商品卡片hover时出现流光扫过效果',
      'ready' => true,
    ],
    'open_shop' => [
      'name'  => '开店推广',
      'icon'  => '🏪',
      'desc'  => '店铺里的「免费开店」横幅和导航图标，默认开启，可关闭',
      'ready' => true,
    ],
    'float_kf' => [
      'name'  => '悬浮客服',
      'icon'  => '💬',
      'desc'  => '右下角常驻客服按钮，点击直达 QQ 或微信',
      'ready' => true,
    ],
  ];
}

/* 扩展配置（商户级，全部模块的开关与参数） */
function ext_cfg(): array {
  $raw = msetting('ext_cfg', '');
  $d = $raw !== '' ? (json_decode($raw, true) ?: []) : [];
  return array_merge([
    'marquee_enabled' => 0,
    'marquee_text'    => '',
    'marquee_speed'   => 22,
    'marquee_color'   => '#6d5efc',
    'cd_enabled'      => 0,
    'cd_title'        => '限时特惠',
    'cd_end'          => '',
    'cd_color'        => '#f04438',
    // ===== 开店推广（默认开启，商户可关）=====
    'open_banner'     => 1,      // 首页底部「免费开店」横幅
    'open_nav'        => 1,      // 顶部导航 🏪 开店图标
    'open_banner_tx'  => '想拥有自己的发卡店铺？',
    'open_banner_sub' => '免费开店 · 上传商品自动发货 · 收款直接进你账户 · 3 分钟上线',
    'kf_enabled'      => 0,  // 默认关闭：统一用「联系商家」按钮
    'kf_type'         => 'qq',
    'kf_value'        => '',
    'kf_text'         => '联系客服',
    // ===== 视觉特效（纯装饰，不拦截点击）=====
    'fx_snow'         => 0,      // 下雪
    'fx_snow_density' => 40,     // 雪花数量
    'fx_particle'     => 0,      // 粒子星点
    'fx_avatar'       => 0,      // 头像旋转描边
    'fx_glow'         => 0,      // 卡片流光
    'fx_type'         => 'snow', // snow | sakura | star | rain
  ], $d);
}
function ext_save(array $c): void { mset_setting('ext_cfg', json_encode($c, JSON_UNESCAPED_UNICODE)); }
