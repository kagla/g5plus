<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 글 아래에 이어지는 목록은 짧게 볼 수 있는 베이직 테마의 표를 쓴다.
if ($wr_id) {
    include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/list.php');
    return;
}

list($notices, $posts) = get_theme_list_posts($list, 480, 320, 150);
include(get_theme_path('parts/board_open.php'));
?>

    <div class="mm_wall">
        <?php foreach ($posts as $row) print_memo_note($row, $row['bo_name'], $row['bo_href']); ?>
    </div>

<?php
include(get_theme_path('parts/board_close.php'));
print_memo_script();
