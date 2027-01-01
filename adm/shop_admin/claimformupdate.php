<?php
$sub_menu = '400430';
include_once('./_common.php');
require_once(G5_LIB_PATH.'/shop_claim.lib.php');
require_once(G5_LIB_PATH.'/shop_order_access.lib.php');

auth_check_menu($auth, $sub_menu, 'w');

check_admin_token();

// 취소·반품·교환 신청을 처리한다. 환불은 관리자가 확인 단추를 눌렀을 때만 한다.
$cm_id = isset($_POST['cm_id']) ? (int)$_POST['cm_id'] : 0;
$act = isset($_POST['act']) && is_string($_POST['act']) ? $_POST['act'] : '';
$back = './claimform.php?cm_id='.$cm_id;

$claim = shop_claim_ready() ? shop_claim_get($cm_id) : null;
if (!$claim) alert('신청 내역이 없습니다.', './claimlist.php');

// 같은 주문을 동시에 처리하지 못하게 하고, 잠근 뒤의 내용으로 다시 확인한다.
shop_order_state_lock('partial_refund', $claim['od_id']);
$claim = shop_claim_get($cm_id);
$od = shop_claim_order($claim['od_id']);
$type = $claim['cm_type'];
$status = $claim['cm_status'];

// 다른 창이나 다른 관리자가 먼저 처리했으면 지금 상태를 다시 보여 준다.
if (!isset($_POST['was']) || $_POST['was'] !== $status)
    alert('그 사이에 신청 상태가 바뀌었습니다. 다시 확인해 주십시오.', $back);

$allow = array(
    'request' => $type === 'cancel' ? array('refund', 'reject', 'sent', 'close') : array('approve', 'reject', 'close'),
    'approve' => array('receive', 'close'),
    'receive' => $type === 'exchange' ? array('ship', 'toreturn', 'reject', 'close') : array('refund', 'reject', 'close'),
    'check'   => array('paid', 'retry', 'manual'),
);
if (!isset($allow[$status]) || !in_array($act, $allow[$status], true) || !$od)
    alert('지금은 할 수 없는 처리입니다.', $back);

// 환불됐는지 모르는 다른 신청이 있으면, 그 신청을 되돌릴 수 있도록 주문을 바꾸지 않는다.
if (in_array($act, array('refund', 'ship'), true) && ($checking = shop_claim_checking($claim['od_id'], $cm_id)))
    alert(shop_claim_checking_text($checking), $back);

$rows = shop_claim_check_items($claim);
if (!$rows && in_array($act, array('approve', 'receive', 'refund', 'ship', 'toreturn'), true))
    alert('신청한 상품이 주문에 없거나 상태가 바뀌었습니다. 주문서를 확인해 주십시오.', $back);

$claim_pg = null; // PG 에 보낼 환불. 아래에서 처리한다.
$claim_held = ''; // 보류한 뒤 주문이 바뀌어 자동으로 처리하지 않은 까닭
try {
    switch ($act) {
        case 'approve':
            $set = shop_claim_config();
            if ($set['address'] === '') throw new ShopClaimStop('신청 설정에서 반품 받을 주소를 먼저 적어 주십시오.');
            shop_claim_save($cm_id, array('cm_status' => 'approve', 'cm_address' => $set['address'], 'cm_ok_time' => G5_TIME_YMDHIS), '승인');
            break;

        case 'receive':
            shop_claim_save($cm_id, array('cm_status' => 'receive', 'cm_got_time' => G5_TIME_YMDHIS), '물건 받음');
            break;

        case 'reject':
            $why = shop_claim_post('why', 1000, true);
            if ($why === '') throw new ShopClaimStop('거절하는 이유를 적어 주십시오.');
            shop_claim_save($cm_id, array('cm_status' => 'reject', 'cm_answer' => $why, 'cm_out_invoice' => shop_claim_post('back_invoice', 50), 'cm_end_time' => G5_TIME_YMDHIS), '거절');
            break;

        case 'sent':
            shop_claim_save($cm_id, array('cm_status' => 'reject', 'cm_answer' => '이미 상품을 보냈습니다. 받으신 뒤 반품으로 신청해 주세요.', 'cm_end_time' => G5_TIME_YMDHIS), '이미 보내서 거절');
            break;

        case 'close':
            $why = $status === 'approve' && $rows ? '승인 뒤 물건이 오지 않아 신청을 닫았습니다. 다시 신청하시려면 고객센터로 연락해 주세요.' : '주문이 바뀌어 신청을 닫았습니다. 궁금한 점은 고객센터로 연락해 주세요.';
            shop_claim_save($cm_id, array('cm_status' => 'close', 'cm_answer' => $why, 'cm_end_time' => G5_TIME_YMDHIS), '닫음');
            break;

        case 'toreturn':
            $short = shop_claim_short($claim, $rows);
            if (!$short) throw new ShopClaimStop('재고가 있어 교환품을 보낼 수 있습니다.');
            $items = $claim['cm_items'];
            foreach ($items as $i => $item) $items[$i]['to_id'] = $items[$i]['to_option'] = '';
            shop_claim_save($cm_id, array('cm_type' => 'return', 'cm_items' => $items, 'cm_soldout' => implode(', ', $short).' 품절'), '품절되어 환불로 바꿈');
            break;

        case 'ship':
            $company = shop_claim_post('company', 50);
            $invoice = shop_claim_post('invoice', 50);
            if ($company === '' || $invoice === '') throw new ShopClaimStop('택배사와 새 송장 번호를 적어 주십시오.');
            if (shop_claim_short($claim, $rows)) throw new ShopClaimStop('바꿔 줄 상품의 재고가 모자랍니다.');
            shop_claim_ship($claim, $rows, !empty($_POST['restock']), $company, $invoice);
            break;

        case 'paid':
            if (shop_claim_is_changed($claim)) {
                $claim_held = '환불된 것을 확인했지만';
                break;
            }
            shop_claim_finish($claim, '환불된 것을 확인하고 끝냄');
            break;

        case 'retry':
            if (shop_claim_is_changed($claim)) {
                $claim_held = '환불되지 않은 것을 확인했지만';
                break;
            }
            shop_claim_undo($claim);
            shop_claim_save($cm_id, array('cm_status' => $type === 'cancel' ? 'request' : 'receive', 'cm_undo' => '', 'cm_answer' => ''), '환불되지 않은 것을 확인함');
            break;

        case 'manual':
            // 보류한 뒤 주문이 바뀐 신청을 주문은 그대로 두고 닫는다. 되돌릴 때 쓰던 기록(cm_undo)은 견주어 볼 수 있게 남긴다.
            if (!shop_claim_is_changed($claim)) throw new ShopClaimStop('주문이 그대로라 직접 맞추지 않아도 됩니다. 환불됐는지 확인하고 단추를 눌러 주십시오.');
            shop_claim_save($cm_id, array('cm_status' => 'close', 'cm_answer' => '판매자가 주문서에서 직접 처리합니다. 궁금한 점은 고객센터로 연락해 주세요.', 'cm_end_time' => G5_TIME_YMDHIS), '주문을 바꾸지 않고 닫음. 주문서에서 직접 맞추기로 함');
            break;

        case 'refund':
            $fee = $type === 'return' ? (int)preg_replace('/\D/', '', substr(shop_claim_post('fee', 20), 0, 10)) : 0;
            $calc = shop_claim_calc($od, $type, $claim['cm_items'], shop_claim_is_fault($claim), $fee);
            if (!isset($_POST['max'], $_POST['refund_before']) || (string)$_POST['max'] !== (string)$calc['max'] || (string)$_POST['refund_before'] !== (string)(int)$od['od_refund_price'])
                throw new ShopClaimStop('그 사이에 주문 금액이 바뀌었습니다. 환불할 금액을 다시 확인해 주십시오.');
            if ($fee > $calc['max']) throw new ShopClaimStop('뺄 배송비가 환불할 금액보다 큽니다.');
            $mode = shop_claim_refund_mode($od, $calc);
            if ($mode === 'wait') throw new ShopClaimStop('계좌이체로 결제한 주문은 결제한 다음 날부터 일부 금액을 환불할 수 있습니다.');

            $undo = shop_claim_apply($claim, $od, $rows, $calc, $type === 'cancel' || !empty($_POST['restock']));
            // 여기에서 멈추더라도 환불했는지 확인할 수 있도록 먼저 확인 상태로 저장한다.
            shop_claim_save($cm_id, array('cm_status' => 'check', 'cm_undo' => $undo, 'cm_answer' => ''), number_format($calc['refund']).'원 환불 시작 ('.($mode === 'full' ? '결제 전체 취소' : ($mode === 'part' ? '결제 일부 취소' : ($mode === 'none' ? '돌려줄 결제 금액 없음' : '직접 보냄'))).')');
            $claim = shop_claim_get($cm_id);
            if ($mode === 'full' || $mode === 'part') $claim_pg = $mode;
            else shop_claim_finish($claim, number_format($calc['refund']).'원 환불함');
            break;
    }
} catch (ShopClaimStop $e) {
    alert($e->getMessage(), $back);
}

if ($claim_held !== '') {
    shop_claim_save($cm_id, array(), $claim_held.' 보류한 뒤 주문이 바뀌어 자동으로 처리하지 않음');
    alert('이 신청을 보류한 뒤 주문이 바뀌어 자동으로 처리하지 않았습니다. 주문은 그대로입니다.\\n\\n결제사 취소 내역과 주문서를 견주어 직접 맞춰 주십시오.', $back);
}

if ($claim_pg) {
    // 결제사별 취소 코드는 실패하면 alert() 로 끝나므로, 그 직전에 가로채 주문을 되돌리거나 확인 상태로 남긴다.
    $claim_catch = function ($msg = '') { throw new ShopClaimStop((string)$msg); };
    add_event('alert', $claim_catch, 1, 4);
    add_event('alert_close', $claim_catch, 1, 2);

    $claim_error = '';
    $calc = $claim['cm_undo']['calc'];
    $od_id = $claim['od_id'];
    $od = shop_claim_order($od_id);
    $mod_memo = $type === 'cancel' ? '고객 취소 신청' : '고객 반품 신청';
    $tax_mny = $calc['tax'];
    $free_mny = $calc['free'];

    try {
        if ($claim_pg === 'part') {
            $claim_file = G5_SHOP_PATH.'/'.preg_replace('/[^a-z0-9]/', '', strtolower($od['od_pg'])).'/orderpartcancel.inc.php';
            if (!is_file($claim_file)) throw new ShopClaimStop('이 결제사의 환불 기능이 없습니다.');
            include $claim_file;
            $claim_check = shop_claim_order($od_id);
            if ((int)$claim_check['od_refund_price'] === (int)$claim['cm_undo']['refund_before'])
                throw new ShopClaimStop('결제사에서 환불한 금액을 확인하지 못했습니다.');
        } else {
            $pg_res_cd = $pg_res_msg = '';
            $inicis_pro_cancel_preprocessed = false;
            if ($od['od_pg'] === 'inicis') {
                include_once(G5_SHOP_PATH.'/settle_inicis.inc.php');
                include_once(G5_SHOP_PATH.'/inicis/pro/inicis_pro.lib.php');
                $claim_args = array('paymethod' => get_type_inicis_paymethod($od['od_settle_case']), 'tid' => $od['od_tno'], 'audit_oid' => $od['od_id'], 'audit_source' => 'admin', 'msg' => $mod_memo);
                $claim_tables = inicis_pro_audit_tables();
                $claim_pro = sql_fetch(" select * from `{$claim_tables['summary']}` where ip_oid = '".sql_real_escape_string($od['od_id'])."' and ip_tid = '".sql_real_escape_string($od['od_tno'])."' ", false);
                if (!empty($claim_pro['ip_id'])) {
                    $claim_env = !empty($claim_pro['ip_environment']) ? $claim_pro['ip_environment'] : inicis_pro_environment();
                    $claim_args['mid'] = $claim_pro['ip_mid'];
                    $claim_args['url'] = $claim_env === 'test' ? 'https://stginiapi.inicis.com/api/v1/refund' : 'https://iniapi.inicis.com/api/v1/refund';
                }
                $result = json_decode(inicis_tid_cancel($claim_args), true);
                if (!isset($result['resultCode']) || $result['resultCode'] !== '00') {
                    $pg_res_cd = isset($result['resultCode']) ? $result['resultCode'] : 'COMMUNICATION_FAILED';
                    $pg_res_msg = isset($result['resultMsg']) ? $result['resultMsg'] : '응답 없음';
                }
            } else {
                include G5_ADMIN_PATH.'/shop_admin/orderpgcancel.inc.php';
            }
            // 오류 번호 없이 글만 있으면 답을 받지 못한 것이다.
            if ((string)$pg_res_cd !== '' || (string)$pg_res_msg !== '')
                throw new ShopClaimStop(trim($pg_res_cd.' '.$pg_res_msg).((string)$pg_res_cd === '' ? ' 통신 결과를 확인할 수 없습니다.' : ''));
        }
    } catch (ShopClaimStop $e) {
        $claim_error = trim(preg_replace('/\s+/u', ' ', str_replace('\\n', ' ', strip_tags($e->getMessage()))));
        if ($claim_error === '') $claim_error = '통신 결과를 확인할 수 없습니다.';
    }
    delete_event('alert', $claim_catch, 1);
    delete_event('alert_close', $claim_catch, 1);

    if ($claim_error === '') {
        shop_claim_finish($claim, number_format($calc['refund']).'원 환불함');
    } elseif (shop_claim_is_unconfirmed($claim_error)) {
        shop_claim_save($cm_id, array('cm_answer' => $claim_error), '환불 결과를 확인하지 못함: '.$claim_error);
    } else {
        shop_claim_undo($claim);
        shop_claim_save($cm_id, array('cm_status' => $status, 'cm_undo' => '', 'cm_answer' => ''), '환불 실패: '.$claim_error);
        alert('환불하지 못했습니다. 주문은 그대로입니다.\\n\\n'.$claim_error, $back);
    }
}

goto_url($back);
