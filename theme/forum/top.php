<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 위쪽 줄, 메뉴, 지금 있는 곳. 여기서 쓰는 값은 베이직 테마의 parts/start.php 에서 만든다.
include_once(get_theme_path('topics.php'));
$t_user = outlogin('links');

// 지금 있는 곳: 첫 화면 > 게시판 (쇼핑몰은 분류 화면에 따로 나온다)
$fr_path = array();
if (!$is_shop_page && !defined('_INDEX_')) {
    if (!empty($bo_table) && !empty($board['bo_subject'])) {
        if (!empty($group['gr_subject'])) $fr_path[] = array(get_text($group['gr_subject']), G5_BBS_URL.'/group.php?gr_id='.$group['gr_id']);
        $fr_path[] = array(get_text($board['bo_subject']), get_pretty_url($bo_table));
    } else {
        $fr_path[] = array(get_head_title($g5['title']), '');
    }
}
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>

    <div class="t_wide" id="fr_top">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
        <?php print_theme_search(); ?>
        <div class="user"><?php echo $t_user; ?></div>
        <div class="tools">
            <?php print_theme_tools(); ?>
            <?php print_theme_menu_button(); ?>
        </div>
    </div>

    <nav id="fr_menu">
        <h2 class="sound_only">메뉴</h2>
        <ul class="t_scroll t_wide">
            <li><a href="<?php echo G5_URL ?>/"<?php if (defined('_INDEX_') && !$is_shop_page) echo ' aria-current="page"'; ?>>광장</a></li>
            <?php print_theme_menus(false); ?>
            <li><a href="<?php echo G5_BBS_URL ?>/new.php"<?php if ($here_file === 'new') echo ' aria-current="page"'; ?>>새글</a></li>
            <?php if ($use_shop) { ?><li><a href="<?php echo G5_SHOP_URL ?>/"<?php if ($is_shop_page) echo ' aria-current="page"'; ?>>쇼핑</a></li><?php } ?>
        </ul>
    </nav>

    <?php if ($fr_path) { ?>
    <p id="fr_path" class="t_wide">
        <a href="<?php echo G5_URL ?>/">광장</a>
        <?php foreach ($fr_path as $row) { ?><i class="fa fa-angle-right" aria-hidden="true"></i> <?php echo $row[1] ? '<a href="'.$row[1].'">'.$row[0].'</a>' : $row[0]; ?> <?php } ?>
    </p>
    <?php } ?>

    <?php if ($is_shop_page) { ?>
    <nav id="fr_cate" class="t_wide">
        <h2 class="sound_only">상품 분류</h2>
        <ul class="t_scroll"><?php print_theme_cates(false); ?></ul>
        <ul class="links"><?php print_theme_shop_links(); ?></ul>
    </nav>
    <?php } ?>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
