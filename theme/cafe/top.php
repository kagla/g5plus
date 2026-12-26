<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 위에는 로고와 단추만 두고, 메뉴는 화면 아래에 떠 있는 막대에 넣는다. 메뉴는 관리자화면의 메뉴설정을 쓴다.
$t_user = outlogin('links');
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>
    <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
    <div class="tools"><?php print_theme_tools(); print_theme_menu_button(); ?></div>
    <nav><h2 class="sound_only">메뉴</h2><ul class="s_gnb"><?php print_site_menus(); ?></ul></nav>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
