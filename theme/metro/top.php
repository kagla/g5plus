<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 메뉴를 노선도처럼 한 줄로 잇는다. 여기서 쓰는 값은 베이직 테마의 parts/start.php 에서 만든다.
include_once(get_theme_path('lines.php'));
$t_user = outlogin('links');
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>

    <div class="t_wide" id="mt_top">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
        <?php print_theme_search(); ?>
        <div class="tools">
            <?php print_theme_tools(); ?>
            <?php print_theme_menu_button(); ?>
        </div>
    </div>
    <nav id="mt_map">
        <h2 class="sound_only">메뉴</h2>
        <ul class="t_scroll t_wide">
            <li><a href="<?php echo G5_URL ?>/"<?php if (defined('_INDEX_') && !$is_shop_page) echo ' aria-current="page"'; ?>>처음</a></li>
            <?php foreach ($t_menus as $menu) { ?>
            <li class="<?php echo get_theme_tone(strip_tags($menu['name'])); ?>"><a href="<?php echo $menu['href']; ?>" target="_<?php echo $menu['target']; ?>"<?php if ($menu['is_here']) echo ' aria-current="page"'; ?>><?php echo $menu['name']; ?></a></li>
            <?php } ?>
            <?php if ($use_shop) { ?><li><a href="<?php echo G5_SHOP_URL ?>/"<?php if ($is_shop_page) echo ' aria-current="page"'; ?>>쇼핑</a></li><?php } ?>
        </ul>
    </nav>
    <?php if ($is_shop_page) { ?>
    <nav id="mt_cate" class="t_wide">
        <h2 class="sound_only">상품 분류</h2>
        <ul class="t_scroll"><?php print_theme_cates(false); ?></ul>
        <ul class="links"><?php print_theme_shop_links(); ?></ul>
    </nav>
    <?php } ?>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
