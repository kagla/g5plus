<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    define('G5_IS_COMMUNITY_PAGE', true);
    include_once(get_theme_path('shop/shop.head.php'));
    return;
}
include_once(get_theme_path('head.sub.php'));
include_once(G5_LIB_PATH.'/latest.lib.php');
include_once(G5_LIB_PATH.'/outlogin.lib.php');
include_once(G5_LIB_PATH.'/poll.lib.php');
include_once(G5_LIB_PATH.'/visit.lib.php');

include_once(get_theme_path('top.php'));

$is_moa_wide = defined('_INDEX_') || defined('_BOARD_'); // 타일을 놓는 화면. 나머지 화면은 가운데에 좁게 보인다.
?>

<!-- 콘텐츠 시작 { -->
<div id="wrapper">
    <div id="container"<?php echo $is_moa_wide ? '' : ' class="is_narrow"'; ?>>
        <?php if (!$is_moa_wide) { // 게시판 목록과 글은 board 에서 제목을 넣는다 ?><h2 id="container_title"><span title="<?php echo get_text($g5['title']); ?>"><?php echo get_head_title($g5['title']); ?></span></h2><?php }
