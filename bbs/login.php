<?php
include_once('./_common.php');
include_once(G5_LIB_PATH.'/login_guard.lib.php');

if( function_exists('social_check_login_before') ){
    $social_login_html = social_check_login_before();
}

$g5['title'] = '로그인';
include_once('./_head.sub.php');

$od_id = isset($_POST['od_id']) ? safe_replace_regex($_POST['od_id'], 'od_id') : '';

// url 체크
check_url_host($url);

// 이미 로그인 중이라면
if ($is_member) {
    if ($url)
        goto_url($url);
    else
        goto_url(G5_URL);
}

$login_url        = login_url($url);
$login_action_url = G5_HTTPS_BBS_URL."/login_check.php";
$login_guard      = g5_login_guard_form(); // 여러 번 틀렸을 때만 캡챠가 들어 있다.

include_once($member_theme_path.'/login.php');

run_event('member_login_tail', $login_url, $login_action_url, $member_theme_path, $url);

include_once('./_tail.sub.php');