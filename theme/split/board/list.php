<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 왼쪽 칸의 목록. 글을 읽는 화면에서도 같은 자리에 같은 모양으로 나온다.

list($notices, $posts) = get_theme_list_posts($list, 0, 0, 70);
?>

<div class="sp_list">
<?php include(get_theme_path('parts/board_open.php')); ?>

    <ul class="sp_rows">
        <?php foreach ($posts as $row) print_split_row($row, $row['bo_name'] ? '<a href="'.$row['bo_href'].'">'.$row['bo_name'].'</a>' : ''); ?>
    </ul>

<?php include(get_theme_path('parts/board_close.php')); ?>
</div>

<?php if (!$wr_id) { // 아직 글을 고르지 않았을 때의 오른쪽 칸 : 이 게시판에서 많이 읽은 글
    $popular = array_filter(get_theme_popular_posts(200), function($post) use ($bo_table) { return $post['bo_table'] === $bo_table; });
?>
<div class="sp_read">
    <?php if ($popular) { ?>
    <h2>이 게시판에서 많이 읽은 글</h2>
    <div class="sp_arts">
        <?php foreach (get_recent_post_details(array_slice($popular, 0, 6), 640, 360, 170) as $post) print_split_article($post); ?>
    </div>
    <?php } ?>
</div>
<?php } ?>

<?php print_split_script(); ?>
