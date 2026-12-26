<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 위쪽 줄. 여기서 쓰는 값은 베이직 테마의 parts/start.php 에서 만든다.
$t_user = outlogin('links');
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>

    <div class="t_wide">
        <div id="bt_bar">
            <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
            <nav id="bt_menu">
                <h2 class="sound_only">메뉴</h2>
                <ul class="t_scroll">
                    <?php print_theme_menus(false); ?>
                    <?php if ($use_shop) { ?><li><a href="<?php echo G5_SHOP_URL ?>/"<?php if ($is_shop_page) echo ' aria-current="page"'; ?>>쇼핑</a></li><?php } ?>
                </ul>
            </nav>
            <?php print_theme_search(); ?>
            <div class="tools">
                <?php print_theme_tools(); ?>
                <?php print_theme_menu_button(); ?>
            </div>
        </div>

        <?php if ($is_shop_page) { ?>
        <nav id="bt_cate">
            <h2 class="sound_only">상품 분류</h2>
            <ul class="t_scroll"><?php print_theme_cates(false); ?></ul>
            <ul class="links"><?php print_theme_shop_links(); ?></ul>
        </nav>
        <?php } ?>
    </div>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
