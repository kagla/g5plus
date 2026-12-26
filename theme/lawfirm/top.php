<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 넓은 화면에서는 왼쪽에 세워 두는 기둥, 좁은 화면에서는 위쪽 한 줄. 메뉴는 관리자화면의 메뉴설정을 쓴다.
$t_user = outlogin('links');
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>
    <div class="col">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
        <nav><h2 class="sound_only">메뉴</h2><ul class="s_gnb"><?php print_site_menus(); ?></ul></nav>
        <div class="call">
            <p>상담 신청</p>
            <a href="<?php echo get_site_url('tel'); ?>"><?php echo get_site('tel'); ?></a>
            <span><?php $row = get_site('hours'); echo $row[0][0].' '.$row[0][2].' – '.$row[0][3]; ?></span>
        </div>
        <div class="tools"><?php print_theme_tools(); print_theme_menu_button(); ?></div>
    </div>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
