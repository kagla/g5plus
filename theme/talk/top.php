<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 왼쪽의 대화방 목록. 게시판 하나가 방 하나이고, 마지막에 올라온 글을 미리 보여 준다. 좁은 화면에서는 첫 화면에만 목록이 나온다.
include_once(get_theme_path('message.php'));
$t_user = outlogin('links');

$is_home = defined('_INDEX_') && !$is_shop_page;
$tk_rooms = array();
foreach (get_theme_posts_by_board(20) as $bo => $posts) {
    $row = get_board_db($bo, true);
    $tk_rooms[] = array(
        'name'  => get_text($row['bo_subject']),
        'href'  => get_pretty_url($bo),
        'here'  => !empty($bo_table) && $bo_table === $bo,
        'last'  => $posts[0]['subject'],
        'time'  => get_theme_ago($posts[0]['wr_datetime']),
        'count' => count(array_filter($posts, function($post) { return $post['wr_datetime'] > date('Y-m-d H:i:s', G5_SERVER_TIME - 86400); })), // 하루 안에 올라온 글
    );
}

// 메뉴에는 있지만 글이 없는 게시판이나 다른 화면은 아래에 작게 둔다.
$tk_links = array_filter($t_menus, function($menu) use ($tk_rooms) { return !in_array($menu['href'], array_column($tk_rooms, 'href')); });
?>

<!-- 상단 시작 { -->
<header id="hd" class="<?php echo $is_home ? 'is_home' : ''; ?>">
    <?php print_theme_hd_start(); ?>

    <div id="tk_top">
        <a href="<?php echo G5_URL ?>/" class="back" title="대화방 목록"><i class="fa fa-angle-left" aria-hidden="true"></i><span class="sound_only">대화방 목록</span></a>
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
        <?php print_theme_tools(); ?>
        <?php print_theme_menu_button(); ?>
    </div>
    <?php print_theme_search(); ?>

    <nav id="tk_rooms">
        <h2 class="sound_only">대화방</h2>
        <ul>
            <li><a href="<?php echo G5_URL ?>/"<?php if ($is_home) echo ' aria-current="page"'; ?>>
                <span class="t_av all" aria-hidden="true"><i class="fa fa-comments"></i></span>
                <span class="n">모든 이야기</span><span class="m">게시판의 새 글을 한곳에서</span>
            </a></li>
            <?php foreach ($tk_rooms as $room) { ?>
            <li><a href="<?php echo $room['href']; ?>"<?php if ($room['here']) echo ' aria-current="page"'; ?>>
                <span class="t_av <?php echo get_theme_tone($room['name']); ?>" aria-hidden="true"><?php echo mb_substr($room['name'], 0, 1, 'UTF-8'); ?></span>
                <span class="n"><?php echo $room['name']; ?></span><span class="t"><?php echo $room['time']; ?></span>
                <span class="m"><?php echo $room['last']; ?></span>
                <?php if ($room['count']) { ?><span class="c"><?php echo $room['count']; ?><span class="sound_only">개의 새 글</span></span><?php } ?>
            </a></li>
            <?php } ?>
            <?php if ($use_shop) { ?>
            <li><a href="<?php echo G5_SHOP_URL ?>/"<?php if ($is_shop_page) echo ' aria-current="page"'; ?>>
                <span class="t_av shop" aria-hidden="true"><i class="fa fa-shopping-bag"></i></span>
                <span class="n">쇼핑</span><span class="m">할인상품과 새로 들어온 상품</span>
            </a></li>
            <?php } ?>
        </ul>
        <p class="etc">
            <?php foreach ($tk_links as $menu) { ?><a href="<?php echo $menu['href']; ?>" target="_<?php echo $menu['target']; ?>"><?php echo $menu['name']; ?></a><?php } ?>
            <a href="<?php echo G5_BBS_URL ?>/faq.php">FAQ</a>
            <a href="<?php echo G5_BBS_URL ?>/qalist.php">1:1문의</a>
        </p>
    </nav>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>

<?php if ($is_shop_page) { ?>
<nav id="tk_cate">
    <h2 class="sound_only">상품 분류</h2>
    <ul class="t_scroll"><?php print_theme_cates(false); ?><?php print_theme_shop_links(); ?></ul>
</nav>
<?php } ?>
<!-- } 상단 끝 -->
