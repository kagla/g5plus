<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

list($notices, $posts) = get_theme_list_posts($list, 0, 0, 0);
include(get_theme_path('parts/board_open.php'));
?>

    <table class="fr_tbl fr_topics">
        <caption class="sound_only"><?php echo $board['bo_subject'] ?> 목록</caption>
        <?php print_forum_topics_head(); ?>
        <tbody>
            <?php foreach ($posts as $row) print_forum_topic($row, $row['bo_name'] ? '<a href="'.$row['bo_href'].'">'.$row['bo_name'].'</a>' : '', $row['wr_last']); ?>
        </tbody>
    </table>

<?php
include(get_theme_path('parts/board_close.php'));
