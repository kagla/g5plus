<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 로고, 메뉴, 전화번호와 예약 단추를 한 줄에 둔다. 메뉴는 관리자화면의 메뉴설정을 쓴다.
$t_user = outlogin('links');
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>
    <div class="t_wide">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
        <nav><h2 class="sound_only">메뉴</h2><ul class="s_gnb"><?php print_site_menus(); ?></ul></nav>
        <a href="<?php echo get_site_url('tel'); ?>" class="tel"><?php echo get_site('tel'); ?></a>
        <a href="<?php echo get_site_url('reserve'); ?>" class="t_btn">진료 예약</a>
        <div class="tools"><?php print_theme_tools(); print_theme_menu_button(); ?></div>
    </div>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
