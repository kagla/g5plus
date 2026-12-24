<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if (empty($list)) return;

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.$popular_theme_url.'/style.css">', 0);
?>

<!-- 인기검색어 시작 { -->
<section id="popular">
    <h2 class="sound_only">인기검색어</h2>
    <ul>
        <?php foreach ($list as $row) { ?>
        <li><a href="<?php echo G5_BBS_URL ?>/search.php?sfl=wr_subject&amp;sop=and&amp;stx=<?php echo urlencode($row['pp_word']) ?>"><?php echo get_text($row['pp_word']); ?></a></li>
        <?php } ?>
    </ul>
</section>
<!-- } 인기검색어 끝 -->
