<?php
// 관리자가 입금 전 주문을 취소할 때 가상계좌를 닫는 조건과 KCP에 보내는 요청 검사. 실제 PG에 요청하지 않는다.
// 실행: php tests/admin_vbank_close.php
if (PHP_SAPI !== 'cli') exit(1);
define('_GNUBOARD_', true);
define('G5_TIME_YMD', '2026-12-31');
$root = dirname(__DIR__);
$count = $fail = 0;
function check($name, $want, $got) {
    global $count, $fail;
    $count++;
    if ($want === $got) return;
    $fail++;
    echo "FAIL $name: ".json_encode($want).' / '.json_encode($got)."\n";
}
function is_inicis_order_pay($type) { return in_array($type, array('삼성페이', 'lpay', 'inicis_kakaopay'), true); }
if (!preg_match('/^function is_cancel_shop_pg_order\(.*?^\}/ms', str_replace("\r", '', file_get_contents($root.'/adm/shop_admin/admin.shop.lib.php')), $match)) exit("is_cancel_shop_pg_order 없음\n");
eval($match[0]);

$test = array('de_card_test' => 1);
$key = array('de_card_test' => 0, 'de_inicis_iniapi_key' => 'k');
$none = array('de_card_test' => 0, 'de_inicis_iniapi_key' => '');
foreach (array(
    array('토스 입금 전', true, 'toss', 0, $none),
    array('토스 입금 뒤', false, 'toss', 1000, $none),
    array('KCP 입금 전', true, 'kcp', 0, $none),
    array('KCP 입금 뒤', false, 'kcp', 1000, $none),
    array('이니시스 테스트 입금 전', true, 'inicis', 0, $test),
    array('이니시스 키 있음 입금 전', true, 'inicis', 0, $key),
    array('이니시스 키 있음 입금 뒤', false, 'inicis', 1000, $key),
    array('이니시스 키 없음', false, 'inicis', 0, $none),
    array('토스페이먼츠(구버전)', false, 'lg', 0, $test),
) as $case) {
    $default = $case[4];
    check($case[0], $case[1], is_cancel_shop_pg_order(array('od_pg' => $case[2], 'od_settle_case' => '가상계좌', 'od_receipt_price' => $case[3], 'od_receipt_time' => '2026-12-31 00:00:00', 'od_tno' => 'T')));
}

// KCP 대역: 보낸 요청만 기록한다.
$shop = sys_get_temp_dir().'/g5-vbank-'.getmypid();
@mkdir($shop.'/kcp', 0700, true);
file_put_contents($shop.'/settle_kcp.inc.php', "<?php \$g_conf_home_dir=\$g_conf_site_cd=\$g_conf_site_key=\$g_conf_gw_url=\$g_conf_gw_port=\$g_conf_key_dir=\$g_conf_log_dir='';");
file_put_contents($shop.'/kcp/pp_ax_hub_lib.php', '<?php class C_PP_CLI_T { var $m_res_cd="0000", $m_res_msg="", $m=array(); function mf_clear(){} function mf_set_modx_data($k,$v){$this->m[$k]=$v;} function mf_do_tx(){$GLOBALS["sent"][]=$this->m;} }');
define('G5_SHOP_PATH', $shop);
function iconv_euckr($text) { return $text; }
function iconv_utf8($text) { return $text; }
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
function send($settle, $escrow) {
    $GLOBALS['sent'] = array();
    $od = array('od_id' => '1', 'od_pg' => 'kcp', 'od_tno' => '12345678901234', 'od_settle_case' => $settle, 'od_escrow' => $escrow);
    $pg_res_cd = $pg_res_msg = '';
    $g_conf_home_dir = $g_conf_site_cd = $g_conf_site_key = $g_conf_gw_url = $g_conf_gw_port = $g_conf_key_dir = $g_conf_log_dir = '';
    include $GLOBALS['root'].'/adm/shop_admin/orderpgcancel.inc.php';
    return array(count($GLOBALS['sent']), $GLOBALS['sent'][0]['tno'], $GLOBALS['sent'][0]['mod_type'], $pg_res_cd);
}
check('KCP 가상계좌', array(1, '12345678901234', 'STSC', ''), send('가상계좌', 0));
check('KCP 에스크로 가상계좌', array(1, '12345678901234', 'STE5', ''), send('가상계좌', 1));
check('KCP 카드는 그대로', array(1, '12345678901234', 'STSC', ''), send('신용카드', 0));

unlink($shop.'/settle_kcp.inc.php'); unlink($shop.'/kcp/pp_ax_hub_lib.php'); rmdir($shop.'/kcp'); rmdir($shop);
if ($fail) exit(1);
echo "통과: 입금 전 가상계좌 닫기 {$count}건\n";
