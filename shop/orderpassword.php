<?php
include_once('./_common.php');
include_once(G5_LIB_PATH.'/shop_order_password.lib.php');

// 비회원 주문의 조회 비밀번호 다시 정하기. 메일로 받은 링크로 들어오면 새 비밀번호를 정하는 화면이 나온다.
if ($is_member)
    alert('비회원 주문의 비밀번호를 다시 정하는 화면입니다. 로그아웃한 뒤 이용해 주십시오.', G5_SHOP_URL.'/orderinquiry.php');
if (!$config['cf_email_use'])
    alert('메일을 보내지 않는 쇼핑몰입니다. 고객센터로 문의해 주십시오.', G5_SHOP_URL);

$inquiry_url = G5_BBS_URL.'/login.php?url='.urlencode(G5_SHOP_URL.'/orderinquiry.php');
$action_url = G5_SHOP_URL.'/orderpasswordupdate.php';
$token = isset($_GET['token']) && is_string($_GET['token']) ? $_GET['token'] : '';
$od = array();
$captcha_html = $captcha_js = '';

if ($token !== '') {
    // 링크가 다른 사이트에 전해지지 않게 한다.
    header('Referrer-Policy: same-origin');
    $od = shop_order_password_check(isset($_GET['od_id']) ? $_GET['od_id'] : '', $token);
    if (!$od)
        alert('이미 사용했거나 시간이 지난 링크입니다. 메일을 다시 받아 주십시오.', G5_SHOP_URL.'/orderpassword.php');
} else {
    include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
    $captcha_html = captcha_html();
    $captcha_js = chk_captcha_js();
}

$g5['title'] = '주문 비밀번호 다시 정하기';
include_once('./_head.php');

include_once(get_theme_path('shop/orderpassword.php'));

include_once('./_tail.php');
