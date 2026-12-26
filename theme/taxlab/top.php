<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 로고 바로 옆에 메뉴, 오른쪽 끝에 상담 전화. 메뉴는 관리자화면의 메뉴설정을 쓴다.
$t_user = outlogin('links');
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>
    <div class="t_wide">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
        <nav><h2 class="sound_only">메뉴</h2><ul class="s_gnb"><?php print_site_menus(); ?></ul></nav>
        <a href="<?php echo get_site_url('tel'); ?>" class="tel"><?php echo get_site_icon('phone'); ?><?php echo get_site('tel'); ?></a>
        <div class="tools"><?php print_theme_tools(); print_theme_menu_button(); ?></div>
    </div>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
