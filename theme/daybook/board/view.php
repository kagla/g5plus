<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 베이직 테마의 읽기 화면 왼쪽에 글을 쓴 날짜를 둔다.
?>
<div class="dy_view">
    <?php echo get_daybook_leaf($view['wr_datetime']); ?>
    <div><?php include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/view.php'); ?></div>
</div>
