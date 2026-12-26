<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 업종 테마의 소개, 가격, 오시는 길 같은 화면. bbs/content.php 가 내용관리에 없는 아이디일 때 부른다.
// 화면의 내용은 테마의 site.php 에 있는 pages 를 쓴다. 내용관리에 같은 아이디를 만들면 그 내용이 대신 나온다.
include_once(get_theme_path('biz/functions.php'));

$s_pages = get_site('pages');
if (!isset($s_pages[$co_id])) return false;

$s_page = $s_pages[$co_id];
$g5['title'] = strip_tags($s_page['title']);
define('_SITE_PAGE_', true);

include_once(G5_BBS_PATH.'/_head.php');
foreach ($s_page['sections'] as $s_row) print_site_section($s_row['type'], $s_row);
include_once(G5_BBS_PATH.'/_tail.php');

return true;
