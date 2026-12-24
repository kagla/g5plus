<?php
$sub_menu = "100280";
include_once('./_common.php');

if ($is_admin != 'super')
    die('최고관리자만 접근 가능합니다.');

admin_referer_check();

$theme = isset($_POST['theme']) ? trim($_POST['theme']) : '';
$post_type = isset($_POST['type']) ? clean_xss_tags($_POST['type'], 1, 1) : '';

$theme_dir = get_theme_dir();

if($post_type == 'reset') {
    $sql = " update {$g5['config_table']} set cf_theme = '' ";
    sql_query($sql);
    die('');
}

// 강조색
if($post_type == 'color') {
    $color = isset($_POST['color']) ? (string) $_POST['color'] : '';

    if(!isset($config['cf_theme_color']))
        die('DB 업그레이드가 필요합니다.');

    if(!array_key_exists($color, get_theme_colors()))
        die('고를 수 없는 색입니다.');

    sql_query(" update {$g5['config_table']} set cf_theme_color = '".sql_real_escape_string($color)."' ");
    die('');
}

if(!in_array($theme, $theme_dir))
    die('선택하신 테마가 설치되어 있지 않습니다.');

// 테마적용
$sql = " update {$g5['config_table']} set cf_theme = '$theme' ";
sql_query($sql);

run_event('adm_theme_update', $theme, '');

die('');