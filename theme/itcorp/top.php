<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 화면 위에 떠 있는 검은 알약 하나에 이름, 메뉴, 단추를 모두 담는다. 메뉴는 관리자화면의 메뉴설정을 쓴다.
$t_user = outlogin('links');
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>
    <div class="pill">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><i aria-hidden="true"></i><?php echo $logo; ?></a>
        <nav><h2 class="sound_only">메뉴</h2><ul class="s_gnb"><?php print_site_menus(); ?></ul></nav>
        <div class="tools"><?php print_theme_tools(); print_theme_menu_button(); ?></div>
    </div>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
