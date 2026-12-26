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

$is_fd_wide = defined('_INDEX_') || defined('_BOARD_'); // 카드를 직접 놓는 화면. 나머지 화면은 흰 상자 하나에 담는다.
?>

<!-- 콘텐츠 시작 { -->
<div id="wrapper" class="has_side">
    <div id="fd_main">
        <nav id="fd_chips">
            <h2 class="sound_only">게시판</h2>
            <ul>
                <li><a href="<?php echo G5_URL ?>/"<?php if (defined('_INDEX_')) echo ' aria-current="page"'; ?>>전체</a></li>
                <?php foreach ($fd_menus as $menu) {
                    if ($use_shop && rtrim($menu['href'], '/') === G5_SHOP_URL) continue; // 쇼핑은 위쪽 줄에 있다
                ?>
                <li class="<?php echo $menu['class']; ?>"><a href="<?php echo $menu['href']; ?>" target="_<?php echo $menu['target']; ?>"<?php if ($menu['is_here']) echo ' aria-current="page"'; ?>><?php echo $menu['name']; ?></a></li>
                <?php } ?>
            </ul>
        </nav>

        <div id="container"<?php echo $is_fd_wide ? '' : ' class="is_box"'; ?>>
            <?php if (!$is_fd_wide) { // 게시판 목록과 글은 board 에서 제목을 넣는다 ?><h2 id="container_title"><span title="<?php echo get_text($g5['title']); ?>"><?php echo get_head_title($g5['title']); ?></span></h2><?php }
