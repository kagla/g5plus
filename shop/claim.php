<?php
include_once('./_common.php');
require_once(G5_LIB_PATH.'/shop_claim.lib.php');

// 취소·반품·교환 신청서
$od_id = isset($_GET['od_id']) ? safe_replace_regex($_GET['od_id'], 'od_id') : '';
$kind = isset($_GET['kind']) && $_GET['kind'] === 'cancel' ? 'cancel' : 'return';

$od = shop_claim_customer_order($od_id);
if (!$od)
    alert('조회하실 주문서가 없습니다.', G5_SHOP_URL);

$view_url = shop_claim_view_url($od);
$claim_set = shop_claim_config();
$claim_lines = shop_claim_lines($od);
$claim_kinds = shop_claim_available($od, $claim_lines);
if (empty($claim_kinds[$kind]))
    alert($claim_set['use'] ? '신청할 수 있는 상품이 없습니다.' : '신청은 고객센터로 연락해 주십시오.', $view_url);

$claim_base = shop_claim_base($od, $claim_lines);
$claim_token = g5_get_form_token('shop_claim', $od['od_id']);
$claim_account = $kind === 'cancel' || $kind === 'return' ? shop_claim_needs_account($od) : false;

$g5['title'] = $kind === 'cancel' ? '주문 취소 신청' : '반품·교환 신청';
// 제목 위에 보인다.
$title_back = $view_url;
include_once('./_head.php');

include_once(get_theme_path('shop/claim.php'));

include_once('./_tail.php');
