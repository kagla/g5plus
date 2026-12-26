<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 가운데 이름이 있고 메뉴가 양쪽으로 나뉘는 위쪽. 하늘 색에 따라 글자색이 바뀐다. 메뉴는 관리자화면의 메뉴설정을 쓴다.
$t_user = outlogin('links');
$half = (int) ceil(count($t_menus) / 2);
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>
    <nav><h2 class="sound_only">메뉴</h2><ul class="s_gnb"><?php print_site_menus(0, $half); ?></ul></nav>
    <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
    <div class="right"><ul class="s_gnb"><?php print_site_menus($half); ?></ul><div class="tools"><?php print_theme_tools(); print_theme_menu_button(); ?></div></div>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
