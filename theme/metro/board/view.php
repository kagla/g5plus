<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 읽기 화면 위에 역 이름판처럼 앞뒤 글을 두고, 그 아래는 베이직 테마의 읽기 화면을 쓴다.
$mt_name = get_text($board['bo_subject']);
$mt_prev = $prev_href ? array($prev_href, $prev_wr_subject) : array('', '');
$mt_next = $next_href ? array($next_href, $next_wr_subject) : array('', '');
if ($board['bo_use_list_view']) {
    $mt_prev = get_metro_neighbor(false);
    $mt_next = get_metro_neighbor(true);
}
?>
<nav class="mt_sign <?php echo get_theme_tone($mt_name); ?>">
    <h2 class="sound_only">앞뒤 글</h2>
    <?php if ($mt_prev[0]) { ?><a href="<?php echo $mt_prev[0]; ?>" class="prev"><i class="fa fa-angle-left" aria-hidden="true"></i><span class="sound_only">이전글</span> <span><?php echo $mt_prev[1]; ?></span></a><?php } else { ?><span class="end">첫 글입니다</span><?php } ?>
    <a href="<?php echo $list_href; ?>" class="here"><?php echo get_metro_badge($mt_name); ?><?php echo $mt_name; ?></a>
    <?php if ($mt_next[0]) { ?><a href="<?php echo $mt_next[0]; ?>" class="next"><span class="sound_only">다음글</span> <span><?php echo $mt_next[1]; ?></span> <i class="fa fa-angle-right" aria-hidden="true"></i></a><?php } else { ?><span class="end next">마지막 글입니다</span><?php } ?>
</nav>
<?php
include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/view.php');
