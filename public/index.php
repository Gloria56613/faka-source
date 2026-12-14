<?php
require dirname(__DIR__) . '/app/bootstrap.php';
fk_session();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$seg = array_values(array_filter(explode('/', $uri), fn($x) => $x !== ''));
$r = $seg[0] ?? 'shop';

try {
  if ($r === 's') {
    // 商户独立前台：/s/{slug}/...  把 slug 之后的段交给 shop_route
    require_once FK_APP . '/app/shop.php';
    shop_route(array_merge(['shop'], array_slice($seg, 2)));
  }
  elseif ($r === 'shop' || $r === '') { require_once FK_APP . '/app/shop.php'; shop_route($seg); }
  elseif ($r === 'pay') { require_once FK_APP . '/app/pay.php'; pay_route($seg); }
  elseif ($r === 'api') { require_once FK_APP . '/app/api.php'; api_route($seg); }
  elseif ($r === 'query') { require_once FK_APP . '/app/query.php'; query_route($seg); }
  elseif ($r === 'admin') { require_once FK_APP . '/app/admin.php'; admin_route($seg); }
  elseif ($r === 'register') { require_once FK_APP . '/app/register.php'; reg_route($seg); }
  elseif ($r === 'music') {
    // 商户上传的音频
    $base = realpath(FK_APP . '/data/music');
    $f = $base ? realpath($base . '/' . basename($seg[1] ?? '')) : false;
    if ($f && is_file($f) && str_starts_with($f, $base)) {
      $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
      $mime = ['mp3'=>'audio/mpeg','m4a'=>'audio/mp4','ogg'=>'audio/ogg','wav'=>'audio/wav','flac'=>'audio/flac','aac'=>'audio/aac'][$ext] ?? 'application/octet-stream';
      header('Content-Type: ' . $mime);
      header('Accept-Ranges: bytes');
      header('Cache-Control: public, max-age=604800');
      readfile($f); exit;
    }
    http_response_code(404);
  }
  elseif ($r === 'uploads') {
    $f = realpath(FK_APP . '/data/uploads/' . basename($seg[1] ?? ''));
    if ($f && is_file($f) && str_starts_with($f, realpath(FK_APP . '/data/uploads'))) {
      $exts = ['png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','gif'=>'image/gif','webp'=>'image/webp'];
      header('Content-Type: ' . ($exts[strtolower(pathinfo($f, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
      header('Cache-Control: public, max-age=604800');
      readfile($f); exit;
    }
    http_response_code(404);
  } elseif ($r === 'sitemap.xml') {
    header('Content-Type: application/xml'); echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . e(base_url() . '/shop/') . '</loc></url></urlset>';
  } else { header('Retry-After: 3600'); http_response_code(404); echo '404'; }
} catch (Throwable $ex) {
  error_log('[faka] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
  if (defined('FK_DEBUG') && FK_DEBUG) { http_response_code(500); header('Content-Type: text/plain; charset=utf-8'); echo $ex->getMessage() . "\n" . $ex->getTraceAsString(); }
  else {
    // 后台/接口/XHR 一律回 JSON，避免前端只看到一整页 HTML 而「点了没反应」
    $isApi = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
          || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
          || in_array($r ?? '', ['api','admin'], true)
          || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    http_response_code(500);
    if ($isApi) j(['ok'=>0,'msg'=>'服务器内部错误，请重试或联系店主']);
    else view('500');
  }
}
