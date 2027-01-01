<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 업종 테마(테마 폴더에 site.php 가 있는 테마)의 공통 준비. parts/start.php 끝에서 불러온다.
include_once(get_theme_path('biz/functions.php'));

if (strpos($logo, '<img') === false) $logo = get_site('name');

// 지금 보는 화면이 어느 메뉴에 있는지 찾는다. 하위메뉴에 있으면 상위메뉴에도 표시한다.
$s_here = null;
foreach ($t_menus as $s_i => $menu) {
    foreach ($menu['sub'] as $sub) if ($sub['is_here']) $t_menus[$s_i]['is_here'] = true;
    if ($t_menus[$s_i]['is_here'] && !$s_here) $s_here = $t_menus[$s_i];
}

// 주소창의 아이콘: 업체 이름의 첫 글자. site.php 에 'icon_color' => array(바탕색, 글자색) 을 적으면 그 색을 쓴다.
$s_color = get_site('icon_color') ? get_site('icon_color') : array('#222222', '#ffffff');
add_stylesheet('<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="9" fill="'.$s_color[0].'"/><text x="16" y="22.4" font-family="sans-serif" font-size="18" font-weight="700" text-anchor="middle" fill="'.$s_color[1].'">'.mb_substr(strip_tags(get_site('name')), 0, 1, 'UTF-8').'</text></svg>').'">', 0);

// 움직이는 첫 화면을 쓰는 테마(biz/motion.js)와 화면 가득 펼치는 전체 메뉴를 쓰는 테마에 이름을 붙인다.
if (get_site('motion')) echo '<script>document.documentElement.className += " has_motion is_full";</script>'.PHP_EOL;
