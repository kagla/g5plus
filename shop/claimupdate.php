<?php
include_once('./_common.php');
require_once(G5_LIB_PATH.'/shop_claim.lib.php');
require_once(G5_LIB_PATH.'/shop_order_access.lib.php');

// 고객이 취소·반품·교환을 신청하거나, 송장 번호를 보내거나, 신청을 거둬들인다.
$od_id = isset($_POST['od_id']) && is_string($_POST['od_id']) ? safe_replace_regex($_POST['od_id'], 'od_id') : '';
$act = isset($_POST['act']) && is_string($_POST['act']) ? $_POST['act'] : '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !shop_claim_ready())
    alert('올바른 방법으로 이용해 주십시오.', G5_SHOP_URL);

$od = shop_claim_customer_order($od_id);
if (!$od)
    alert('조회하실 주문서가 없습니다.', G5_SHOP_URL);

$view_url = shop_claim_view_url($od);
$token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
if (!g5_check_form_token($act === 'request' ? 'shop_claim' : 'shop_claim_view', $od['od_id'], $token, 7200))
    alert('화면을 연 지 오래되었거나 이미 보낸 내용입니다. 다시 해 주십시오.', $view_url);

shop_order_state_lock('partial_refund', $od_id);
$od = shop_claim_order($od_id);

$photos = array();
try {
    if ($act === 'request') {
        $set = shop_claim_config();
        $type = isset($_POST['type']) && is_string($_POST['type']) ? $_POST['type'] : '';
        $types = shop_claim_types();
        if (!$set['use']) throw new ShopClaimStop('신청은 고객센터로 연락해 주십시오.');
        if (!isset($types[$type])) throw new ShopClaimStop('신청할 종류를 골라 주십시오.');

        $reasons = shop_claim_reasons($type);
        $reason = shop_claim_post('reason', 20);
        if (!isset($reasons[$reason])) throw new ShopClaimStop('이유를 골라 주십시오.');
        $fault = $reasons[$reason][1];

        $kind = $type === 'cancel' ? 'cancel' : 'return';
        $lines = shop_claim_lines($od);
        $chosen = isset($_POST['ct']) && is_array($_POST['ct']) ? $_POST['ct'] : array();
        $qtys = isset($_POST['qty']) && is_array($_POST['qty']) ? $_POST['qty'] : array();
        $tos = isset($_POST['to']) && is_array($_POST['to']) ? $_POST['to'] : array();
        $items = $need = array();

        foreach (array_unique(array_map('intval', $chosen)) as $ct_id) {
            $qty = isset($qtys[$ct_id]) ? (int)$qtys[$ct_id] : 1;
            if (!isset($lines[$ct_id]) || $lines[$ct_id]['kind'] !== $kind) throw new ShopClaimStop('신청할 수 없는 상품이 있습니다. 주문 상태를 다시 확인해 주십시오.');
            $ct = $lines[$ct_id];
            $name = stripslashes($ct['it_name']);
            if ($qty < 1 || $qty > $ct['left']) throw new ShopClaimStop($name.'은(는) '.$ct['left'].'개까지 신청할 수 있습니다.');
            if ($kind === 'return' && G5_TIME_YMD > ($fault ? $ct['fault_until'] : $ct['until']))
                throw new ShopClaimStop($name.'은(는) 신청 기간이 지났습니다.'.($fault ? '' : ' 불량이거나 다른 상품이 온 경우만 신청할 수 있습니다.'));

            $item = array('ct_id' => $ct_id, 'it_id' => $ct['it_id'], 'name' => $name, 'option' => $ct['ct_option'], 'price' => $ct['price'], 'qty' => $qty,
                'io_id' => $ct['io_id'], 'io_type' => (int)$ct['io_type'], 'to_id' => '', 'to_option' => '');
            if ($type === 'exchange') {
                // 옵션 번호에는 화면에서 보낼 수 없는 글자가 들어 있어 순서 대신 md5 로 고른다.
                $to = isset($tos[$ct_id]) && is_string($tos[$ct_id]) ? $tos[$ct_id] : '';
                $found = false;
                foreach (shop_claim_options($ct) as $io_id => $option) {
                    if (md5((string)$io_id) !== $to) continue;
                    $found = true;
                    $key = $ct['it_id'].chr(31).$io_id.chr(31).$ct['io_type'];
                    $need[$key] = (isset($need[$key]) ? $need[$key] : 0) + $qty;
                    if ($option['stock'] < $need[$key]) throw new ShopClaimStop($option['option'].'은(는) 품절되었거나 수량이 모자랍니다. 다른 옵션을 고르거나 반품으로 신청해 주십시오.');
                    $item['to_id'] = (string)$io_id;
                    $item['to_option'] = $option['option'];
                }
                if (!$found) throw new ShopClaimStop($name.'의 바꿀 옵션을 골라 주십시오.');
            }
            $items[] = $item;
        }
        if (!$items) throw new ShopClaimStop('상품을 골라 주십시오.');

        $bank = $account = $holder = '';
        if ($type !== 'exchange' && shop_claim_needs_account($od)) {
            $bank = shop_claim_post('bank', 50);
            $account = preg_replace('/[^0-9-]/', '', shop_claim_post('account', 50));
            $holder = shop_claim_post('holder', 50);
            if ($bank === '' || strlen(preg_replace('/\D/', '', $account)) < 6 || $holder === '') throw new ShopClaimStop('환불받을 은행, 계좌번호, 예금주를 모두 적어 주십시오.');
        }

        if ($type !== 'cancel') $photos = shop_claim_save_photos('photo');
        $values = array(
            'od_id' => $od_id, 'mb_id' => $od['mb_id'], 'cm_type' => $type, 'cm_status' => 'request',
            'cm_items' => json_encode($items, JSON_UNESCAPED_UNICODE), 'cm_reason' => $reason, 'cm_text' => shop_claim_post('text', 1000, true),
            'cm_photos' => $photos ? json_encode($photos) : '', 'cm_bank' => $bank, 'cm_bank_account' => $account, 'cm_bank_holder' => $holder,
            'cm_answer' => '', 'cm_base' => '', 'cm_undo' => '',
            'cm_history' => G5_TIME_YMDHIS.' '.($is_member ? $member['mb_id'] : '비회원').' '.$types[$type]." 신청\n",
            'cm_ip' => $_SERVER['REMOTE_ADDR'], 'cm_time' => G5_TIME_YMDHIS,
        );
        if (!sql_query(" insert into {$g5['g5_shop_claim_table']} set ".shop_claim_cart_set($values), false)) throw new ShopClaimStop('신청을 저장하지 못했습니다. 잠시 뒤 다시 해 주십시오.');
        $photos = array(); // 이제 저장한 신청의 사진이므로 지우지 않는다.
        run_event('shop_claim_requested', sql_insert_id(), $od);
        goto_url($view_url.'#claim');
    }

    $claim = shop_claim_get(isset($_POST['cm_id']) ? (int)$_POST['cm_id'] : 0);
    if (!$claim || (string)$claim['od_id'] !== (string)$od_id) throw new ShopClaimStop('신청 내역이 없습니다.');

    if ($act === 'withdraw') {
        if ($claim['cm_status'] !== 'request' && !($claim['cm_status'] === 'approve' && $claim['cm_invoice'] === ''))
            throw new ShopClaimStop('이미 처리하고 있어 거둬들일 수 없습니다. 고객센터로 연락해 주십시오.');
        shop_claim_save($claim['cm_id'], array('cm_status' => 'withdraw', 'cm_end_time' => G5_TIME_YMDHIS), '고객이 거둬들임');
    } elseif ($act === 'invoice') {
        $company = shop_claim_post('company', 50);
        $invoice = preg_replace('/[^0-9A-Za-z-]/', '', shop_claim_post('invoice', 50));
        if ($claim['cm_status'] !== 'approve') throw new ShopClaimStop('지금은 송장 번호를 보낼 수 없습니다.');
        if ($company === '' || $invoice === '') throw new ShopClaimStop('택배사와 송장 번호를 적어 주십시오.');
        shop_claim_save($claim['cm_id'], array('cm_company' => $company, 'cm_invoice' => $invoice, 'cm_invoice_time' => G5_TIME_YMDHIS), '고객 송장 '.$company.' '.$invoice);
    } else {
        throw new ShopClaimStop('올바른 방법으로 이용해 주십시오.');
    }
} catch (ShopClaimStop $e) {
    shop_claim_delete_photos($photos);
    alert($e->getMessage(), $act === 'request' ? '' : $view_url);
}

goto_url($view_url.'#claim');
