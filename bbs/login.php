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

// 비회원 주문조회는 처음부터 캡챠를 받는다. 한 화면에 캡챠를 두 개 둘 수 없어, 로그인 칸에 캡챠가 있으면 주문조회 화면을 따로 연다.
$order_captcha = array('html' => '', 'js' => '', 'url' => '');
if (g5_url_page_name($url) === 'orderinquiry') {
    if ($login_guard['html'] && empty($_GET['guest_order'])) {
        $order_captcha['url'] = G5_BBS_URL.'/login.php?guest_order=1&url='.urlencode(urldecode($url));
    } else {
        include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
        // 이 화면에서 캡챠 없이 로그인하면 login_check.php가 로그인 캡챠가 있는 화면으로 돌려보낸다.
        $login_guard['html'] = $login_guard['js'] = '';
        $order_captcha['html'] = captcha_html();
        $order_captcha['js'] = chk_captcha_js();
    }
}

include_once($member_theme_path.'/login.php');

run_event('member_login_tail', $login_url, $login_action_url, $member_theme_path, $url);

include_once('./_tail.sub.php');