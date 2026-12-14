<?php
/* 音乐 API 代理：搜索 / 播放地址 / 歌词
   数据源：
     搜索  → 落月 API (api.vkeys.cn) 中文准确
     音源  → Meting (api.injahow.cn) 返回真实音频流
     歌词  → Meting type=lrc
   全部带文件缓存，减少外网请求
*/

function music_api_get(string $url, int $timeout = 14, bool $follow = true, bool $head = false): array {
  $ch = curl_init($url);
  $opt = [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => $timeout,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_FOLLOWLOCATION => $follow,
    CURLOPT_MAXREDIRS      => 6,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_ENCODING       => '',
    CURLOPT_HTTPHEADER     => [
      'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
    ],
  ];
  if ($head) { $opt[CURLOPT_NOBODY] = true; }
  curl_setopt_array($ch, $opt);
  $body = curl_exec($ch);
  $info = [
    'code'  => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE),
    'type'  => (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE),
    'final' => (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL),
  ];
  curl_close($ch);
  return ['body' => $body === false ? '' : (string)$body, 'info' => $info];
}

function music_cache_dir(): string {
  $d = FK_APP . '/data/cache/music';
  if (!is_dir($d)) @mkdir($d, 0755, true);
  return $d;
}
function music_cache_get(string $key, int $ttl = 86400) {
  $f = music_cache_dir() . '/' . md5($key) . '.json';
  if (is_file($f) && (time() - filemtime($f)) < $ttl) {
    $v = json_decode((string)@file_get_contents($f), true);
    if (is_array($v)) return $v;
  }
  return null;
}
function music_cache_put(string $key, $val): void {
  @file_put_contents(music_cache_dir() . '/' . md5($key) . '.json', json_encode($val, JSON_UNESCAPED_UNICODE));
}

/* 默认曲库歌手：随机播放只在这个范围里选 */
const MUSIC_DEFAULT_ARTIST = '邓紫棋';

/* 搜索歌曲（$onlyArtist 非空时只保留该歌手的歌） */
function music_search(string $kw, int $num = 12, string $onlyArtist = ''): array {
  $kw = trim($kw);
  if ($kw === '') return [];
  $ck = 'search:' . $kw . ':' . $num;
  if ($c = music_cache_get($ck, 604800)) return $c;

  $out = [];
  // 主：落月 API
  $r = music_api_get('https://api.vkeys.cn/v2/music/netease?word=' . rawurlencode($kw) . '&num=' . $num, 16);
  if ($r['info']['code'] === 200 && $r['body'] !== '') {
    $j = json_decode($r['body'], true);
    $rows = $j['data'] ?? [];
    if (isset($rows['id'])) $rows = [$rows];
    foreach ((array)$rows as $it) {
      $id = (string)($it['id'] ?? '');
      if ($id === '') continue;
      $out[] = [
        'id'     => $id,
        't'      => (string)($it['song'] ?? $it['name'] ?? ''),
        'a'      => (string)($it['singer'] ?? $it['artist'] ?? ''),
        'cover'  => (string)($it['cover'] ?? $it['pic'] ?? ''),
        'album'  => (string)($it['album'] ?? ''),
        'date'   => (string)($it['time'] ?? ''),   // 发行日期，用于按最新排序
        'source' => 'vkeys',
      ];
    }
  }
  // 兜底：Meting 搜索
  if (!$out) {
    $r2 = music_api_get('https://api.injahow.cn/meting/?server=netease&type=search&id=' . rawurlencode($kw), 16);
    $j2 = json_decode($r2['body'], true);
    foreach ((array)$j2 as $it) {
      $id = (string)($it['id'] ?? '');
      if ($id === '') continue;
      $name = (string)($it['name'] ?? '');
      $artist = (string)($it['artist'] ?? '');
      if (str_contains($artist, '/')) $artist = trim(explode('/', $artist)[0]);
      $out[] = ['id'=>$id, 't'=>$name, 'a'=>$artist, 'cover'=>'', 'album'=>'', 'source'=>'meting'];
    }
  }
  if ($onlyArtist !== '') {
    $out = array_values(array_filter($out, function ($x) use ($onlyArtist) {
      return mb_stripos((string)$x['a'], $onlyArtist) !== false
          || mb_stripos((string)$x['t'], $onlyArtist) !== false;
    }));
  }
  if ($out) music_cache_put($ck, $out);
  return $out;
}

/* 邓紫棋歌单：按发行日期倒序（最新优先），并过滤掉试听版
   结果按天缓存，避免每次进店都打外部接口 */
function music_gem_pool(int $want = 24): array {
  $ck = 'gempool:v4:' . $want;
  if ($c = music_cache_get($ck, 86400)) return $c;

  $all = [];
  foreach (['邓紫棋', 'G.E.M. 邓紫棋', '邓紫棋 新歌', '邓紫棋 光年之外', '邓紫棋 泡沫'] as $kw) {
    foreach (music_search($kw, 30, MUSIC_DEFAULT_ARTIST) as $x) {
      $all[$x['id']] = $x;
    }
    if (count($all) >= 60) break;
  }
  $list = array_values($all);
  if (!$list) return [];

  /* 去重：把「现场版 / 录音棚版 / Remix」视为同一首歌，只留最新的那个
     列表已按日期倒序，所以先出现的即为最新版 */
  $uniq = [];
  foreach ($list as $x) {
    $dup = false;
    foreach ($uniq as $u) {
      if (music_same_song((string)$u['t'], (string)$x['t'])) { $dup = true; break; }
    }
    if ($dup) continue;
    $uniq[] = $x;
  }
  $list = $uniq;

  // 按发行日期倒序（最新优先，无日期排最后）
  usort($list, function ($a, $b) {
    $da = (string)($a['date'] ?? '');
    $db = (string)($b['date'] ?? '');
    if ($da === '' && $db === '') return 0;
    if ($da === '') return 1;
    if ($db === '') return -1;
    return strcmp($db, $da);
  });

  // 校验完整版：只检查前若干首，够了就停，避免拖慢
  $ok = [];
  $checked = 0;
  $deadline = microtime(true) + 45;
  foreach ($list as $x) {
    if (count($ok) >= $want) break;
    if ($checked >= 40) break;                  // 最多验 30 首
    if (microtime(true) > $deadline) break;     // 超时就收工
    $u = music_song_url((string)$x['id']);
    $len = (int)($u['size'] ?? 0);
    if ($len === 0 && !empty($u['url'])) $len = music_audio_len((string)$u['url']);

    // 这个 id 拿不到完整版 → 用歌名反查同名的其他 id（常有多个版本，换一个可能能播）
    if ($len <= 1200000) {
      $alt = music_find_playable((string)$x['t'], (string)$x['id']);
      if ($alt) {
        $x['id'] = $alt['id'];
        $len = $alt['size'];
      }
    }
    $checked++;
    $x['len'] = $len;
    if ($len > 1200000 || $len === 0) $ok[] = $x;   // 完整版或未知都保留
    else $ok[] = $x;                                 // 实在找不到也保留，至少能听
  }

  // 完整版不够就按原顺序补齐（宁可多几首试听，也不能没歌）
  if (count($ok) < $want) {
    $have = array_column($ok, 'id');
    foreach ($list as $x) {
      if (count($ok) >= $want) break;
      if (in_array($x['id'], $have, true)) continue;
      $ok[] = $x;
    }
  }

  // 二次去重（补齐之后仍保证没有同名前缀的版本）
  $final = [];
  foreach ($ok as $x) {
    $dup = false;
    foreach ($final as $f) {
      if (music_same_song((string)$f['t'], (string)$x['t'])) { $dup = true; break; }
    }
    if ($dup) continue;
    $final[] = $x;
  }

  if ($final) music_cache_put($ck, $final);
  return $final;
}

/* 判断音源是否为完整版（排除 30 秒试听）
   经验阈值：完整歌曲 > 1.2MB；试听版通常 < 1MB */
function music_is_full(string $url): bool {
  if ($url === '') return false;
  $ck = 'fullcheck:' . md5($url);
  $c = music_cache_get($ck, 86400 * 3);
  if (is_array($c) && isset($c['full'])) return (bool)$c['full'];

  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_NOBODY         => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_CONNECTTIMEOUT => 6,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HTTPHEADER     => ['User-Agent: Mozilla/5.0'],
  ]);
  curl_exec($ch);
  $len  = (int)curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
  $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
  curl_close($ch);

  $isAudio = stripos($type, 'audio') !== false;
  // 1.2MB 以上基本是完整版；拿不到长度时保守认为可用
  $full = $isAudio && ($len === 0 || $len > 1200000);
  music_cache_put($ck, ['full' => $full, 'len' => $len]);
  return $full;
}

/* 获取真实音频地址（Meting 302 → 解析出最终直链） */
function music_song_url(string $id): array {
  if (!preg_match('/^-?\d+$/', $id)) return ['ok' => false, 'msg' => 'ID 无效'];
  $ck = 'song:v3:' . $id;
  if ($c = music_cache_get($ck, 1800)) return $c;

  $meting = 'https://api.injahow.cn/meting/?server=netease&type=url&id=' . $id;
  $best = null;
  $bestSize = -1;

  /* ① gdstudio 320k（首选）*/
  foreach (['320', '128'] as $br) {
    $r = music_api_get('https://music-api.gdstudio.xyz/api.php?types=url&source=netease&id=' . $id . '&br=' . $br, 14);
    $j = json_decode($r['body'], true);
    if (is_array($j) && !empty($j['url'])) {
      $sz = (int)($j['size'] ?? 0);
      if ($sz > $bestSize) {
        $bestSize = $sz;
        $best = ['ok'=>true, 'url'=>(string)$j['url'], 'direct'=>true, 'size'=>$sz, 'source'=>'gdstudio'.$br];
      }
      if ($sz > 1200000) break;   // 拿到完整版就停
    }
  }

  /* ② vkeys 直链 */
  if ($bestSize < 1200000) {
    $r2 = music_api_get('https://api.vkeys.cn/v2/music/netease?id=' . $id, 12);
    $j2 = json_decode($r2['body'], true);
    if (is_array($j2) && !empty($j2['data']['url'])) {
      $u2 = (string)$j2['data']['url'];
      $sz2 = (int)($j2['data']['size'] ?? 0);
      if ($sz2 === 0) $sz2 = music_audio_len($u2);
      if ($sz2 > $bestSize) {
        $bestSize = $sz2;
        $best = ['ok'=>true, 'url'=>$u2, 'direct'=>true, 'size'=>$sz2, 'source'=>'vkeys'];
      }
    }
  }

  /* ③ Meting 兜底 */
  if ($bestSize <= 0) {
    $r3 = music_api_get($meting, 16, true, true);
    $isAudio = stripos($r3['info']['type'], 'audio') !== false;
    if ($r3['info']['code'] >= 200 && $r3['info']['code'] < 300 && $isAudio
        && $r3['info']['final'] !== '' && !str_contains($r3['info']['final'], 'meting')) {
      $best = ['ok'=>true, 'url'=>$r3['info']['final'], 'direct'=>true, 'size'=>0, 'source'=>'meting'];
    }
  }

  if ($best) { music_cache_put($ck, $best); return $best; }
  $v = ['ok'=>true, 'url'=>$meting, 'direct'=>false, 'size'=>0, 'source'=>'meting'];
  return $v;   // 失败不缓存，下次重试
}

/* 获取歌词（解析成带时间戳的数组） */
function music_lyric(string $id): array {
  if (!preg_match('/^-?\d+$/', $id)) return ['ok' => false, 'msg' => 'ID 无效'];
  $ck = 'lrc:' . $id;
  if ($c = music_cache_get($ck, 604800)) return $c;

  $r = music_api_get('https://api.injahow.cn/meting/?server=netease&type=lrc&id=' . $id, 16);
  $text = trim($r['body']);
  if ($text === '' || !str_contains($text, '[00:')) {
    return ['ok' => true, 'lines' => [], 'msg' => '暂无歌词'];
  }
  $lines = [];
  foreach (explode("\n", $text) as $ln) {
    if (!preg_match_all('/\[(\d{1,3}):(\d{2})(?:\.(\d{1,3}))?\]/', $ln, $m, PREG_SET_ORDER)) continue;
    $idx = strrpos($ln, ']');
    $content = trim(substr($ln, $idx + 1));
    if ($content === '') continue;
    if (preg_match('/^(作词|作曲|编曲|制作人|混音|母带|出品|监制|统筹|企划|发行|策划|录音|和声|吉他|贝斯|鼓|弦乐|艺术|封面|设计)/u', $content)) continue;
    foreach ($m as $mm) {
      $min = (int)$mm[1]; $sec = (int)$mm[2]; $ms = 0;
      if (!empty($mm[3])) {
        $f = $mm[3];
        $ms = (int)str_pad($f, 3, '0');
        if (strlen($f) === 2) $ms *= 10;
      }
      $lines[] = ['t' => round($min * 60 + $sec + $ms / 1000, 3), 's' => $content];
    }
  }
  usort($lines, fn($a, $b) => $a['t'] <=> $b['t']);
  $v = ['ok' => true, 'lines' => $lines, 'count' => count($lines)];
  if ($lines) music_cache_put($ck, $v);
  return $v;
}

/* 返回音频字节数（0 = 未知） */
function music_audio_len(string $url): int {
  if ($url === '') return 0;
  $ck = 'alen:' . md5($url);
  $c = music_cache_get($ck, 3600);
  if (is_array($c) && isset($c['len'])) return (int)$c['len'];
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HTTPHEADER => ['User-Agent: Mozilla/5.0'],
  ]);
  curl_exec($ch);
  $len = (int)curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
  curl_close($ch);
  music_cache_put($ck, ['len' => $len]);
  return $len;
}

/* 生成用于去重的歌曲键：去掉括号内容、空格、标点，统一小写
   「光年之外 (Live)」「光年之外」视为同一首 */
/* 生成去重键：去掉括号后缀（Live/Remix/伴奏等）、标点、空格，统一小写
   「光年之外」「光年之外 (Live)」「光年之外 - Live」→ 都归一成「光年之外」
   这样现场版和录音棚版会被判为同一首，只保留最先出现（最新）的那个 */
function music_song_key(string $name): string {
  $n = mb_strtolower(trim($name), 'UTF-8');
  // 去掉括号内内容（中英文各种括号）
  $n = preg_replace('/[（(\[【{][^）)\]】}]*[）)\]】}]/u', '', $n);
  // 去掉破折号后面的版本说明：xxx - Live / xxx-Remix
  $n = preg_replace('/\s*[-–—~]+\s*(live|remix|acoustic|instrumental|伴奏|现场|翻自|cover|demo|ver\.?\s*\d*|version).*$/iu', '', $n);
  // 去掉结尾的版本词
  $n = preg_replace('/(live|remix|acoustic|instrumental|伴奏|现场版?|demo|cover)$/iu', '', $n);
  // 去掉标点、空格、符号
  $n = preg_replace('/[\s\p{P}\p{S}]+/u', '', $n);
  return trim((string)$n);
}

/* 判断两个歌名是否「同名前缀」（前 2~3 字相同且顺序一致即视为重复） */
function music_same_song(string $a, string $b): bool {
  $ka = music_song_key($a);
  $kb = music_song_key($b);
  if ($ka === '' || $kb === '') return false;
  if ($ka === $kb) return true;

  // 一方是另一方的前缀（如「光年之外」vs「光年之外live」）
  $la = mb_strlen($ka); $lb = mb_strlen($kb);
  $min = min($la, $lb);
  if ($min >= 2) {
    $short = $la <= $lb ? $ka : $kb;
    $long  = $la <= $lb ? $kb : $ka;
    if (mb_substr($long, 0, $min) === $short) return true;
  }
  // 前 3 字相同也算（允许中间有细微差别）
  if ($min >= 3 && mb_substr($ka, 0, 3) === mb_substr($kb, 0, 3)) return true;
  return false;
}

/* 同名反查：用歌名再搜一次，找一个能提供完整音频的 id
   很多歌在网易云有多个 id（不同专辑/版本），换一个往往就能播 */
function music_find_playable(string $title, string $excludeId = ''): ?array {
  $ck = 'alt:' . md5($title);
  $c = music_cache_get($ck, 86400 * 3);
  if (is_array($c)) return $c['found'] ?? null;

  $cands = music_search($title, 8, MUSIC_DEFAULT_ARTIST);
  foreach ($cands as $x) {
    if ((string)$x['id'] === $excludeId) continue;
    if (!music_same_song($title, (string)$x['t'])) continue;   // 必须是同一首
    $u = music_song_url((string)$x['id']);
    $sz = (int)($u['size'] ?? 0);
    if ($sz === 0 && !empty($u['url'])) $sz = music_audio_len((string)$u['url']);
    if ($sz > 1200000) {
      $v = ['found' => ['id' => (string)$x['id'], 'size' => $sz]];
      music_cache_put($ck, $v);
      return $v['found'];
    }
  }
  music_cache_put($ck, ['found' => null]);
  return null;
}
