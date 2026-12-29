<?php
if (!defined('_GNUBOARD_')) exit;

// 비회원 주문의 조회 비밀번호를 메일로 받은 링크에서 다시 정한다.
// 링크의 서명에 지금 비밀번호의 해시가 들어가므로, 비밀번호를 바꾸면 전에 받은 링크는 쓸 수 없다.
define('G5_ORDER_PASSWORD_TTL', 1800);

function shop_order_password_order($od_id)
{
    global $g5;

    $od_id = is_string($od_id) ? safe_replace_regex($od_id, 'od_id') : '';
    if ($od_id === '') return false;

    $od = sql_fetch(" select od_id, od_time, od_ip, od_email, od_pwd from {$g5['g5_shop_order_table']} where od_id = '$od_id' and mb_id = '' ");

    return !empty($od['od_id']) && $od['od_pwd'] !== '' && $od['od_email'] !== '' ? $od : false;
}

function shop_order_password_sign($od, $expires)
{
    $key = defined('G5_TOKEN_ENCRYPTION_KEY') && G5_TOKEN_ENCRYPTION_KEY ? G5_TOKEN_ENCRYPTION_KEY : G5_TABLE_PREFIX;

    return hash_hmac('sha256', implode('|', array('order_password', $od['od_id'], (int)$expires, $od['od_email'], $od['od_pwd'])), $key);
}

function shop_order_password_token($od)
{
    $expires = G5_SERVER_TIME + G5_ORDER_PASSWORD_TTL;

    return $expires.'-'.shop_order_password_sign($od, $expires);
}

// 링크가 맞고 시간이 지나지 않았으면 주문을 돌려준다.
function shop_order_password_check($od_id, $token)
{
    if (!is_string($token) || !preg_match('/\A([0-9]{1,12})-([a-f0-9]{64})\z/', $token, $m) || $m[1] < G5_SERVER_TIME) return false;

    $od = shop_order_password_order($od_id);

    return $od && hash_equals(shop_order_password_sign($od, $m[1]), $m[2]) ? $od : false;
}
