<?php
if (!defined('_GNUBOARD_')) exit;

// 고객의 취소·반품·교환 신청
//
// 진행 순서 (cm_status)
//   취소 cancel   : request -> done
//   반품 return   : request -> approve -> receive -> done
//   교환 exchange : request -> approve -> receive -> done
//   check    : 환불을 요청했지만 PG의 답을 받지 못했거나 도중에 멈춘 상태. 관리자가 확인해야 끝난다.
//              되돌릴 때 주문 상품을 환불 전으로 돌려놓으므로, 끝날 때까지 같은 주문의 상품과 금액을 바꾸지 않는다.
//   reject   : 판매자가 거절, withdraw : 고객이 거둬들임, close : 닫음
//
// 주문 상품(cart)은 신청만으로는 바꾸지 않는다. 환불하거나 교환품을 보낼 때 한 번에 바꾼다.

// 단순 변심이 아닌 불량·오배송은 받은 날부터 3개월까지 신청할 수 있다. (전자상거래법 제17조 제3항)
define('SHOP_CLAIM_FAULT_MONTHS', 3);
// 승인하고 이만큼 지나도 물건이 오지 않으면 할 일에 다시 보여 준다.
define('SHOP_CLAIM_LATE_DAYS', 10);

class ShopClaimStop extends Exception {}

function shop_claim_types()
{
    return array('cancel' => '취소', 'return' => '반품', 'exchange' => '교환');
}

// 이유 => (문구, 판매자 잘못인지)
function shop_claim_reasons($type)
{
    if ($type === 'cancel') {
        return array(
            'mind'  => array('마음이 바뀌었어요', false),
            'wrong' => array('주문을 잘못했어요', false),
            'slow'  => array('배송이 늦어요', false),
        );
    }
    return array(
        'mind'   => array('마음이 바뀌었어요', false),
        'size'   => array('사이즈나 색상이 안 맞아요', false),
        'broken' => array('상품이 불량이에요', true),
        'other'  => array('다른 상품이 왔어요', true),
    );
}

function shop_claim_reason_text($claim)
{
    $all = shop_claim_reasons('return') + shop_claim_reasons('cancel');
    return isset($all[$claim['cm_reason']]) ? $all[$claim['cm_reason']][0] : '';
}

// 배송비를 판매자가 내는 신청인지
function shop_claim_is_fault($claim)
{
    $all = shop_claim_reasons('return') + shop_claim_reasons('cancel');
    return $claim['cm_soldout'] !== '' || !empty($all[$claim['cm_reason']][1]);
}

function shop_claim_steps($type)
{
    $end = array('cancel' => '환불 완료', 'return' => '환불 완료', 'exchange' => '교환품 발송');
    return $type === 'cancel' ? array('request' => '신청', 'done' => $end[$type])
        : array('request' => '신청', 'approve' => '승인', 'receive' => '물건 받음', 'done' => $end[$type]);
}

// DB 업그레이드 전이면 테이블이 없다. 그때는 기능을 모두 숨긴다.
function shop_claim_ready()
{
    global $g5;
    static $ready = null;
    if ($ready === null) $ready = (bool)sql_query(" select cm_id from {$g5['g5_shop_claim_table']} limit 0 ", false);
    return $ready;
}

function shop_claim_config()
{
    global $config;
    $value = function ($name, $default) use ($config) {
        return isset($config['shop_claim_'.$name]) ? $config['shop_claim_'.$name] : $default;
    };
    return array(
        'use'          => (int)$value('use', 1),
        'days'         => max(7, (int)$value('days', 7)),
        'return_fee'   => max(0, (int)$value('return_fee', 3000)),
        'exchange_fee' => max(0, (int)$value('exchange_fee', 6000)),
        'address'      => trim((string)$value('address', '')),
    );
}

function shop_claim_h($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// 보낸 값을 한 줄(또는 여러 줄) 글로 받는다. common.php 에서 붙인 역슬래시는 뗀다.
function shop_claim_post($name, $length, $lines = false)
{
    $value = isset($_POST[$name]) && is_string($_POST[$name]) ? stripslashes($_POST[$name]) : '';
    $value = preg_replace($lines ? '/[\x00-\x08\x0B-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/', '', str_replace("\r\n", "\n", $value));
    return trim(mb_substr((string)$value, 0, $length, 'UTF-8'));
}

function shop_claim_row($row)
{
    if (!$row || empty($row['cm_id'])) return null;
    foreach (array('cm_items', 'cm_photos', 'cm_base', 'cm_undo') as $field) {
        $row[$field] = json_decode($row[$field], true);
        if (!is_array($row[$field])) $row[$field] = array();
    }
    return $row;
}

function shop_claim_get($cm_id)
{
    global $g5;
    return shop_claim_row(sql_fetch(" select * from {$g5['g5_shop_claim_table']} where cm_id = '".(int)$cm_id."' "));
}

function shop_claim_list($od_id)
{
    global $g5;
    $list = array();
    if (!shop_claim_ready()) return $list;
    $result = sql_query(" select * from {$g5['g5_shop_claim_table']} where od_id = '".sql_real_escape_string($od_id)."' order by cm_id desc ");
    while ($row = sql_fetch_array($result)) $list[] = shop_claim_row($row);
    return $list;
}

/**
 * 고객이 주문 상세에서 보는 취소·반품·교환·품절 이력. 오래된 것부터 array(시각, 제목, 설명)
 * 저장된 기록에는 처리한 관리자 아이디와 IP, 결제사의 답도 있으므로 필요한 것만 골라 쓴다.
 */
function shop_claim_timeline($od, $claims)
{
    global $g5;

    $rows = array();
    $by_customer = preg_match('/주문자 본인 직접 취소 - (\d{4}-\d\d-\d\d \d\d:\d\d:\d\d) \(취소이유 : ([^\n]*)\)/u', (string)$od['od_shop_memo'], $m);
    if ($by_customer) $rows[] = array($m[1], '고객이 주문을 취소함', $m[2]);

    $types = shop_claim_types();
    $refunded = array();
    foreach ($claims as $claim) {
        $type = $types[$claim['cm_type']];
        $names = array();
        foreach ($claim['cm_items'] as $item) $names[] = $item['name'].' '.(int)$item['qty'].'개';
        $rows[] = array($claim['cm_time'], $type.' 신청', implode(', ', $names));
        if ($claim['cm_ok_time']) $rows[] = array($claim['cm_ok_time'], $type.' 승인', '');
        if ($claim['cm_invoice_time']) $rows[] = array($claim['cm_invoice_time'], '고객이 물건을 보냄', trim($claim['cm_company'].' '.$claim['cm_invoice']));
        if ($claim['cm_got_time']) $rows[] = array($claim['cm_got_time'], '판매자가 물건을 받음', '');
        if (!$claim['cm_end_time']) continue;
        if ($claim['cm_status'] === 'done' && $claim['cm_type'] === 'exchange') $rows[] = array($claim['cm_end_time'], '교환품을 보냄', trim($claim['cm_out_company'].' '.$claim['cm_out_invoice']));
        elseif ($claim['cm_status'] === 'done') {
            $rows[] = array($claim['cm_end_time'], $type.' 처리, '.number_format($claim['cm_refund']).'원 환불', $claim['cm_fee'] ? '반품 배송비 '.number_format($claim['cm_fee']).'원을 뺌' : '');
            $refunded[$claim['cm_end_time']] = true;
        }
        elseif ($claim['cm_status'] === 'withdraw') $rows[] = array($claim['cm_end_time'], '고객이 '.$type.' 신청을 거둬들임', '');
        else $rows[] = array($claim['cm_end_time'], $claim['cm_status'] === 'reject' ? $type.' 신청을 받지 못함' : $type.' 신청을 닫음', $claim['cm_answer']);
    }

    $result = sql_query(" select it_name, ct_option, ct_qty, ct_status, ct_history, io_type, io_id from {$g5['g5_shop_cart_table']}
                           where od_id = '".sql_real_escape_string($od['od_id'])."' and ct_status in ('취소', '반품', '품절') order by ct_id ");
    while ($ct = sql_fetch_array($result)) {
        $time = '';
        foreach (explode("\n", $ct['ct_history']) as $line) {
            $part = explode('|', $line);
            if ($part[0] === $ct['ct_status'] && isset($part[2]) && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $part[2])) $time = $part[2];
        }
        if ($time === '' ? $by_customer : isset($refunded[$time])) continue; // 위에서 이미 적은 것
        $option = $ct['ct_option'] !== '' && $ct['ct_option'] !== $ct['it_name'] ? ' ('.ltrim(get_cart_option_label($ct['io_type'], $ct['io_id']).' '.$ct['ct_option']).')' : '';
        $rows[] = array($time, $ct['ct_status'].' 처리', $ct['it_name'].$option.' '.(int)$ct['ct_qty'].'개');
    }

    usort($rows, function ($a, $b) { return strcmp($a[0], $b[0]); }); // 시각이 같으면 넣은 순서대로
    return $rows;
}

function shop_claim_is_open($claim)
{
    return in_array($claim['cm_status'], array('request', 'approve', 'receive', 'check'), true);
}

// 환불됐는지 아직 확인하지 못한 신청. 없으면 null
function shop_claim_checking($od_id, $except = 0)
{
    global $g5;
    if (!shop_claim_ready()) return null;
    return shop_claim_row(sql_fetch(" select * from {$g5['g5_shop_claim_table']}
                                       where od_id = '".sql_real_escape_string($od_id)."' and cm_status = 'check' and cm_id <> '".(int)$except."' order by cm_id limit 1 "));
}

function shop_claim_checking_text($claim)
{
    $types = shop_claim_types();
    return $types[$claim['cm_type']].' 신청 '.$claim['cm_id'].'번의 환불 결과를 아직 확인하지 못했습니다. 그 신청을 먼저 확인해야 이 주문을 바꿀 수 있습니다.';
}

// 주문의 상품이나 금액을 바꾸기 전에 부른다. 주문을 잠근 뒤 환불을 확인하는 중인지 보고, 바꿀 수 없으면 그 이유를 돌려준다.
function shop_claim_lock_order($od_id, $stop = true)
{
    require_once(G5_LIB_PATH.'/shop_order_access.lib.php');
    if (!shop_order_state_lock('partial_refund', $od_id, $stop)) return '다른 창에서 이 주문을 처리하고 있습니다. 잠시 뒤 다시 해 주십시오.';
    $claim = shop_claim_checking($od_id);
    return $claim ? shop_claim_checking_text($claim) : '';
}

// 신청을 저장한다. 배열은 JSON 으로 바꾸고 null 은 비운다. $log 는 처리 기록에 한 줄 더한다.
function shop_claim_save($cm_id, $values, $log = '')
{
    global $g5, $member;

    $set = array();
    foreach ($values as $name => $value) {
        if (is_array($value)) {
            $value = $value ? json_encode($value, JSON_UNESCAPED_UNICODE) : '';
            if ($value === false) throw new ShopClaimStop('신청 내용을 저장할 수 없습니다.');
        }
        $set[] = "`$name` = ".($value === null ? 'null' : "'".sql_real_escape_string((string)$value)."'");
    }
    if ($log !== '') {
        $who = !empty($member['mb_id']) ? $member['mb_id'] : '비회원';
        $set[] = "cm_history = concat(cm_history, '".sql_real_escape_string(G5_TIME_YMDHIS.' '.$who.' '.$log."\n")."')";
    }
    if (!sql_query(" update {$g5['g5_shop_claim_table']} set ".implode(', ', $set)." where cm_id = '".(int)$cm_id."' ", false))
        throw new ShopClaimStop('신청을 저장하지 못했습니다. 잠시 뒤 다시 해 주십시오.');
}

// 승인한 뒤 물건이 오지 않은 날수. 아직 기다릴 만하면 0
function shop_claim_late_days($claim)
{
    if ($claim['cm_status'] !== 'approve') return 0;
    $from = $claim['cm_invoice_time'] ? $claim['cm_invoice_time'] : $claim['cm_ok_time'];
    $days = $from ? (int)floor((strtotime(G5_TIME_YMD) - strtotime(substr($from, 0, 10))) / 86400) : 0;
    return $days >= SHOP_CLAIM_LATE_DAYS ? $days : 0;
}

// 관리자 목록의 묶음 조건
function shop_claim_tab_sql($tab)
{
    $late = date('Y-m-d 23:59:59', strtotime(G5_TIME_YMD.' -'.SHOP_CLAIM_LATE_DAYS.' days'));
    switch ($tab) {
        case 'coming': return " cm_status = 'approve' ";
        case 'end':    return " cm_status in ('done', 'reject', 'withdraw', 'close') ";
        case 'all':    return " 1 ";
        default:       return " (cm_status in ('request', 'receive', 'check') or (cm_status = 'approve' and ifnull(cm_invoice_time, cm_ok_time) <= '$late')) ";
    }
}

function shop_claim_count($tab)
{
    global $g5;
    if (!shop_claim_ready()) return 0;
    $row = sql_fetch(" select count(*) as cnt from {$g5['g5_shop_claim_table']} where ".shop_claim_tab_sql($tab));
    return (int)$row['cnt'];
}

// 상태를 보여 줄 글과 색 (new 새 신청, wait 기다림, warn 확인, good 끝남, stop 거절, off 닫힘)
function shop_claim_label($claim)
{
    $late = shop_claim_late_days($claim);
    switch ($claim['cm_status']) {
        case 'request':  return array('새 신청', 'new');
        case 'approve':  return $late ? array($late.'일째 안 옴', 'warn') : array($claim['cm_invoice'] !== '' ? '오는 중' : '보내기 기다림', 'wait');
        case 'receive':  return array('물건 받음', 'warn');
        case 'check':    return array('환불 확인 필요', 'stop');
        case 'done':     return array($claim['cm_type'] === 'exchange' ? '교환품 발송' : '환불 완료', 'good');
        case 'reject':   return array('거절', 'stop');
        case 'withdraw': return array('거둬들임', 'off');
        default:         return array('닫음', 'off');
    }
}

function shop_claim_unit_price($ct)
{
    return $ct['io_type'] ? (int)$ct['io_price'] : (int)$ct['ct_price'] + (int)$ct['io_price'];
}

// 주문의 상품을 신청할 수 있는 수량과 함께 돌려준다.
// kind  : cancel(보내기 전) / return(보낸 뒤) / ''(신청할 수 없는 상태)
// left  : 아직 신청하지 않은 수량
// until : 마음이 바뀌어 돌려줄 수 있는 마지막 날, fault_until : 불량·오배송으로 돌려줄 수 있는 마지막 날
// known : 받은 날을 아는지
function shop_claim_lines($od, $except = 0)
{
    global $g5;

    $used = array();
    foreach (shop_claim_list($od['od_id']) as $claim) {
        if (!shop_claim_is_open($claim) || (int)$claim['cm_id'] === (int)$except) continue;
        foreach ($claim['cm_items'] as $item) {
            if (!isset($used[$item['ct_id']])) $used[$item['ct_id']] = 0;
            $used[$item['ct_id']] += (int)$item['qty'];
        }
    }

    $set = shop_claim_config();
    $lines = array();
    $result = sql_query(" select * from {$g5['g5_shop_cart_table']} where od_id = '{$od['od_id']}' order by it_id, io_type, ct_id ");
    while ($ct = sql_fetch_array($result)) {
        $ct['price'] = shop_claim_unit_price($ct);
        $ct['kind'] = in_array($ct['ct_status'], array('입금', '준비'), true) ? 'cancel' : (in_array($ct['ct_status'], array('배송', '완료'), true) ? 'return' : '');
        $ct['left'] = $ct['kind'] === '' ? 0 : max(0, (int)$ct['ct_qty'] - (isset($used[$ct['ct_id']]) ? $used[$ct['ct_id']] : 0));
        $ct['used'] = isset($used[$ct['ct_id']]) ? $used[$ct['ct_id']] : 0;
        $ct['until'] = $ct['fault_until'] = '';
        $ct['known'] = $ct['ct_status'] === '완료' && !empty($ct['ct_complete_time']) && substr($ct['ct_complete_time'], 0, 4) !== '0000';
        if ($ct['kind'] === 'return') {
            if ($ct['known']) {
                $from = strtotime(substr($ct['ct_complete_time'], 0, 10));
                $ct['until'] = date('Y-m-d', strtotime('+'.$set['days'].' days', $from));
                $ct['fault_until'] = date('Y-m-d', strtotime('+'.SHOP_CLAIM_FAULT_MONTHS.' months', $from));
            } else {
                // 받은 날을 모르면 보낸 날(없으면 주문한 날)에서 한 달을 더 기다려 준다.
                $sent = substr($od['od_invoice_time'], 0, 4) > '0000' ? $od['od_invoice_time'] : $od['od_time'];
                $from = strtotime(substr($sent, 0, 10));
                $ct['until'] = date('Y-m-d', strtotime('+30 days', $from));
                $ct['fault_until'] = date('Y-m-d', strtotime('+'.(SHOP_CLAIM_FAULT_MONTHS + 1).' months', $from));
            }
            if (G5_TIME_YMD > max($ct['until'], $ct['fault_until'])) $ct['left'] = 0;
        }
        $lines[(int)$ct['ct_id']] = $ct;
    }

    return $lines;
}

// 지금 신청 단추를 보여 줄 종류. 받지 않으면 빈 배열
function shop_claim_available($od, $lines = null)
{
    $set = shop_claim_config();
    if (!$set['use'] || !shop_claim_ready()) return array();
    $kinds = array();
    foreach ($lines === null ? shop_claim_lines($od) : $lines as $line) {
        if ($line['left'] > 0) $kinds[$line['kind']] = true;
    }
    return $kinds;
}

// 바꿀 수 있는 옵션. 값이 같은 옵션만 바꿀 수 있다. 상품이 지워졌으면 빈 배열
// 판매 중지(it_use=0) 상품도 재고가 있으면 교환을 받는다. 교환까지 막으려면 품절(it_soldout)로 표시한다.
// 돌려주는 값: io_id => (option 이름, stock 살 수 있는 수량, same 지금 옵션인지)
function shop_claim_options($ct)
{
    global $g5;

    $it = sql_fetch(" select it_id, it_name, it_option_subject, it_use, it_soldout, it_stock_qty from {$g5['g5_shop_item_table']} where it_id = '".sql_real_escape_string($ct['it_id'])."' ");
    if (!$it || empty($it['it_id'])) return array();

    $options = array();
    if ((string)$ct['io_id'] === '') {
        $options[''] = array('option' => $ct['ct_option'], 'stock' => $it['it_soldout'] ? 0 : max(0, get_it_stock_qty($ct['it_id'])), 'same' => true);
        return $options;
    }

    $subjects = explode(',', $it['it_option_subject']);
    $result = sql_query(" select io_id, io_price from {$g5['g5_shop_item_option_table']}
                           where it_id = '".sql_real_escape_string($ct['it_id'])."' and io_type = '".(int)$ct['io_type']."' and io_use = '1'
                             and io_price = '".(int)$ct['io_price']."' order by io_no ");
    while ($row = sql_fetch_array($result)) {
        $same = (string)$row['io_id'] === (string)$ct['io_id'];
        if ($ct['io_type'] && !$same) continue; // 추가 상품은 같은 것으로만 바꾼다.
        $names = array();
        foreach (explode(chr(30), $row['io_id']) as $i => $value) {
            $names[] = (isset($subjects[$i]) && trim($subjects[$i]) !== '' ? trim($subjects[$i]).':' : '').$value;
        }
        $options[$row['io_id']] = array(
            'option' => $same ? $ct['ct_option'] : implode(' / ', $names),
            'stock'  => $it['it_soldout'] ? 0 : max(0, get_option_stock_qty(sql_real_escape_string($ct['it_id']), sql_real_escape_string($row['io_id']), (int)$ct['io_type'])),
            'same'   => $same,
        );
    }
    uasort($options, function ($a, $b) { return (int)$b['same'] - (int)$a['same']; });
    return $options;
}

// 할인을 나누는 기준. 먼저 끝난 환불이 있으면 그때의 기준을 이어서 쓴다.
function shop_claim_base($od, $lines)
{
    foreach (shop_claim_list($od['od_id']) as $claim) {
        if ($claim['cm_status'] === 'done' && !empty($claim['cm_base'])) return $claim['cm_base'];
    }
    $goods = 0;
    foreach ($lines as $ct) {
        if (in_array($ct['ct_status'], array('주문', '입금', '준비', '배송', '완료'), true))
            $goods += $ct['price'] * (int)$ct['ct_qty'] - (int)$ct['cp_price'];
    }
    return array(
        'goods'  => $goods,
        'coupon' => (int)$od['od_coupon'],
        'send'   => max(0, (int)$od['od_send_cost'] + (int)$od['od_send_cost2'] - (int)$od['od_send_coupon']),
    );
}

/**
 * 환불할 금액을 계산한다.
 *
 * 상품 쿠폰과 주문 쿠폰은 돌려주는 상품의 몫만큼 빼고, 실제로 낸 돈보다 많이 돌려주지 않는다.
 * 카드·현금으로 낸 돈을 먼저 돌려주고 모자라는 만큼만 포인트로 돌려준다.
 * 처음에 낸 배송비는 주문을 모두 되돌리면서 고객 사정이 아닐 때(보내기 전 취소, 불량·오배송)만 돌려준다.
 *
 * $items : (ct_id, qty) 목록, $fee : 뺄 배송비. null 이면 설정대로 정한다.
 */
function shop_claim_calc($od, $type, $items, $fault, $fee = null)
{
    $lines = shop_claim_lines($od);
    $base = shop_claim_base($od, $lines);
    $set = shop_claim_config();
    $gross = $discount = $free = $rest = 0;
    $pick = array();
    foreach ($items as $item) $pick[(int)$item['ct_id']] = (int)$item['qty'];

    foreach ($lines as $ct_id => $ct) {
        if (!in_array($ct['ct_status'], array('주문', '입금', '준비', '배송', '완료'), true)) continue;
        $qty = isset($pick[$ct_id]) ? min($pick[$ct_id], (int)$ct['ct_qty']) : 0;
        $rest += (int)$ct['ct_qty'] - $qty;
        if (!$qty) continue;
        $sum = $ct['price'] * $qty;
        $coupon = shop_claim_part((int)$ct['cp_price'], $qty, (int)$ct['ct_qty']);
        $share = $base['goods'] > 0 ? shop_claim_part($base['coupon'], $sum - $coupon, $base['goods']) : 0;
        $gross += $sum;
        $discount += $coupon + $share;
        if ($ct['ct_notax']) $free += $sum - $coupon - $share;
    }

    $out = array('goods' => $gross, 'discount' => $discount, 'send' => 0, 'fee' => 0, 'refund' => 0, 'cash' => 0, 'point' => 0,
        'max' => 0, 'tax' => 0, 'free' => 0, 'last' => $rest === 0, 'base' => $base);

    if ($type === 'exchange') {
        $out['fee'] = $fault ? 0 : $set['exchange_fee'];
        return $out;
    }

    $kept = 0; // 앞선 반품에서 이미 뺀 배송비
    foreach (shop_claim_list($od['od_id']) as $claim) {
        if ($claim['cm_status'] === 'done' && $claim['cm_type'] !== 'exchange') $kept += (int)$claim['cm_fee'];
    }

    $cash_left = max(0, (int)$od['od_receipt_price'] - (int)$od['od_refund_price']);
    $point_left = $od['mb_id'] ? max(0, (int)$od['od_receipt_point']) : 0;
    if ($out['last'] && ($type === 'cancel' || $fault)) $out['send'] = $base['send'];
    $cap = max(0, $cash_left + $point_left - $kept - ($out['send'] ? 0 : $base['send']));
    $max = $gross - $discount + $out['send'];
    // 마지막 환불이면 나누면서 버린 몇 원까지 맞춘다.
    if ($max > $cap || ($out['last'] && $cap - $max < 100)) $max = $cap;
    $out['max'] = $max;

    if ($fee === null) $fee = $type === 'cancel' || $fault ? 0 : $set['return_fee'];
    $out['fee'] = min(max(0, (int)$fee), $max);
    $out['refund'] = $max - $out['fee'];
    $out['cash'] = min($out['refund'], $cash_left);
    $out['point'] = $out['refund'] - $out['cash'];
    $out['free'] = $od['od_tax_flag'] ? max(0, min($free, $out['cash'])) : 0;
    $out['tax'] = $out['cash'] - $out['free'];

    return $out;
}

// $amount 를 $part / $whole 만큼 나눈다. 1원 아래는 버린다.
function shop_claim_part($amount, $part, $whole)
{
    if ($whole <= 0 || $part >= $whole) return (int)$amount;
    return (int)floor($amount * $part / $whole);
}

/**
 * 환불하는 방법
 * full : PG 전체취소, part : PG 부분취소, wait : 계좌이체라 내일부터 가능, bank : 고객 계좌로 직접 보냄, hand : PG 관리자 화면에서 직접 취소
 */
function shop_claim_refund_mode($od, $calc)
{
    $case = $od['od_settle_case'];
    $pg = (string)$od['od_pg'];
    $mode = 'hand';

    if ($calc['cash'] <= 0) {
        $mode = 'none';
    } elseif ($case === '무통장' || $case === '가상계좌' || (string)$od['od_tno'] === '') {
        $mode = 'bank';
    } elseif ($pg === 'KAKAOPAY') {
        $mode = 'hand';
    } elseif ((int)$od['od_refund_price'] === 0 && $calc['cash'] === (int)$od['od_receipt_price'] && is_cancel_shop_pg_order($od)) {
        $mode = 'full';
    } elseif (in_array($case, array('신용카드', 'KAKAOPAY'), true) || ($pg === 'nicepay' && $case === '간편결제') || ($case === '계좌이체' && $pg !== 'inicis')) {
        $mode = $case === '계좌이체' && substr($od['od_receipt_time'], 0, 10) >= G5_TIME_YMD ? 'wait' : 'part';
        if ($pg === 'lg' && $calc['free'] > 0) $mode = 'hand';
    }

    return run_replace('shop_claim_refund_mode', $mode, $od, $calc);
}

// 환불받을 계좌를 미리 물어야 하는 주문인지
function shop_claim_needs_account($od)
{
    return (int)$od['od_receipt_price'] > (int)$od['od_refund_price']
        && (in_array($od['od_settle_case'], array('무통장', '가상계좌'), true) || (string)$od['od_tno'] === '');
}

function shop_claim_stock($it_id, $io_id, $io_type, $qty)
{
    global $g5;
    $it_id = sql_real_escape_string($it_id);
    $qty = (int)$qty;
    if ((string)$io_id !== '') {
        sql_query(" update {$g5['g5_shop_item_option_table']} set io_stock_qty = io_stock_qty + ($qty)
                     where it_id = '$it_id' and io_id = '".sql_real_escape_string($io_id)."' and io_type = '".(int)$io_type."' ");
    } else {
        sql_query(" update {$g5['g5_shop_item_table']} set it_stock_qty = it_stock_qty + ($qty) where it_id = '$it_id' ");
    }
}

function shop_claim_sum_qty($it_ids)
{
    global $g5;
    foreach (array_unique($it_ids) as $it_id) {
        $it_id = sql_real_escape_string($it_id);
        $row = sql_fetch(" select sum(ct_qty) as qty from {$g5['g5_shop_cart_table']} where it_id = '$it_id' and ct_status = '완료' ");
        sql_query(" update {$g5['g5_shop_item_table']} set it_sum_qty = '".(int)$row['qty']."' where it_id = '$it_id' ");
    }
}

function shop_claim_cart_set($values)
{
    $set = array();
    foreach ($values as $name => $value) $set[] = "`$name` = ".($value === null ? 'null' : "'".sql_real_escape_string($value)."'");
    return implode(', ', $set);
}

// 주문 상품에서 신청한 수량만 떼어 새 줄로 만든다. 전부면 그 줄을 그대로 쓴다. 바뀐 줄 번호를 돌려준다.
function shop_claim_split($ct, $qty, &$undo)
{
    global $g5;

    $undo['rows'][] = $ct;
    if ($qty >= (int)$ct['ct_qty']) return (int)$ct['ct_id'];

    $coupon = shop_claim_part((int)$ct['cp_price'], $qty, (int)$ct['ct_qty']);
    $new = $ct;
    unset($new['ct_id']);
    $new['ct_qty'] = $qty;
    $new['cp_price'] = $coupon;
    if (!sql_query(" insert into {$g5['g5_shop_cart_table']} set ".shop_claim_cart_set($new), false))
        throw new ShopClaimStop('주문 상품을 나누지 못했습니다.');
    $new_id = (int)sql_insert_id();
    $undo['new'][] = $new_id;
    sql_query(" update {$g5['g5_shop_cart_table']} set ct_qty = ct_qty - $qty, cp_price = cp_price - $coupon where ct_id = '{$ct['ct_id']}' ");

    return $new_id;
}

// 신청한 상품이 주문에 그대로 있는지 확인하고 돌려준다.
function shop_claim_check_items($claim)
{
    global $g5;

    $allow = $claim['cm_type'] === 'cancel' ? array('입금', '준비') : array('배송', '완료');
    $rows = array();
    foreach ($claim['cm_items'] as $i => $item) {
        $ct = sql_fetch(" select * from {$g5['g5_shop_cart_table']} where ct_id = '".(int)$item['ct_id']."' and od_id = '{$claim['od_id']}' ");
        if (!$ct || empty($ct['ct_id']) || (int)$ct['ct_qty'] < (int)$item['qty'] || !in_array($ct['ct_status'], $allow, true)) return null;
        $rows[$i] = $ct;
    }
    return $rows ? $rows : null;
}

function shop_claim_order($od_id)
{
    global $g5;
    return sql_fetch(" select * from {$g5['g5_shop_order_table']} where od_id = '".sql_real_escape_string($od_id)."' ");
}

// 상품과 금액이 바뀐 뒤 주문의 합계를 다시 저장한다.
function shop_claim_order_save($od_id, $extra = '')
{
    global $g5;

    $info = get_order_info($od_id);
    $set = array();
    foreach (array('od_cart_price', 'od_cart_coupon', 'od_coupon', 'od_send_coupon', 'od_cancel_price', 'od_send_cost', 'od_misu', 'od_tax_mny', 'od_vat_mny', 'od_free_mny') as $name)
        $set[] = "$name = '".(int)$info[$name]."'";
    sql_query(" update {$g5['g5_shop_order_table']} set ".implode(', ', $set).$extra." where od_id = '$od_id' ");
}

/**
 * 환불하기 전에 주문 상품과 금액을 먼저 바꾼다. 환불이 안 되면 shop_claim_undo() 로 되돌린다.
 * PG 부분취소는 주문의 돌려줄 금액 안에서만 되므로 순서를 바꿀 수 없다.
 */
function shop_claim_apply($claim, $od, $rows, $calc, $restock)
{
    global $g5, $member, $REMOTE_ADDR;

    $status = $claim['cm_type'] === 'cancel' ? '취소' : '반품';
    $before = get_order_info($od['od_id']);
    $undo = array('rows' => array(), 'new' => array(), 'stock' => array(), 'points' => array(),
        'order' => array('od_send_cost2' => $od['od_send_cost2'], 'od_receipt_point' => $od['od_receipt_point'], 'od_status' => $od['od_status']),
        'refund_before' => (int)$od['od_refund_price'], 'calc' => $calc, 'done' => shop_claim_done_count($od['od_id']));

    foreach ($claim['cm_items'] as $i => $item) {
        $ct = $rows[$i];
        $qty = (int)$item['qty'];
        try {
            $id = shop_claim_split($ct, $qty, $undo);
        } catch (ShopClaimStop $e) {
            shop_claim_undo(array('od_id' => $od['od_id'], 'cm_undo' => $undo));
            throw $e;
        }
        if ($restock && $ct['ct_stock_use']) {
            shop_claim_stock($ct['it_id'], $ct['io_id'], $ct['io_type'], $qty);
            $undo['stock'][] = array($ct['it_id'], $ct['io_id'], $ct['io_type'], $qty);
        }
        if ($ct['ct_point_use']) $undo['points'][] = array('ct_id' => (int)$ct['ct_id'], 'left' => ((int)$ct['ct_qty'] - $qty) * (int)$ct['ct_point']);
        $history = sql_real_escape_string("\n$status|{$member['mb_id']}|".G5_TIME_YMDHIS."|$REMOTE_ADDR");
        sql_query(" update {$g5['g5_shop_cart_table']}
                       set ct_status = '$status', ct_stock_use = '0', ct_point_use = '0', ct_complete_time = null, ct_history = concat(ct_history, '$history')
                     where ct_id = '$id' ");
    }

    // 남는 상품의 배송비나 쿠폰이 다시 계산되어도 처음 정한 환불 금액이 그대로 맞도록 추가배송비로 맞춘다.
    // 반품 배송비로 뺀 돈도 여기에 남아 매출에 들어간다.
    sql_query(" update {$g5['g5_shop_order_table']} set od_receipt_point = od_receipt_point - ".(int)$calc['point']." where od_id = '{$od['od_id']}' ");
    $after = get_order_info($od['od_id']);
    $adjust = (int)$before['od_misu'] - ((int)$after['od_misu'] + (int)$calc['cash']);
    if ($adjust) sql_query(" update {$g5['g5_shop_order_table']} set od_send_cost2 = od_send_cost2 + ($adjust) where od_id = '{$od['od_id']}' ");
    shop_claim_order_save($od['od_id'], $calc['last'] ? ", od_status = '취소'" : '');
    $undo['send_after'] = (int)$od['od_send_cost2'] + $adjust;

    return $undo;
}

function shop_claim_done_count($od_id)
{
    $count = 0;
    foreach (shop_claim_list($od_id) as $claim) if ($claim['cm_status'] === 'done') $count++;
    return $count;
}

function shop_claim_cart_row($ct_id, $od_id)
{
    global $g5;
    return sql_fetch(" select * from {$g5['g5_shop_cart_table']} where ct_id = '".(int)$ct_id."' and od_id = '".sql_real_escape_string($od_id)."' ");
}

/**
 * 환불을 확인하는 사이에 주문이 바뀌었는지.
 *
 * 확인 중에는 주문을 바꾸지 못하게 막지만, 막기 전 버전에서 이미 다른 환불이 끝났거나 DB를 직접 고친 주문이 있을 수 있다.
 * 그대로 되돌리면 나중에 끝난 환불의 수량과 금액을 지우므로, 환불을 시작한 직후와 하나라도 다르면 손대지 않는다.
 */
function shop_claim_is_changed($claim)
{
    $undo = $claim['cm_undo'];
    $od = shop_claim_order($claim['od_id']);
    if (!$od || empty($undo['rows']) || empty($undo['calc'])) return true;

    $calc = $undo['calc'];
    if ((int)$od['od_refund_price'] !== (int)$undo['refund_before']
        || (int)$od['od_receipt_point'] !== (int)$undo['order']['od_receipt_point'] - (int)$calc['point']
        || $od['od_status'] !== ($calc['last'] ? '취소' : $undo['order']['od_status'])
        || (isset($undo['send_after']) && (int)$od['od_send_cost2'] !== (int)$undo['send_after'])) return true;

    // 이 신청보다 나중에 끝난 환불이나 교환이 있는지
    if (isset($undo['done'])) {
        if (shop_claim_done_count($claim['od_id']) !== (int)$undo['done']) return true;
    } else {
        // 예전 버전에서 보류한 신청에는 수가 없으므로 환불을 시작한 시각과 견준다.
        $from = preg_match_all('/^(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d) .* 환불 시작 \(/mu', $claim['cm_history'], $m) ? end($m[1]) : '';
        foreach (shop_claim_list($claim['od_id']) as $other)
            if ($other['cm_status'] === 'done' && $other['cm_end_time'] >= $from) return true;
    }

    $status = $claim['cm_type'] === 'cancel' ? '취소' : '반품';
    $new = $undo['new'];
    foreach ($undo['rows'] as $i => $before) {
        $qty = (int)$claim['cm_items'][$i]['qty'];
        $now = $moved = shop_claim_cart_row($before['ct_id'], $claim['od_id']);
        if (!$now) return true;
        if ($qty < (int)$before['ct_qty']) {
            // 신청한 수량만 떼어 낸 줄과 남은 줄을 따로 본다.
            $moved = $new ? shop_claim_cart_row(array_shift($new), $claim['od_id']) : null;
            if (!$moved || (int)$now['ct_qty'] !== (int)$before['ct_qty'] - $qty || (int)$now['cp_price'] + (int)$moved['cp_price'] !== (int)$before['cp_price']) return true;
            foreach (array('ct_status', 'ct_stock_use', 'ct_point_use', 'ct_price', 'io_id', 'io_price') as $name)
                if ((string)$now[$name] !== (string)$before[$name]) return true;
        }
        if ((int)$moved['ct_qty'] !== $qty || $moved['ct_status'] !== $status || $moved['ct_stock_use'] || (string)$moved['io_id'] !== (string)$before['io_id']) return true;
    }
    return false;
}

function shop_claim_undo($claim)
{
    global $g5;

    $undo = $claim['cm_undo'];
    if (!$undo) return;
    foreach ($undo['new'] as $ct_id) sql_query(" delete from {$g5['g5_shop_cart_table']} where ct_id = '".(int)$ct_id."' and od_id = '{$claim['od_id']}' ");
    foreach ($undo['rows'] as $ct) {
        $ct_id = (int)$ct['ct_id'];
        unset($ct['ct_id']);
        sql_query(" update {$g5['g5_shop_cart_table']} set ".shop_claim_cart_set($ct)." where ct_id = '$ct_id' and od_id = '{$claim['od_id']}' ");
    }
    foreach ($undo['stock'] as $row) shop_claim_stock($row[0], $row[1], $row[2], -(int)$row[3]);
    sql_query(" update {$g5['g5_shop_order_table']} set ".shop_claim_cart_set($undo['order'])." where od_id = '{$claim['od_id']}' ");
    shop_claim_order_save($claim['od_id']);
}

// 돈을 돌려준 것이 확실할 때 부른다. 포인트를 정리하고 신청을 끝낸다.
function shop_claim_finish($claim, $log)
{
    global $g5, $member;

    $undo = $claim['cm_undo'];
    $calc = $undo['calc'];
    $od_id = $claim['od_id'];
    $od = shop_claim_order($od_id);

    $coupon_count = shop_order_coupon_sync($od_id);
    // 결제사별 코드가 이미 기록했더라도 같은 값이 되도록 처음 금액에 더해 저장한다.
    $refunded = (int)$undo['refund_before'] + (int)$calc['cash'];
    $line = G5_TIME_YMDHIS.' '.$member['mb_id'].' '.($claim['cm_type'] === 'cancel' ? '취소' : '반품').' 신청 '.$claim['cm_id'].'번 환불 '.number_format($calc['refund']).'원'
        .($calc['point'] ? ' (포인트 '.number_format($calc['point']).'점)' : '').($calc['fee'] ? ', 배송비 '.number_format($calc['fee']).'원 뺌' : '').($coupon_count ? ", 쿠폰 {$coupon_count}장 돌려줌" : '')."\n";
    sql_query(" update {$g5['g5_shop_order_table']} set od_refund_price = '$refunded', od_mod_history = concat(od_mod_history, '".sql_real_escape_string($line)."') where od_id = '$od_id' ");
    shop_claim_order_save($od_id);

    if ($od['mb_id']) {
        $mb_id = sql_real_escape_string($od['mb_id']);
        // 적립한 포인트를 거두고, 남은 수량의 몫은 다시 준다.
        foreach ($undo['points'] as $row) {
            delete_point($mb_id, '@delivery', $mb_id, $od_id.','.$row['ct_id']);
            if ($row['left'] > 0) insert_point($mb_id, $row['left'], "주문번호 $od_id ({$row['ct_id']}) 배송완료", '@delivery', $mb_id, $od_id.','.$row['ct_id']);
        }
        if ($calc['point'] > 0) insert_point($mb_id, $calc['point'], "주문번호 $od_id 환불", '@shop_claim', $claim['cm_id'], 'refund');
    }

    $it_ids = array();
    foreach ($claim['cm_items'] as $item) $it_ids[] = $item['it_id'];
    shop_claim_sum_qty($it_ids);

    shop_claim_save($claim['cm_id'], array(
        'cm_status' => 'done', 'cm_refund' => $calc['refund'], 'cm_refund_point' => $calc['point'], 'cm_fee' => $calc['fee'],
        'cm_base' => $calc['base'], 'cm_undo' => '', 'cm_end_time' => G5_TIME_YMDHIS,
    ), $log.($coupon_count ? ", 쿠폰 {$coupon_count}장 돌려줌" : ''));
}

// 교환품을 보낸다. 주문 상품의 옵션을 바꾸고 재고를 맞춘다.
function shop_claim_ship($claim, $rows, $restock, $company, $invoice)
{
    global $g5, $member, $REMOTE_ADDR;

    foreach ($claim['cm_items'] as $i => $item) {
        $ct = $rows[$i];
        $qty = (int)$item['qty'];
        $undo = array();
        $id = shop_claim_split($ct, $qty, $undo);
        if ($restock && $ct['ct_stock_use']) shop_claim_stock($ct['it_id'], $ct['io_id'], $ct['io_type'], $qty);
        shop_claim_stock($ct['it_id'], $item['to_id'], $ct['io_type'], -$qty);
        $history = sql_real_escape_string("\n교환|{$member['mb_id']}|".G5_TIME_YMDHIS."|$REMOTE_ADDR");
        sql_query(" update {$g5['g5_shop_cart_table']}
                       set io_id = '".sql_real_escape_string($item['to_id'])."', ct_option = '".sql_real_escape_string($item['to_option'])."', ct_stock_use = '1', ct_history = concat(ct_history, '$history')
                     where ct_id = '$id' ");
        // 떼어 낸 줄에는 아직 적립 기록이 없으므로 원래 줄의 적립을 두 줄로 나눈다.
        if ($id !== (int)$ct['ct_id'] && $ct['ct_point_use'] && $claim['mb_id'] && $ct['ct_point'] > 0) {
            $mb_id = sql_real_escape_string($claim['mb_id']);
            delete_point($mb_id, '@delivery', $mb_id, $claim['od_id'].','.$ct['ct_id']);
            foreach (array((int)$ct['ct_id'] => (int)$ct['ct_qty'] - $qty, $id => $qty) as $key => $n)
                insert_point($mb_id, $n * (int)$ct['ct_point'], "주문번호 {$claim['od_id']} ($key) 배송완료", '@delivery', $mb_id, $claim['od_id'].','.$key);
        }
    }

    $line = sql_real_escape_string(G5_TIME_YMDHIS.' '.$member['mb_id'].' 교환 신청 '.$claim['cm_id'].'번 교환품 보냄: '.$company.' '.$invoice."\n");
    sql_query(" update {$g5['g5_shop_order_table']} set od_mod_history = concat(od_mod_history, '$line') where od_id = '{$claim['od_id']}' ");
    shop_claim_order_save($claim['od_id']);
    shop_claim_save($claim['cm_id'], array('cm_status' => 'done', 'cm_out_company' => $company, 'cm_out_invoice' => $invoice, 'cm_end_time' => G5_TIME_YMDHIS), '교환품 보냄');
}

// 교환할 옵션이 남아 있는지 본다. 모자라는 옵션 이름을 돌려준다.
function shop_claim_short($claim, $rows)
{
    $need = array();
    foreach ($claim['cm_items'] as $i => $item) {
        $key = $item['it_id'].chr(31).$item['to_id'].chr(31).$item['io_type'];
        if (!isset($need[$key])) $need[$key] = array('qty' => 0, 'row' => $rows[$i], 'item' => $item);
        $need[$key]['qty'] += (int)$item['qty'];
    }
    $short = array();
    foreach ($need as $n) {
        $options = shop_claim_options($n['row']);
        $to = (string)$n['item']['to_id'];
        if (!isset($options[$to]) || $options[$to]['stock'] < $n['qty']) $short[] = $n['item']['to_option'] !== '' ? $n['item']['to_option'] : $n['item']['name'];
    }
    return $short;
}

// 관리자가 주문서에서 상품을 바로 취소하거나 수량을 줄이면 남은 신청을 닫는다.
function shop_claim_sync($od_id)
{
    global $g5;

    if (!shop_claim_ready()) return;
    $od_id = sql_real_escape_string($od_id);
    $left = array();
    $result = sql_query(" select ct_id, ct_qty from {$g5['g5_shop_cart_table']} where od_id = '$od_id' and ct_status in ('입금', '준비', '배송', '완료') ");
    while ($row = sql_fetch_array($result)) $left[(int)$row['ct_id']] = (int)$row['ct_qty'];

    foreach (array_reverse(shop_claim_list($od_id)) as $claim) {
        if (!shop_claim_is_open($claim) || $claim['cm_status'] === 'check') continue;
        $now = $left;
        foreach ($claim['cm_items'] as $item) {
            $id = (int)$item['ct_id'];
            $now[$id] = (isset($now[$id]) ? $now[$id] : 0) - (int)$item['qty'];
            if ($now[$id] < 0) {
                shop_claim_save($claim['cm_id'], array('cm_status' => 'close', 'cm_answer' => '판매자가 주문에서 상품을 바로 처리해 신청을 닫았습니다.', 'cm_end_time' => G5_TIME_YMDHIS), '주문서에서 상품이 바뀌어 닫음');
                continue 2;
            }
        }
        $left = $now;
    }
}

// 결제사의 답을 받지 못한 오류인지. 확실한 거절이 아니면 모두 확인이 필요한 것으로 본다.
function shop_claim_is_unconfirmed($message)
{
    return (bool)preg_match('/상점관리자에서 취소|대조해|확인할 수 없|확인하지 못|갱신하지 못|통신|curl|COMMUNICATION|timeout|INVALID_RESPONSE|R999|S20[34]|(?:^|\D)95\d\d(?:\D|$)/iu', $message);
}

// 신청한 고객 사진. data/claim/연월/무작위이름 으로 저장한다.
function shop_claim_save_photos($field)
{
    $saved = array();
    if (empty($_FILES[$field]['name']) || !is_array($_FILES[$field]['name'])) return $saved;

    // 모두 올릴 수 있는 사진인지 먼저 보고, 그 뒤에 저장한다.
    $ready = array();
    $types = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif');
    if (defined('IMAGETYPE_WEBP')) $types[IMAGETYPE_WEBP] = 'webp';
    foreach ($_FILES[$field]['name'] as $i => $name) {
        $error = $_FILES[$field]['error'][$i];
        if ($error === UPLOAD_ERR_NO_FILE) continue;
        if (count($ready) >= 3) break;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) throw new ShopClaimStop('사진이 너무 큽니다. 크기를 줄여 다시 올려 주십시오.');
        $tmp = $_FILES[$field]['tmp_name'][$i];
        $size = $error === UPLOAD_ERR_OK && is_uploaded_file($tmp) ? @getimagesize($tmp) : false;
        if (!$size || !isset($types[$size[2]])) throw new ShopClaimStop('사진은 JPG, PNG, GIF, WEBP 파일만 올릴 수 있습니다.');
        $ready[] = array($tmp, $types[$size[2]]);
    }
    if (!$ready) return $saved;

    $dir = 'claim/'.date('ym', G5_SERVER_TIME);
    foreach (array('claim', $dir) as $path) {
        if (!is_dir(G5_DATA_PATH.'/'.$path)) {
            @mkdir(G5_DATA_PATH.'/'.$path, G5_DIR_PERMISSION);
            @chmod(G5_DATA_PATH.'/'.$path, G5_DIR_PERMISSION);
        }
        if (!is_file(G5_DATA_PATH.'/'.$path.'/index.php')) @file_put_contents(G5_DATA_PATH.'/'.$path.'/index.php', '');
    }
    foreach ($ready as $photo) {
        $file = $dir.'/'.bin2hex(random_bytes(16)).'.'.$photo[1];
        if (!@move_uploaded_file($photo[0], G5_DATA_PATH.'/'.$file)) {
            shop_claim_delete_photos($saved); // 부른 쪽은 아직 파일 이름을 모르므로 여기에서 지운다.
            throw new ShopClaimStop('사진을 저장하지 못했습니다.');
        }
        @chmod(G5_DATA_PATH.'/'.$file, G5_FILE_PERMISSION);
        $saved[] = $file;
    }
    return $saved;
}

// 신청을 저장하지 못했을 때 이번에 올린 사진만 지운다.
function shop_claim_delete_photos($files)
{
    foreach ($files as $file) @unlink(G5_DATA_PATH.'/'.$file);
}

// 주문 상세를 볼 수 있는 고객인지 확인하고 주문을 돌려준다. (shop/orderinquiryview.php 와 같은 기준)
function shop_claim_customer_order($od_id)
{
    global $is_member, $is_admin, $member;

    $od = $od_id !== '' ? shop_claim_order($od_id) : null;
    if (!$od || empty($od['od_id'])) return null;
    if ($is_member) return $is_admin === 'super' || $od['mb_id'] === $member['mb_id'] ? $od : null;
    $uid = get_shop_uid('order', $od['od_id'], $od['od_time'], $od['od_ip']);
    return slow_equals((string)$uid, (string)get_session('ss_orderview_uid')) ? $od : null;
}

function shop_claim_view_url($od)
{
    return G5_SHOP_URL.'/orderinquiryview.php?od_id='.$od['od_id'].'&uid='.get_shop_uid('order', $od['od_id'], $od['od_time'], $od['od_ip']);
}
