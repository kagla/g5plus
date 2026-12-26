<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 그림 없이 낱말만 늘어놓은 위쪽. 여기서 쓰는 값은 베이직 테마의 parts/start.php 에서 만든다.
include_once(get_theme_path('rows.php'));
$t_user = outlogin('links');
?>

<!-- 상단 시작 { -->
<header id="hd" class="t_wide">
    <?php print_theme_hd_start(); ?>

    <div id="pl_top">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
        <div class="tools">
            <?php print_theme_tools(); ?>
            <?php print_theme_menu_button('메뉴'); ?>
        </div>
    </div>
    <nav id="pl_menu">
        <h2 class="sound_only">메뉴</h2>
        <ul>
            <?php print_theme_menus(false); ?>
            <?php if ($use_shop) { ?><li><a href="<?php echo G5_SHOP_URL ?>/"<?php if ($is_shop_page) echo ' aria-current="page"'; ?>>쇼핑</a></li><?php } ?>
        </ul>
        <?php if ($is_shop_page) { ?><ul class="cates"><?php print_theme_cates(false); ?></ul><?php } ?>
    </nav>
    <?php print_theme_search(); ?>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
