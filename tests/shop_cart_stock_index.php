<?php
// 실행: php tests/shop_cart_stock_index.php 호스트 포트 사용자 비밀번호
// 새로 설치할 때와 DB업그레이드 때 재고 색인이 저장 방식에 맞게 들어가는지 임시 DB에서 확인한다.
if (PHP_SAPI !== 'cli') exit;
define('_GNUBOARD_', true);
define('G5_TABLE_PREFIX', 'g5_'); define('G5_SHOP_TABLE_PREFIX', 'g5_shop_');
define('G5_DB_ENGINE', ''); define('G5_DB_CHARSET', 'utf8mb4'); define('G5_PATH', dirname(__DIR__));
list(, $host, $port, $user, $pass) = $argv + array('', '127.0.0.1', 3306, 'root', '');
mysqli_report(MYSQLI_REPORT_OFF);
$db = new mysqli($host, $user, $pass, '', (int)$port);
$db->set_charset('utf8mb4');
$name = 'g5_stock_index_test_'.getmypid();
$db->query("create database $name default character set utf8mb4"); $db->select_db($name); $db->query("set sql_mode=''");
register_shutdown_function(function () use ($db, $name) { $db->query("drop database $name"); });
$g5 = array('g5_shop_cart_table' => 'g5_shop_cart', 'connect_db' => $db);
function sql_query($sql, $error = true) { global $db; return $db->query($sql); }
function sql_error_info() { global $db; return $db->errno.' : '.$db->error; }
function sql_real_escape_string($value) { global $db; return $db->real_escape_string($value); }
function sql_fetch_array($result) { return $result->fetch_assoc(); }
function sql_num_rows($result) { return $result->num_rows; }
function sql_fetch($sql, $error = true) { $result = sql_query($sql); return $result ? $result->fetch_assoc() : false; }
function run_replace($name, $value) { return $value; }
require G5_PATH.'/lib/migration.lib.php';
require G5_PATH.'/install/install.function.php';
foreach (array('get_db_create_replace', 'get_db_charset') as $f) {
    if (!function_exists($f) && preg_match('/^function '.$f.'\(.*?\n\}\n/ms', str_replace("\r\n", "\n", file_get_contents(G5_PATH.'/lib/get_data.lib.php')), $m)) eval($m[0]);
}
function index_columns() {
    global $db; $out = array();
    $result = $db->query("show index from g5_shop_cart where Key_name = 'stock_wait'");
    while ($row = $result->fetch_assoc()) $out[] = $row['Column_name'].($row['Sub_part'] ? '('.$row['Sub_part'].')' : '');
    return implode(',', $out);
}
$fail = 0;
function check($label, $ok) { global $fail; if (!$ok) $fail++; echo ($ok ? 'OK   ' : 'FAIL ').$label."\n"; }
$migration = g5_migration_parse_file(G5_PATH.'/migrations/20261229_002_shop_cart_stock_index.sql');
if (isset($migration['error'])) exit($migration['error']."\n");
foreach (array('InnoDB' => 'it_id,ct_stock_use,ct_status,io_type,io_id,ct_qty', 'MyISAM' => 'it_id,ct_stock_use,ct_status(10)') as $engine => $want) {
    $db->query("set default_storage_engine = $engine");
    $db->query('drop table if exists g5_shop_cart');
    foreach (install_load_sql_file(G5_PATH.'/install/gnuboard5shop.sql', 'g5_shop_', 'g5_shop_') as $sql) {
        if (strpos($sql, 'g5_shop_cart`') === false) continue;
        $sql = get_db_create_replace($sql);
        if (install_db_query($sql, $db)) continue;
        $short = install_short_index_sql($sql, $db->errno);
        check("$engine 짧은 색인으로 다시 만듦", $short !== '' && install_db_query($short, $db));
    }
    check("$engine 새로 설치", index_columns() === $want);
    $db->query('alter table g5_shop_cart drop index stock_wait');
    $errors = '';
    foreach (array(1, 2) as $turn) foreach ($migration['statements'] as $statement) {
        if (!g5_migration_should_run_statement($statement['conditions'])) continue;
        if ($turn === 2) $errors .= '다시 실행됨';
        $result = g5_migration_execute_statement($statement); $errors .= $result['error'];
    }
    check("$engine DB업그레이드 (두 번째는 건너뜀)", $errors === '' && index_columns() === $want);
}
exit($fail ? 1 : 0);
