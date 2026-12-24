<?php
include_once('./_common.php');

if(!$is_member)
    alert_close('회원이시라면 회원로그인 후 이용해 주십시오.');

$ad_id = isset($_REQUEST['ad_id']) ? (int) $_REQUEST['ad_id'] : 0;

if($w == 'd') {
    // 삭제는 배송지 목록에서 발급한 1회용 토큰을 실은 POST로만 처리한다(교차 사이트 GET 삭제 차단).
    $orderaddress_delete_token = isset($_POST['token']) ? $_POST['token'] : '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !g5_check_form_token('orderaddress_delete', $member['mb_id'], $orderaddress_delete_token, 3600))
        alert('올바른 방법으로 이용해 주십시오.', $_SERVER['SCRIPT_NAME']);

    $ad_id = isset($_POST['ad_id']) ? (int) $_POST['ad_id'] : 0;
    $sql = " delete from {$g5['g5_shop_order_address_table']} where mb_id = '{$member['mb_id']}' and ad_id = '$ad_id' ";
    sql_query($sql);
    goto_url($_SERVER['SCRIPT_NAME']);
}

// 배송지 삭제용 1회용 토큰(삭제는 POST로만 처리)
$orderaddress_delete_token = g5_get_form_token('orderaddress_delete', $member['mb_id']);

$sql_common = " from {$g5['g5_shop_order_address_table']} where mb_id = '{$member['mb_id']}' ";

$sql = " select count(ad_id) as cnt " . $sql_common;
$row = sql_fetch($sql);
$total_count = $row['cnt'];

$rows = $config['cf_page_rows'];
$total_page  = ceil($total_count / $rows);  // 전체 페이지 계산
if ($page < 1) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
$from_record = ($page - 1) * $rows; // 시작 열을 구함

$sql = " select *
            $sql_common
            order by ad_default desc, ad_id desc
            limit $from_record, $rows";

$result = sql_query($sql);

if(!sql_num_rows($result))
    alert_close('배송지 목록 자료가 없습니다.');

$order_action_url = G5_HTTPS_SHOP_URL.'/orderaddressupdate.php';

$g5['title'] = '배송지 목록';
include_once(G5_PATH.'/head.sub.php');

include_once(get_theme_path('shop/orderaddress.php'));

include_once(G5_PATH.'/tail.sub.php');
