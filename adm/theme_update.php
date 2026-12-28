<?php
$sub_menu = "100280";
include_once('./_common.php');

if ($is_admin != 'super')
    die('최고관리자만 접근 가능합니다.');

admin_referer_check();

$theme = isset($_POST['theme']) ? trim($_POST['theme']) : '';
$post_type = isset($_POST['type']) ? clean_xss_tags($_POST['type'], 1, 1) : '';

$theme_dir = get_theme_dir();

include_once(G5_LIB_PATH.'/theme_site.lib.php');

// 예시 자료 빼기. 한 일은 화면에 그대로 보여 준다.
if($post_type == 'sample_remove') {
    $done = remove_theme_sample();
    die(json_encode(array('done' => $done ? $done : array('넣어 둔 예시 자료가 없습니다.')), JSON_UNESCAPED_UNICODE));
}

if($post_type == 'reset') {
    $sql = " update {$g5['config_table']} set cf_theme = '' ";
    sql_query($sql);
    die('');
}

// 강조색
if($post_type == 'color') {
    $color = isset($_POST['color']) ? (string) $_POST['color'] : '';

    if(!array_key_exists($color, get_theme_colors()))
        die('고를 수 없는 색입니다.');

    if(!set_theme_color($color))
        die('강조색을 저장하지 못했습니다. 환경설정 > DB업그레이드를 먼저 실행해 주세요.');
    die('');
}

if(!in_array($theme, $theme_dir))
    die('선택하신 테마가 설치되어 있지 않습니다.');

// 테마적용
$sql = " update {$g5['config_table']} set cf_theme = '$theme' ";
sql_query($sql);

run_event('adm_theme_update', $theme, '');

// 업종 테마: 고른 대로 예시 자료를 넣는다. 다른 테마의 예시 자료가 있으면 먼저 뺀다.
if($post_type == 'site') {
    @set_time_limit(300);
    $is_sample = !empty($_POST['sample']);
    $is_menu = !empty($_POST['menu']);
    $done = !empty($_POST['remove']) || $is_sample || $is_menu ? remove_theme_sample() : array();
    if(($is_sample || $is_menu) && is_theme_site($theme))
        $done = array_merge($done, add_theme_sample($theme, $is_sample, $is_menu));
    die(json_encode(array('done' => $done), JSON_UNESCAPED_UNICODE));
}

die('');