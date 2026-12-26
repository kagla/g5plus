<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 가운데에 로고를 두고, 아래에 상품 분류와 게시판을 한 줄씩 둔다. 여기서 쓰는 값은 베이직 테마의 parts/start.php 에서 만든다.
$t_user = outlogin('links');
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>

    <div class="t_wide" id="lk_top">
        <div class="left">
            <?php print_theme_menu_button(); ?>
            <?php print_theme_search(); ?>
        </div>
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
        <div class="tools"><?php print_theme_tools(); ?></div>
    </div>
    <?php if ($use_shop) { ?>
    <nav id="lk_cate">
        <h2 class="sound_only">상품 분류</h2>
        <ul class="t_scroll">
            <li><a href="<?php echo G5_SHOP_URL ?>/"<?php if ($is_shop_page && $here_file === 'index') echo ' aria-current="page"'; ?>>모든 상품</a></li>
            <?php print_theme_cates(false); ?>
        </ul>
    </nav>
    <?php } ?>
    <nav id="lk_menu">
        <h2 class="sound_only">메뉴</h2>
        <ul class="t_scroll"><?php print_theme_menus(false); ?></ul>
    </nav>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
