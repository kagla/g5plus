<?php
// 실행: php tests/shop_soldout_batch.php 호스트 포트 사용자 비밀번호
// 목록에서 한 번에 구한 품절 여부가 상품마다 따로 구한 것과 같은지 임시 DB에서 견준다.
if (PHP_SAPI !== 'cli') exit;
define('_GNUBOARD_', true);
list(, $host, $port, $user, $pass) = $argv + array('', '127.0.0.1', 3306, 'root', '');
$db = new mysqli($host, $user, $pass, '', (int)$port);
$db->set_charset('utf8mb4');
$name = 'g5_soldout_test_'.getmypid();
$db->query("create database $name default character set utf8mb4");
$db->select_db($name);
register_shutdown_function(function () use ($db, $name) { $db->query("drop database $name"); });

$g5 = array('g5_shop_cart_table' => 'g5_shop_cart', 'g5_shop_item_table' => 'g5_shop_item', 'g5_shop_item_option_table' => 'g5_shop_item_option');
$queries = 0;
function sql_query($sql, $error = true) { global $db, $queries; $queries++; try { return $db->query($sql); } catch (mysqli_sql_exception $e) { if ($error) throw $e; return false; } }
function sql_fetch_array($result) { return $result->fetch_assoc(); }
function sql_fetch($sql) { return sql_query($sql)->fetch_assoc(); }
function get_shop_item($it_id, $cache = false) { $row = sql_fetch(" select * from g5_shop_item where it_id = '$it_id' "); return $row ? $row : array('it_id' => '', 'it_soldout' => 0, 'it_stock_qty' => 0); }
$src = str_replace("\r\n", "\n", file_get_contents(dirname(__DIR__).'/lib/shop.lib.php'));
foreach (array('get_it_stock_qty', 'get_option_stock_qty', '&shop_soldout_state', 'shop_soldout_ready', 'shop_soldout_load', 'is_soldout') as $function) {
    if (!preg_match('/^function '.$function.'\(.*?\n\}\n/ms', $src, $m)) exit("함수 없음 $function\n");
    eval($m[0]);
}
$sql = str_replace("\r\n", "\n", file_get_contents(dirname(__DIR__).'/install/gnuboard5shop.sql'));
foreach (array('g5_shop_cart', 'g5_shop_item', 'g5_shop_item_option') as $table) {
    if (!preg_match('/CREATE TABLE IF NOT EXISTS `'.$table.'` \(.*?\n\)[^;]*;/s', $sql, $m)) exit("테이블 없음 $table\n");
    $db->query("set sql_mode=''"); $db->query(str_replace('ENGINE=MyISAM', 'ENGINE=InnoDB', $m[0]));
}

mt_srand(7);
$ids = array();
$status = array('쇼핑', '주문', '입금', '준비', '배송', '완료', '취소', '반품');
for ($n = 1; $n <= 400; $n++) {
    $id = ($n % 2 ? 'Item-' : 'it_').$n; $ids[] = $id;
    $db->query("insert into g5_shop_item set it_id='$id', it_soldout='".(mt_rand(0, 9) ? 0 : 1)."', it_stock_qty='".mt_rand(-1, 6)."'");
    $options = mt_rand(0, 2) ? array() : array_slice(array('빨강', '파랑', 'Red', '큰 것'), 0, mt_rand(1, 4));
    foreach ($options as $io) $db->query("insert into g5_shop_item_option set it_id='$id', io_id='$io', io_type='".(mt_rand(0, 5) ? 0 : 1)."', io_use='".(mt_rand(0, 4) ? 1 : 0)."', io_stock_qty='".mt_rand(0, 4)."'");
    for ($c = mt_rand(0, 5); $c > 0; $c--) {
        $io = $options && mt_rand(0, 3) ? $options[array_rand($options)] : '';
        $db->query("insert into g5_shop_cart set od_id=1, it_id='$id', io_id='$io', io_type='".(mt_rand(0, 5) ? 0 : 1)."', ct_qty='".mt_rand(1, 3)."', ct_stock_use='".mt_rand(0, 1)."', ct_status='".$status[array_rand($status)]."', ct_history=''");
    }
}
$ids[] = 'none'; // 없는 상품

$one = array();
foreach ($ids as $id) $one[$id] = is_soldout($id);
$state = &shop_soldout_state(); $state = array('wait' => array(), 'done' => array());
$queries = 0;
shop_soldout_ready($ids);
$before = $queries;
$fail = 0; $sold = 0;
foreach ($ids as $id) {
    $got = is_soldout($id, true);
    if ($id === 'none') continue;
    $sold += $got ? 1 : 0;
    if ($got !== $one[$id]) { $fail++; echo "FAIL $id\n"; }
}
// 400개를 200개씩 세 번, 세 가지 쿼리로 읽는다. 없는 상품은 따로 읽는다.
if ($before !== 0) { $fail++; echo "FAIL 미리 알려 둘 때 DB를 읽음\n"; }
if ($queries > 15) { $fail++; echo "FAIL 쿼리 $queries 번\n"; }
echo $fail ? "실패 $fail\n" : "통과: 상품 400개(품절 $sold) 결과 같음, 쿼리 {$queries}번\n";
exit($fail ? 1 : 0);
