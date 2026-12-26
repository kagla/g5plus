<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/view.php');

// 게시판설정에서 "전체목록보이기" 를 끈 게시판도 왼쪽에 최근 글을 둔다. 켠 게시판은 board/list.php 가 나온다.
if ($board['bo_use_list_view'] || $member['mb_level'] < $board['bo_list_level']) return;

$list = array();
$result = sql_query(" select * from {$write_table} where wr_is_comment = 0 order by wr_num, wr_reply limit 30 ");
while ($row = sql_fetch_array($result))
    $list[] = array('is_notice' => false) + get_list($row, $board, '', G5_IS_MOBILE ? $board['bo_mobile_subject_len'] : $board['bo_subject_len']);

$is_checkbox = $is_category = $is_good = false;
list($notices, $posts) = get_theme_list_posts($list, 0, 0, 70);
?>

<div class="sp_list">
    <h2 class="bo_h"><?php echo $board['bo_subject'] ?> <a href="<?php echo get_pretty_url($bo_table); ?>">목록으로</a></h2>
    <ul class="sp_rows"><?php foreach ($posts as $row) print_split_row($row); ?></ul>
</div>

<?php print_split_script(); ?>
