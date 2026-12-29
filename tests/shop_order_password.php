<?php
// 비회원 주문 비밀번호 링크의 서명과 시간을 확인한다. (DB 없이 실행)
define('_GNUBOARD_', true);
define('G5_TABLE_PREFIX', 'g5_');
define('G5_SERVER_TIME', 1800000000);
$g5 = array('g5_shop_order_table' => 'g5_shop_order');
$row = $base = array('od_id' => '2026123000000001', 'od_time' => '', 'od_ip' => '', 'od_email' => 'a@example.com', 'od_pwd' => 'hash-1');
function safe_replace_regex($v, $t) { return preg_replace('/[^0-9A-Za-z_\-]/', '', $v); }
function sql_fetch($sql) { global $row; return strpos($sql, "od_id = '".$row['od_id']."' and mb_id = ''") !== false ? $row : array(); }
require dirname(__DIR__).'/lib/shop_order_password.lib.php';

$fail = 0;
function check($ok, $name) { global $fail; if (!$ok) { $fail++; echo "실패: {$name}\n"; } }
$id = $row['od_id'];
$at = function ($time) use (&$row) { return $time.'-'.shop_order_password_sign($row, $time); };
$token = shop_order_password_token($row);

check(shop_order_password_check($id, $token) === $row, '맞는 링크');
check(shop_order_password_check($id, $at(G5_SERVER_TIME)) !== false, '끝나는 순간');
check(shop_order_password_check($id, $at(G5_SERVER_TIME - 1)) === false, '시간이 지남');
check(shop_order_password_check($id, str_replace((string)(G5_SERVER_TIME + G5_ORDER_PASSWORD_TTL), (string)(G5_SERVER_TIME + 99999), $token)) === false, '시간을 고침');
check(shop_order_password_check('2026123000000002', $token) === false, '다른 주문');
foreach (array('', '-', array('a'), null, $token.'0', $token."\n") as $bad) check(shop_order_password_check($id, $bad) === false, '이상한 값');
$row['od_pwd'] = 'hash-2'; check(shop_order_password_check($id, $token) === false, '비밀번호를 바꾼 뒤');
$row = $base; $row['od_email'] = 'b@example.com'; check(shop_order_password_check($id, $token) === false, '이메일을 바꾼 뒤');
$row = $base; $row['od_email'] = ''; check(shop_order_password_order($id) === false, '이메일 없는 주문');

echo $fail ? "실패 {$fail}건\n" : "통과\n";
exit($fail ? 1 : 0);
