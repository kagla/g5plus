<?php
include_once('./_common.php');

$od_id = isset($_REQUEST['od_id']) ? safe_replace_regex($_REQUEST['od_id'], 'od_id') : '';

if( isset($_GET['ini_noti']) && !isset($_GET['uid']) ){
    goto_url(G5_SHOP_URL.'/orderinquiry.php');
}

// 불법접속을 할 수 없도록 세션에 아무값이나 저장하여 hidden 으로 넘겨서 다음 페이지에서 비교함
$token = get_random_token_string(16);
set_session("ss_token", $token);

if (!$is_member) {
    if (get_session('ss_orderview_uid') != $_GET['uid'])
        alert("직접 링크로는 주문서 조회가 불가합니다.\\n\\n주문조회 화면을 통하여 조회하시기 바랍니다.", G5_SHOP_URL);
}

$tot_point = 0;

$sql = "select * from {$g5['g5_shop_order_table']} where od_id = '$od_id' ";
// 최고관리자가 아니면 로그인 회원 본인 주문만 조회 (게시판/그룹 관리자 문맥으로 우회 불가)
if($is_member && $is_admin !== 'super')
    $sql .= " and mb_id = '{$member['mb_id']}' ";
$od = sql_fetch($sql);

if (empty($od['od_id'])) {
    alert("조회하실 주문서가 없습니다.", G5_SHOP_URL);
}
$uid = function_exists('get_shop_uid') ? get_shop_uid('order', $od['od_id'], $od['od_time'], $od['od_ip']) : md5($od['od_id'].$od['od_time'].$od['od_ip']);
if (!$is_member && $uid != get_session('ss_orderview_uid')) {
    alert("조회하실 주문서가 없습니다.", G5_SHOP_URL);
}

// nicepay 로 주문하고 가상계좌인 경우
if ($od['od_pg'] === 'nicepay' && $od['od_settle_case'] === '가상계좌' && $od['od_deposit_name']){
    $od['od_deposit_name'] .= '_NICE';
}

// 취소·반품·교환 신청
require_once(G5_LIB_PATH.'/shop_claim.lib.php');
$claim_list = shop_claim_list($od['od_id']);
$claim_lines = shop_claim_lines($od);
$claim_kinds = shop_claim_available($od, $claim_lines);

// 결제방법
$settle_case = $od['od_settle_case'];

$g5['title'] = '주문상세내역';
include_once('./_head.php');

include_once(get_theme_path('shop/orderinquiryview.php'));

include_once('./_tail.php');
