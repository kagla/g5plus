<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

if (function_exists('shop_order_state_cancel')) shop_order_state_cancel('cancel_pending');

// 토스 공통 설정
require_once(G5_SHOP_PATH.'/toss/toss.inc.php');

if (empty($cancel_msg)) {
    alert('취소사유를 입력해 주세요.');
}

$toss = new TossPayments(
    $config['cf_toss_client_key'],
    $config['cf_toss_secret_key'],
    $config['cf_lg_mid']
);

$toss->setPaymentHeader();

$cancel_runtime = function_exists('shop_order_runtime') ? shop_order_runtime() : array('active'=>'');
$cancel_order_id = $cancel_runtime['active'] !== '' ? $cancel_runtime['active'] :
    (isset($od['od_id']) ? (string)$od['od_id'] : (isset($pp['pp_id']) ? (string)$pp['pp_id'] : (string)get_session('ss_order_id')));

// 관리자 주문서는 상품을 이미 취소한 뒤이므로 여기서 멈추지 않고, 이유를 돌려받아 주문 처리를 끝낸 다음 알린다.
$toss_cancel_return = defined('G5_TOSS_CANCEL_RETURN') && G5_TOSS_CANCEL_RETURN;

if (!$toss->getPaymentByOrderId($cancel_order_id)) {
    if ($toss_cancel_return) {
        $pg_res_cd = isset($toss->responseData['code']) ? $toss->responseData['code'] : '';
        $pg_res_msg = isset($toss->responseData['message']) ? $toss->responseData['message'] : '결제정보를 가져올 수 없습니다.';
        return;
    }
    alert('결제정보를 가져올 수 없습니다.');
}
// 주문 처리 자동취소는 이번 요청에서 승인한 paymentKey의 결제만 취소한다. (KVE-2026-3784)
if (defined('G5_SHOP_PG_AUTO_CANCEL') && (!isset($tno, $toss->responseData['paymentKey']) || !is_scalar($tno) ||
    (string)$tno === '' || (string)$toss->responseData['paymentKey'] !== (string)$tno)) shop_order_access_fail();
if ($cancel_runtime['active'] !== '') {
    $cancel_state = shop_order_state_row($cancel_order_id);
    if (!isset($toss->responseData['orderId'],$toss->responseData['paymentKey']) ||
        $toss->responseData['orderId'] !== $cancel_order_id || $toss->responseData['paymentKey'] !== $cancel_state['payment_key']) shop_order_access_fail();
}
if (isset($toss->responseData['status']) && $toss->responseData['status'] === 'CANCELED') {
    if (function_exists('shop_order_state_cancel')) shop_order_state_cancel('cancelled');
    return;
}
$toss->headers[] = 'Idempotency-Key: g5-cancel-'.hash('sha256', $cancel_order_id.$toss->responseData['paymentKey']);

$toss->setCancelData(array(
    'paymentKey' => $toss->responseData['paymentKey'],
    'cancelReason' => $cancel_msg,
));
if (!$toss->cancelPayment()) {
    $toss_fail_cd = isset($toss->responseData['code']) ? $toss->responseData['code'] : '';
    $toss_fail_msg = isset($toss->responseData['message']) ? $toss->responseData['message'] : '통신 결과를 확인할 수 없습니다.';
    $msg = '결제 취소에 실패하였습니다.\\n';
    if (isset($toss->responseData['message'])) {
        $msg .= '사유 : ' . $toss->responseData['message'] . '\\n';
    }
    if (isset($toss->responseData['code'])) {
        $msg .= '코드 : ' . $toss->responseData['code'];
    } else {
        // 답이 끊긴 것은 실패가 아니다. 이미 취소됐을 수 있다.
        $msg .= '통신 결과를 확인할 수 없습니다. 토스 상점관리자에서 취소됐는지 확인해 주십시오.';
    }
    // 답은 못 받았어도 토스에 취소된 것으로 남아 있으면 끝난 것이다.
    if (!$toss->getPaymentByOrderId($cancel_order_id) || !isset($toss->responseData['status'], $toss->responseData['paymentKey']) ||
        $toss->responseData['status'] !== 'CANCELED' || $toss->responseData['paymentKey'] !== $toss->cancelData['paymentKey']) {
        if ($toss_cancel_return) {
            $pg_res_cd = $toss_fail_cd;
            $pg_res_msg = $toss_fail_msg;
            return;
        }
        alert($msg);
    }
}
if (function_exists('shop_order_state_cancel')) shop_order_state_cancel('cancelled');
