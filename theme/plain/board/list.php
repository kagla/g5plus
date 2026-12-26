<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

list($notices, $posts) = get_theme_list_posts($list, 0, 0, 0);
include(get_theme_path('parts/board_open.php'));

print_plain_posts($posts, 'bo_name', 'bo_href');

include(get_theme_path('parts/board_close.php'));
