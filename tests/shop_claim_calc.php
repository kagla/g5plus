<?php
// 실행: php tests/shop_claim_calc.php
// DB 없이 취소·반품 환불 금액과 환불 방법을 확인한다.
if (PHP_SAPI !== 'cli') exit;
define('_GNUBOARD_', true);
define('G5_TIME_YMD', '2026-12-29');
define('G5_TIME_YMDHIS', '2026-12-29 12:00:00');
define('G5_SERVER_TIME', strtotime(G5_TIME_YMDHIS));
$g5 = array('g5_shop_claim_table' => 'claim', 'g5_shop_cart_table' => 'cart', 'g5_shop_item_table' => 'item', 'g5_shop_item_option_table' => 'opt', 'g5_shop_order_table' => 'ord');
$config = array('shop_claim_use' => 1, 'shop_claim_days' => 7, 'shop_claim_return_fee' => 3000, 'shop_claim_exchange_fee' => 6000, 'shop_claim_address' => 'x');
$cart = $claims = array();

function run_replace($tag, $value) { return $value; }
function get_text($text) { return htmlspecialchars($text); }
function sql_real_escape_string($text) { return addslashes($text); }
function is_inicis_order_pay($type) { return in_array($type, array('삼성페이', 'lpay', 'inicis_kakaopay'), true); }
// 관리자 라이브러리에서 이 함수만 꺼내 쓴다.
if (!preg_match('/^function is_cancel_shop_pg_order\(.*?^\}/ms', str_replace("\r", '', file_get_contents(dirname(__DIR__).'/adm/shop_admin/admin.shop.lib.php')), $match)) exit("is_cancel_shop_pg_order 없음\n");
eval($match[0]);
function sql_query($sql, $error = false) {
    global $cart, $claims;
    if (strpos($sql, 'from claim') !== false) return new ArrayIterator($claims);
    if (strpos($sql, 'from cart') !== false) return new ArrayIterator($cart);
    return new ArrayIterator(array());
}
function sql_fetch($sql, $error = false) { return array('cnt' => 0); }
function sql_num_rows($result) { return count($result); }
function sql_fetch_array($result) { $row = $result->current(); $result->next(); return $row; }
require dirname(__DIR__).'/lib/shop_claim.lib.php';

$count = $fail = 0;
function check($name, $want, $got) {
    global $count, $fail;
    $count++;
    if ($want === $got) return;
    $fail++;
    echo "FAIL $name: ".json_encode($want).' / '.json_encode($got)."\n";
}
function line($id, $price, $qty, $extra = array()) {
    return $extra + array('ct_id' => $id, 'it_id' => 'i'.$id, 'it_name' => 'n', 'ct_option' => 'n', 'ct_qty' => $qty, 'ct_price' => $price, 'io_price' => 0, 'io_type' => 0, 'io_id' => '', 'cp_price' => 0, 'ct_status' => '완료', 'ct_notax' => 0, 'ct_complete_time' => '2026-12-28 00:00:00');
}
function order($extra = array()) {
    return $extra + array('od_id' => '1', 'mb_id' => 'm', 'od_receipt_price' => 0, 'od_refund_price' => 0, 'od_receipt_point' => 0, 'od_coupon' => 0, 'od_send_cost' => 0, 'od_send_cost2' => 0, 'od_send_coupon' => 0,
        'od_tax_flag' => 0, 'od_settle_case' => '신용카드', 'od_pg' => 'kcp', 'od_tno' => 't', 'od_receipt_time' => '2026-12-20 00:00:00', 'od_invoice_time' => '2026-12-21 00:00:00');
}
function calc($od, $type, $pick, $fault = false, $fee = null) {
    $items = array();
    foreach ($pick as $id => $qty) $items[] = array('ct_id' => $id, 'qty' => $qty);
    $out = shop_claim_calc($od, $type, $items, $fault, $fee);
    return array($out['refund'], $out['cash'], $out['point'], $out['fee']);
}

$cart = array(line(1, 39000, 2), line(2, 28000, 1));
$od = order(array('od_receipt_price' => 106000));
check('변심은 배송비를 뺀다', array(36000, 36000, 0, 3000), calc($od, 'return', array(1 => 1)));
check('불량은 빼지 않는다', array(39000, 39000, 0, 0), calc($od, 'return', array(1 => 1), true));
check('취소는 빼지 않는다', array(28000, 28000, 0, 0), calc($od, 'cancel', array(2 => 1)));
check('가진 수량까지만', array(78000, 78000, 0, 0), calc($od, 'cancel', array(1 => 9)));
check('뺄 배송비가 더 크면 0원', array(0, 0, 0, 28000), calc($od, 'return', array(2 => 1), false, 99999));
check('음수 배송비는 0', array(28000, 28000, 0, 0), calc($od, 'return', array(2 => 1), false, -5000));

$cart = array(line(1, 28000, 1), line(2, 9000, 2));
$od = order(array('od_receipt_price' => 34000, 'od_receipt_point' => 10000, 'od_coupon' => 5000, 'od_send_cost' => 3000));
check('주문 쿠폰은 몫만큼', array(8022, 8022, 0, 0), calc($od, 'cancel', array(2 => 1)));
check('현금 먼저 그다음 포인트', array(44000, 34000, 10000, 0), calc($od, 'cancel', array(1 => 1, 2 => 2)));
check('변심 전체 반품은 처음 배송비를 돌려주지 않는다', array(38000, 34000, 4000, 3000), calc($od, 'return', array(1 => 1, 2 => 2)));
check('불량 전체 반품은 처음 배송비도 돌려준다', array(44000, 34000, 10000, 0), calc($od, 'return', array(1 => 1, 2 => 2), true));

$cart = array(line(1, 9000, 3, array('cp_price' => 1000)));
check('상품 쿠폰 나누기', array(8667, 8667, 0, 0), calc(order(array('od_receipt_price' => 26000)), 'cancel', array(1 => 1)));

$cart = array(line(1, 28000, 1), line(2, 9000, 1, array('ct_notax' => 1)));
$od = order(array('od_receipt_price' => 37000, 'od_tax_flag' => 1));
$out = shop_claim_calc($od, 'cancel', array(array('ct_id' => 2, 'qty' => 1)), false);
check('비과세 금액', array(0, 9000), array($out['tax'], $out['free']));

$part = shop_claim_calc($od, 'cancel', array(array('ct_id' => 1, 'qty' => 1)), false);
$full = shop_claim_calc($od, 'cancel', array(array('ct_id' => 1, 'qty' => 1), array('ct_id' => 2, 'qty' => 1)), false);
foreach (array(
    array('카드 전부', 'full', array(), $full),
    array('카드 일부', 'part', array(), $part),
    array('앞서 환불이 있으면 전부도 일부 취소', 'part', array('od_refund_price' => 1000), $full),
    array('무통장', 'bank', array('od_settle_case' => '무통장', 'od_tno' => ''), $part),
    array('가상계좌', 'bank', array('od_settle_case' => '가상계좌'), $full),
    array('계좌이체 당일', 'wait', array('od_settle_case' => '계좌이체', 'od_receipt_time' => '2026-12-29 09:00:00'), $part),
    array('계좌이체 다음 날', 'part', array('od_settle_case' => '계좌이체'), $part),
    array('KCP 계좌이체 당일 전부', 'full', array('od_settle_case' => '계좌이체', 'od_receipt_time' => '2026-12-29 09:00:00'), $full),
    array('KCP 계좌이체 다음 날 전부', 'full', array('od_settle_case' => '계좌이체'), $full),
    array('KCP 휴대폰 이번 달 전부', 'full', array('od_settle_case' => '휴대폰'), $full),
    array('KCP 휴대폰 지난달 전부', 'hand', array('od_settle_case' => '휴대폰', 'od_receipt_time' => '2026-11-30 23:59:59'), $full),
    array('이니시스 계좌이체, 키 없음', 'hand', array('od_pg' => 'inicis', 'od_settle_case' => '계좌이체'), $full),
    array('이니시스 계좌이체 당일 전부', 'full', array('od_pg' => 'inicis', 'od_settle_case' => '계좌이체', 'od_receipt_time' => '2026-12-29 09:00:00'), $full, 'key'),
    array('이니시스 휴대폰 이번 달 전부', 'full', array('od_pg' => 'inicis', 'od_settle_case' => '휴대폰'), $full, 'key'),
    array('이니시스 휴대폰 지난달 전부', 'hand', array('od_pg' => 'inicis', 'od_settle_case' => '휴대폰', 'od_receipt_time' => '2026-11-30 23:59:59'), $full, 'key'),
    array('이니시스 계좌이체 일부', 'hand', array('od_pg' => 'inicis', 'od_settle_case' => '계좌이체'), $part, 'key'),
    array('토스 계좌이체 당일 전부', 'full', array('od_pg' => 'toss', 'od_settle_case' => '계좌이체', 'od_receipt_time' => '2026-12-29 09:00:00'), $full),
    array('휴대폰 일부', 'hand', array('od_settle_case' => '휴대폰'), $part),
    array('돌려줄 돈 없음', 'none', array(), array('cash' => 0) + $part),
) as $case) {
    $default = array('de_inicis_iniapi_key' => isset($case[4]) ? $case[4] : '');
    check('환불 방법: '.$case[0], $case[1], shop_claim_refund_mode($case[2] + $od, $case[3]));
}

check('답 없음은 확인 상태로', true, shop_claim_is_unconfirmed('상점관리자에서 취소 여부를 확인'));
check('KCP에 보냈지만 답이 끊기면 확인 상태로', true, shop_claim_is_unconfirmed('S204 PG 서버 지불 DATA 수신 오류'));
check('KCP에 닿지 못했으면 되돌림', false, shop_claim_is_unconfirmed('S202 PG 서버 접속 오류'));
check('분명한 실패는 되돌림', false, shop_claim_is_unconfirmed('5555 : 한도 초과'));

echo $fail ? "실패 $fail / $count\n" : "통과: 취소·반품 금액 {$count}건\n";
exit($fail ? 1 : 0);
