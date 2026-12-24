<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

global $is_admin;

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.$visit_theme_url.'/style.css">', 0);
?>

<!-- 접속자집계 시작 { -->
<section id="visit">
    <h2 class="sound_only">접속자집계</h2>
    <dl>
        <div><dt>오늘 방문</dt><dd><?php echo number_format($visit[1]) ?></dd></div>
        <div><dt>어제</dt><dd><?php echo number_format($visit[2]) ?></dd></div>
        <div><dt>최대</dt><dd><?php echo number_format($visit[3]) ?></dd></div>
        <div><dt>전체</dt><dd><?php echo number_format($visit[4]) ?></dd></div>
    </dl>
    <?php if ($is_admin == "super") {  ?><a href="<?php echo G5_ADMIN_URL ?>/visit_list.php" class="btn_admin" title="접속자집계 관리"><i class="fa fa-cog" aria-hidden="true"></i><span class="sound_only">접속자집계 관리</span></a><?php } ?>
</section>
<!-- } 접속자집계 끝 -->
