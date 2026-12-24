<?php
include_once('./_common.php');
// 네이버페이 직접 연동을 제거했다. 이 변수를 출력하는 사용자 스킨 호환을 위해 빈 값으로 둔다.
$naverpay_button_js = $naverpay_request_js = '';

// 보관기간이 지난 상품 삭제
cart_item_clean();

$sw_direct = isset($_REQUEST['sw_direct']) ? (int) $_REQUEST['sw_direct'] : 0;

// cart id 설정
set_cart_id($sw_direct);

$s_cart_id = get_session('ss_cart_id');
// 선택필드 초기화
$sql = " update {$g5['g5_shop_cart_table']} set ct_select = '0' where od_id = '$s_cart_id' ";
sql_query($sql);

$cart_action_url = G5_SHOP_URL.'/cartupdate.php';

if(function_exists('before_check_cart_price')) {
    before_check_cart_price($s_cart_id, true, true, true);
}

$g5['title'] = '장바구니';
include_once('./_head.php');

include_once(get_theme_path('shop/cart.php'));

include_once('./_tail.php');
