<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 로고 앞에 도장을 찍고 메뉴를 오른쪽에 붙인다. 메뉴는 관리자화면의 메뉴설정을 쓴다.
$t_user = outlogin('links');
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>
    <div class="t_wide">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><i aria-hidden="true"><?php echo mb_substr(get_site('name'), 0, 1, 'UTF-8'); ?></i><?php echo $logo; ?></a>
        <nav><h2 class="sound_only">메뉴</h2><ul class="s_gnb"><?php print_site_menus(); ?></ul></nav>
        <div class="tools"><?php print_theme_tools(); print_theme_menu_button(); ?></div>
    </div>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
