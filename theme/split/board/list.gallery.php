<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 사진 목록은 두 칸으로 나누지 않고 넓게 본다. 글을 읽을 때는 왼쪽에 줄 목록을 둔다.
include($wr_id ? get_theme_path('board/list.php') : G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/list.gallery.php');
