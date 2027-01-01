<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 테마의 head.php 가 불러오는 공통 틀. 위쪽 모양은 테마의 top.php 에 있다.

if(G5_COMMUNITY_USE === false) {
    define('G5_IS_COMMUNITY_PAGE', true);
    include_once(get_theme_path('shop/shop.head.php'));
    return;
}

include_once(get_theme_path('parts/start.php'));
include_once(get_theme_path('top.php'));

// is_home : 첫 화면, is_board : 게시판, is_site : 업종 테마의 화면(biz/page.php), is_page : 나머지. 게시판은 board 폴더의 파일이 제목을 직접 넣는다.
$page_class = defined('_INDEX_') ? 'is_home' : (defined('_BOARD_') ? 'is_board' : (defined('_SITE_PAGE_') ? 'is_site' : 'is_page'));
?>

<!-- 콘텐츠 시작 { -->
<div id="wrapper">
    <?php if (function_exists('print_site_head')) print_site_head(); ?>
    <div id="container" class="<?php echo $page_class; ?>">
        <?php if ($page_class === 'is_page') { // 나머지 화면은 제목과 함께 .t_page 안에 넣는다 ?>
        <div class="t_page"><h2 id="container_title"><span title="<?php echo get_text($g5['title']); ?>"><?php echo get_head_title($g5['title']); ?></span></h2>
        <?php }
