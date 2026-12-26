<?php
if (!defined('_GNUBOARD_')) exit;
include_once(dirname(__FILE__).'/shop_order_compat.lib.php');
include_once(dirname(__FILE__).'/shop_order_state.lib.php');
include_once(dirname(__FILE__).'/shop_order_fields.lib.php');

// 결제 복귀는 주문번호가 아니라 임시 저장 시 발급한 서버 세션 상태로 인증한다.
function shop_order_access_fail()
{
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: no-referrer');
    // 주문서가 뒤에서 부른 요청이면 답이 그대로 알림에 뜨므로 글만 보낸다.
    if (defined('G5_ORDER_DATA_AJAX')) die('결제 요청을 확인할 수 없습니다. 결제 내역을 확인한 후 다시 시도해 주십시오.');
    alert('결제 요청을 확인할 수 없습니다. 결제 내역을 확인한 후 다시 시도해 주십시오.', G5_SHOP_URL);
    exit;
}

function shop_order_access_id($value)
{
    return is_string($value) && preg_match('/\A[0-9]{1,20}\z/D', $value);
}

function shop_order_access_load_legacy($order_id, $pg)
{
    global $g5, $member;

    header('Cache-Control: no-store, private');
    header('Referrer-Policy: no-referrer');
    if (!shop_order_access_id($order_id)) shop_order_access_fail();
    $states = get_session('ss_order_data_access');
    $state = is_array($states) && isset($states[$order_id]) ? $states[$order_id] : null;
    $member_id = isset($member['mb_id']) ? (string)$member['mb_id'] : '';
    if (!is_array($state) || $state['pg'] !== $pg || $state['member'] !== $member_id ||
        $state['expires'] <= G5_SERVER_TIME) shop_order_access_fail();

    if ($state['personal']) {
        if ((string)get_session('ss_personalpay_id') !== $order_id ||
            !$state['personal_hash'] ||
            $state['personal_hash'] !== get_session('ss_personalpay_hash')) shop_order_access_fail();
        $done = sql_fetch("select pp_tno, pp_use from {$g5['g5_shop_personalpay_table']} where pp_id = '$order_id'");
        if (!$done || !$done['pp_use'] || $done['pp_tno']) shop_order_access_fail();
    } else {
        $cart = get_session($state['direct'] ? 'ss_cart_direct' : 'ss_cart_id');
        if ((string)get_session('ss_order_id') !== $order_id ||
            (bool)get_session('ss_direct') !== $state['direct'] ||
            !$cart || (string)$cart !== $state['cart']) shop_order_access_fail();
        $done = sql_fetch("select od_id from {$g5['g5_shop_order_table']} where od_id = '$order_id'");
        if (!empty($done['od_id'])) shop_order_access_fail();
    }

    // 중복 행을 임의로 선택하지 않고, 최소 메타데이터부터 대조한다.
    $rows = sql_query("select cart_id, mb_id, dt_pg, dt_time from {$g5['g5_shop_order_data_table']} where od_id = '$order_id'");
    if (sql_num_rows($rows) !== 1) shop_order_access_fail();
    $meta = sql_fetch_array($rows);
    if ((string)$meta['cart_id'] !== $state['cart'] || $meta['mb_id'] !== $state['member'] ||
        $meta['dt_pg'] !== $pg || $meta['dt_time'] !== $state['time']) shop_order_access_fail();

    $row = sql_fetch("select dt_data from {$g5['g5_shop_order_data_table']} where od_id = '$order_id' and dt_pg = '".sql_escape_string($pg)."'");
    if (empty($row['dt_data']) || !shop_order_equals($state['digest'], hash('sha256', $row['dt_data']))) shop_order_access_fail();
    $data = shop_order_decode_data($row['dt_data']);
    if (!is_array($data) || (!empty($data['pp_id']) !== $state['personal']) ||
        ($state['personal'] && (string)$data['pp_id'] !== $order_id)) shop_order_access_fail();
    return $data;
}

function shop_order_access_load($order_id, $pg)
{
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: no-referrer');
    return shop_order_state_load($order_id, $pg);
}

// common.php가 SQL용으로 이스케이프한 값 대신 PG가 보낸 HTTP 원문을 사용한다.
function shop_toss_request_payment_key($post_only = false)
{
    return filter_input($post_only || isset($_POST['paymentKey']) ? INPUT_POST : INPUT_GET, 'paymentKey', FILTER_UNSAFE_RAW);
}

function shop_order_access_payment($order_id, $payment_key, $amount = null)
{
    if (!shop_pg_valid_identifier($payment_key, 200)) shop_order_access_fail();
    if ($amount !== null && (!is_string($amount) || !preg_match('/\A[0-9]{1,12}\z/D', $amount))) shop_order_access_fail();
    $data = shop_order_access_load($order_id, 'toss');
    if ($amount !== null && (!is_string($amount) || !preg_match('/\A[0-9]{1,12}\z/D', $amount) ||
        !isset($data['amountValue']) || (int)$amount <= 0 || (int)$amount !== (int)$data['amountValue'])) shop_order_access_fail();
    $states = get_session('ss_order_data_access');
    if (isset($states[$order_id]['payment_key']) && $states[$order_id]['payment_key'] !== $payment_key) shop_order_access_fail();
    $states[$order_id]['payment_key'] = $payment_key;
    shop_order_state_write($order_id, array('payment_key'=>$payment_key));
    set_session('ss_order_data_access', $states);
    $data['paymentKey'] = $payment_key;
    $data['orderId'] = $order_id;
    return $data;
}

// 클라이언트가 보낸 해시를 신뢰하지 않고 저장 당시 서버 상태만 사용한다.
function shop_order_access_password($order_id)
{
    $states = get_session('ss_order_data_access');
    if (!is_array($states) || !isset($states[$order_id])) return null;
    $state = $states[$order_id];
    shop_order_access_load($order_id, $state['pg']);
    if ($state['personal'] || empty($state['password_hash'])) shop_order_access_fail();
    return $state['password_hash'];
}

// 주문 완료 화면으로 먼저 보내고 남은 일(메일)은 이어서 한다. 메일 서버가 느리거나 꺼져 있어도 주문자가 기다리지 않는다.
// 이미 내보낸 내용이 있으면 먼저 보낼 수 없으므로 false를 돌려준다. 그때는 일을 마친 뒤 goto_url()을 쓴다.
function shop_order_redirect_first($url)
{
    if (headers_sent()) return false;

    run_event('goto_url', $url);
    header('Location: '.g5_clean_url(str_replace('&amp;', '&', $url)));

    // 다음 화면이 이 요청의 세션과 주문 잠금을 기다리지 않게 먼저 푼다.
    session_write_close();
    shop_order_state_unlock_all();
    ignore_user_abort(true);

    while (ob_get_level() && @ob_end_clean());

    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        header('Content-Length: 0');
        header('Connection: close');
        flush();
    }

    // 응답은 끝났으므로 뒤에서 나오는 출력은 버린다.
    ob_start(function () { return ''; });

    return true;
}

function shop_order_access_forget($order_id)
{
    shop_order_state_complete($order_id);
    $states = get_session('ss_order_data_access');
    if (is_array($states)) {
        unset($states[$order_id]);
        set_session('ss_order_data_access', $states);
    }
}
