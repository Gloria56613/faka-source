<?php
/* 通用图片上传组件（在 admin_footer 之前 include，或由 _admin.php 自动引入）
   用法：<?= img_field('shop_logo', $currentValue, ['label'=>'店铺 Logo','hint'=>'建议 200×200']) ?> */
function img_field(string $name, $value = '', array $opt = []): string {
  $id    = $opt['id'] ?? ('u_' . preg_replace('/\W/', '_', $name));
  $label = $opt['label'] ?? '图片';
  $hint  = $opt['hint'] ?? '支持 JPG/PNG/GIF/WEBP，≤8MB';
  $ratio = $opt['ratio'] ?? '1/1';        // 预览框宽高比
  $v     = (string)$value;
  $has   = $v !== '';
  $h  = '<div class="upfld" data-name="' . e($name) . '">';
  if ($label !== '') $h .= '<label class="uplabel">' . e($label) . '</label>';
  $h .= '<div class="upbox">';
  $h .= '<div class="upprev" id="' . e($id) . '_prev" style="aspect-ratio:' . e($ratio) . '">'
      . ($has ? '<img src="' . e($v) . '" alt="">' : '<span class="upempty">🖼</span>')
      . '<div class="upprog" id="' . e($id) . '_prog"><i></i></div>'
      . '</div>';
  $h .= '<div class="upbody">';
  $h .= '<div class="upacts">'
      . '<label class="btn sm">📁 选择图片<input type="file" hidden accept="image/*" onchange="upOnPick(this,\'' . e($id) . '\')"></label>'
      . '<button type="button" class="btn sm ghost" onclick="upPaste(\'' . e($id) . '\')">📋 粘贴图片</button>'
      . '<button type="button" class="btn sm gray" id="' . e($id) . '_del" style="' . ($has ? '' : 'display:none') . '" onclick="upClear(\'' . e($id) . '\')">移除</button>'
      . '</div>';
  $h .= '<input class="upurl" name="' . e($name) . '" id="' . e($id) . '_url" value="' . e($v) . '" placeholder="也可直接粘贴图片网址 https://...">';
  $h .= '<div class="uphint">' . e($hint) . '　·　可点击、拖拽或 Ctrl+V 粘贴</div>';
  $h .= '</div></div></div>';
  return $h;
}
?>
