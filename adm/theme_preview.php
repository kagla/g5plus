<?php
$sub_menu = "100280";
include_once('./_common.php');

if ($is_admin != 'super')
    alert('최고관리자만 접근 가능합니다.');

// 미리보기를 끝낸다. 저장된 설정은 바꾸지 않으므로 사용자 화면의 띠에서 바로 와도 된다.
if (isset($_GET['end'])) {
    end_theme_preview();
    goto_url('./theme.php');
}

$theme = isset($_GET['theme']) && is_string($_GET['theme']) ? $_GET['theme'] : '';

if (!$theme || !in_array($theme, get_theme_dir()))
    alert('테마가 존재하지 않거나 올바르지 않습니다.', './theme.php');

if (admin_referer_check(true))
    alert('테마설정 화면의 미리보기 단추를 눌러 주십시오.', './theme.php');

$info = get_theme_info($theme);
start_theme_preview($theme, $info['theme_name']);

goto_url(G5_URL.'/');
