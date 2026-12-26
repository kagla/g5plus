<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 맨 위에 응급 전화 띠를 두고, 메뉴를 둥근 상자 하나에 담아 띄운다. 메뉴는 관리자화면의 메뉴설정을 쓴다.
$t_user = outlogin('links');
list($is_open, $today) = get_site_today();
?>

<!-- 상단 시작 { -->
<div id="pc_sos"><div class="t_wide">
    <span><?php echo $is_open ? $today : '지금은 응급 진료만 합니다'; ?></span>
    <a href="<?php echo get_site_url('tel'); ?>"><?php echo get_site_icon('siren'); ?>24시간 응급 <?php echo get_site('tel'); ?></a>
</div></div>
<header id="hd">
    <?php print_theme_hd_start(); ?>
    <div class="t_wide"><div class="bar">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo get_site_icon('paw-print'); ?><?php echo $logo; ?></a>
        <nav><h2 class="sound_only">메뉴</h2><ul class="s_gnb"><?php print_site_menus(); ?></ul></nav>
        <div class="tools"><?php print_theme_tools(); print_theme_menu_button(); ?></div>
        <a href="<?php echo get_site_url('reserve'); ?>" class="t_btn">예약하기</a>
    </div></div>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
