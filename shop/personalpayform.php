<?php
include_once('./_common.php');

$pp_id = isset($_REQUEST['pp_id']) ? preg_replace('/[^0-9]/', '', $_REQUEST['pp_id']) : 0;

// 모바일 주문인지
$is_mobile_pay = is_mobile();

$sql = " select * from {$g5['g5_shop_personalpay_table']} where pp_id = '$pp_id' and pp_use = '1' and pp_price > 0 ";
$pp = sql_fetch($sql);

if(! (isset($pp['pp_id']) && $pp['pp_id']))
    alert('개인결제 정보가 존재하지 않습니다.', G5_SHOP_URL);

if($pp['pp_tno'])
    alert('이미 결제하신 개인결제 내역입니다.', G5_SHOP_URL);

$pp['pp_name'] = strip_tags($pp['pp_name']);

// 목록에서 누구나 열 수 있는 화면이라 이름을 일부 가리고, 결제하는 분이 이름을 직접 적게 한다.
$pp_form_name = $is_admin === 'super' || (string)$member['mb_name'] === $pp['pp_name'] ? $pp['pp_name'] : '';
if ($pp_form_name === '') $pp['pp_name'] = shop_mask_name($pp['pp_name']);

$g5['title'] = $pp['pp_name'].'님 개인결제';

include_once(G5_SHOP_PATH.'/_head.php');

// 개인결제 체크를 위한 hash
$hash_data = md5($pp['pp_id'].$pp['pp_price'].$pp['pp_time']);
set_session('ss_personalpay_id', $pp['pp_id']);
set_session('ss_personalpay_hash', $hash_data);

// 에스크로 상품정보
$good_info = '';
$escrow_products = array(); // 토스페이먼츠 escrowProducts 배열 생성
if($default['de_escrow_use']) {
    $good_info .= "seq=1".chr(31);
    $good_info .= "ordr_numb={$pp_id}_".sprintf("%04d", 1).chr(31);
    $good_info .= "good_name=".addslashes($pp['pp_name'].'님 개인결제').chr(31);
    $good_info .= "good_cntx=1".chr(31);
    $good_info .= "good_amtx=".$pp['pp_price'].chr(31);

    $escrow_products[] = array(
        'id'        => $pp['pp_id'],
        'name'      => $pp['pp_name'].'님 개인결제',
        'code'      => $pp['pp_id'],
        'unitPrice' => (int) $pp['pp_price'],
        'quantity'  => (int) 1
    );
}

// 주문폼과 공통 사용을 위해 추가
$od_id = $pp_id;
$tot_price = $pp['pp_price'];
$goods = $pp['pp_name'].'님 개인결제';

if($default['de_pg_service'] == 'inicis')
    set_session('ss_order_inicis_id', $od_id);

// 결제 모듈: 결제대행사 규격이 PC와 모바일로 나뉘어 있어 접속한 기기에 맞는 것을 쓴다.
// 화면은 theme/테마명/shop/personalpayform.php 한 벌을 함께 쓴다.
if($is_mobile_pay) {
    $order_action_url = G5_HTTPS_MSHOP_URL.'/personalpayformupdate.php';
    require_once(G5_MSHOP_PATH.'/personalpayform.sub.php');
} else {
    $order_action_url = G5_HTTPS_SHOP_URL.'/personalpayformupdate.php';
    require_once(G5_SHOP_PATH.'/personalpayform.sub.php');
}

// 결제수단
$escrow_title = $default['de_escrow_use'] ? '에스크로 ' : '';
$settle_cases = array();
if ($default['de_card_use'])
    $settle_cases['card'] = array('value' => '신용카드', 'label' => '신용카드');
if ($default['de_iche_use'])
    $settle_cases['iche'] = array('value' => '계좌이체', 'label' => $escrow_title.($default['de_pg_service'] == 'toss' ? '퀵계좌이체' : '계좌이체'));
if ($default['de_vbank_use'])
    $settle_cases['vbank'] = array('value' => '가상계좌', 'label' => $escrow_title.'가상계좌');
if ($default['de_hp_use'])
    $settle_cases['hp'] = array('value' => '휴대폰', 'label' => '휴대폰');

include_once(get_theme_path('shop/personalpayform.php'));

include_once(G5_SHOP_PATH.'/_tail.php');
