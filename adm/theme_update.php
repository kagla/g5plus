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

    if(!array_key_exists($color, get_theme_colors()))
        die('고를 수 없는 색입니다.');

    if(!set_theme_color($color))
        die('강조색을 저장하지 못했습니다. 환경설정 > DB업그레이드를 먼저 실행해 주세요.');
    die('');
}

if(!in_array($theme, $theme_dir))
    die('선택하신 테마가 설치되어 있지 않습니다.');

if($missing = get_theme_missing_parts($theme))
    die('이 테마에 필요한 '.implode(', ', $missing).' 폴더가 없어 적용하지 않았습니다. 지금 버전의 배포본에서 이 폴더를 꺼내 다시 올려 주십시오.');

// 테마적용
$sql = " update {$g5['config_table']} set cf_theme = '$theme' ";
sql_query($sql);
end_theme_preview(); // 적용한 테마가 바로 보이게 미리보기를 끝낸다.

run_event('adm_theme_update', $theme, '');

die('');