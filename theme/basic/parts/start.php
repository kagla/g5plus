<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 테마의 top.php 와 화면에서 쓰는 값을 준비한다. parts/head.php 와 parts/shop.head.php 가 불러온다.
include_once(get_theme_path('head.sub.php'));
include_once(G5_LIB_PATH.'/latest.lib.php');
include_once(G5_LIB_PATH.'/outlogin.lib.php');
include_once(G5_LIB_PATH.'/poll.lib.php');
include_once(G5_LIB_PATH.'/visit.lib.php');
include_once(get_theme_path('parts/functions.php'));

$is_shop_page = defined('_SHOP_');
$use_shop = defined('G5_USE_SHOP') && G5_USE_SHOP;
$here_file = basename($_SERVER['SCRIPT_NAME'], '.php');

// 게시판 메뉴. 쇼핑은 테마에서 따로 보여 주므로 뺀다.
$t_menus = array_filter(get_theme_menus(), function($menu) { // 쇼핑몰을 끄면 G5_SHOP_URL 이 없다
    return rtrim($menu['href'], '/') !== G5_URL.'/shop';
});

// 상품 분류. 안에 하위분류가 들어 있다.
$t_cates = $use_shop ? array_filter(get_shop_category_array(true), function($cate) { return !empty($cate['text']); }) : array();
$t_here_ca = $is_shop_page && isset($ca_id) ? (string) $ca_id : '';

// 쇼핑몰설정에 올린 상단로고이미지가 없으면 사이트 이름을 쓴다.
$logo = $use_shop && is_file(G5_DATA_PATH.'/common/logo_img')
    ? '<img src="'.G5_DATA_URL.'/common/logo_img" alt="'.get_text($config['cf_title']).'">'
    : get_text($config['cf_title']);

// 글쓰기 단추는 보고 있는 게시판으로, 다른 화면에서는 메뉴의 첫 게시판으로 간다.
$t_write_table = !empty($bo_table) ? $bo_table : '';
if (!$t_write_table) {
    foreach ($t_menus as $menu) {
        if (preg_match('#(?:bo_table=|/board/)([a-z0-9_]+)#i', $menu['href'], $match)) {
            $t_write_table = $match[1];
            break;
        }
    }
}
$t_write_href = $t_write_table ? get_pretty_url($t_write_table, 'write') : G5_BBS_URL.'/new.php';

// 테마 폴더에 site.php 가 있으면 업종 테마다.
if (is_file(G5_THEME_PATH.'/site.php')) include_once(get_theme_path('biz/start.php'));
