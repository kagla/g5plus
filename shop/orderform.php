<?php
include_once('./_common.php');

// add_javascript('js 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_javascript(G5_POSTCODE_JS, 0);    //다음 주소 js

// 주문상품 재고체크 js 파일
add_javascript('<script src="'.G5_JS_URL.'/shop.order.js"></script>', 0);
// 받는 분과 보내는 분 js 파일
add_javascript('<script src="'.get_versioned_asset_url(G5_JS_URL.'/shop.orderform.js').'"></script>', 0);

$sw_direct = isset($_REQUEST['sw_direct']) ? preg_replace('/[^a-z0-9_]/i', '', $_REQUEST['sw_direct']) : '';

// 모바일 주문인지
$is_mobile_order = is_mobile();

$order_sheet = shop_order_sheet_request();
if ($order_sheet === '') {
    // 번호가 없는 예전 주소로 들어오면 지금 담긴 상품으로 주문서를 만들어 새 주소로 보낸다.
    $order_sheet = shop_order_sheet_create($sw_direct);
    if ($order_sheet !== '' && $_SERVER['REQUEST_METHOD'] === 'GET') goto_url(shop_order_sheet_url($order_sheet));
}

if ($order_sheet !== '') {
    if (!shop_order_sheet_open($order_sheet))
        alert('이 주문서는 이미 주문했거나 상품이 바뀌어 열 수 없습니다.\n장바구니에서 다시 주문해 주세요.', G5_SHOP_URL.'/cart.php');
    $sw_direct = get_session('ss_direct');
} else {
    set_session("ss_direct", $sw_direct);
}

// 장바구니가 비어있는가?
if ($sw_direct) {
    $tmp_cart_id = get_session('ss_cart_direct');
}
else {
    $tmp_cart_id = get_session('ss_cart_id');
}

if (get_cart_count($tmp_cart_id) == 0)
    alert('장바구니가 비어 있습니다.', G5_SHOP_URL.'/cart.php');

// KVE-2026-2345: 과거 장바구니의 옵션 종류와 가격도 주문 전에 다시 검증한다.
$cart_validation_error = shop_validate_order_cart($tmp_cart_id);
if ($cart_validation_error !== '') {
    alert($cart_validation_error, G5_SHOP_URL.'/cart.php');
}

if (function_exists('before_check_cart_price')) {
    if(! before_check_cart_price($tmp_cart_id) ) alert('장바구니 금액에 변동사항이 있습니다.\n장바구니를 다시 확인해 주세요.', G5_SHOP_URL.'/cart.php');
}

// 새로운 주문번호 생성
$od_id = get_uniqid();
set_session('ss_order_id', $od_id);
$s_cart_id = $tmp_cart_id;
if($default['de_pg_service'] == 'inicis' || $default['de_inicis_lpay_use'] || $default['de_inicis_kakaopay_use'])
    set_session('ss_order_inicis_id', $od_id);

$g5['title'] = '주문서 작성';
include_once(G5_SHOP_PATH.'/_head.php');

// 희망배송일 지정
if ($default['de_hope_date_use']) {
    include_once(G5_PLUGIN_PATH.'/jquery-ui/datepicker.php');
}

//------------------------------------------------------------------------------
// 주문상품
//------------------------------------------------------------------------------
$tot_point = 0;
$tot_sell_price = 0;

$goods = $goods_it_id = "";
$goods_count = -1;

// $s_cart_id 로 현재 장바구니 자료 쿼리
$order_items = array();
$sql = " select a.ct_id,
                a.it_id,
                a.it_name,
                a.ct_price,
                a.ct_point,
                a.ct_qty,
                a.ct_status,
                a.ct_send_cost,
                a.it_sc_type,
                b.ca_id,
                b.ca_id2,
                b.ca_id3,
                b.it_notax
           from {$g5['g5_shop_cart_table']} a left join {$g5['g5_shop_item_table']} b on ( a.it_id = b.it_id )
          where a.od_id = '$s_cart_id'
            and a.ct_select = '1' ";
$sql .= " group by a.it_id ";
$sql .= " order by a.ct_id ";
$result = sql_query($sql);

$good_info = '';
$it_send_cost = 0;
$it_cp_count = 0;

$comm_tax_mny = 0; // 과세금액
$comm_vat_mny = 0; // 부가세
$comm_free_mny = 0; // 면세금액
$tot_tax_mny = 0;

// 토스페이먼츠 escrowProducts 배열 생성
$escrow_products = array();

for ($i=0; $row=sql_fetch_array($result); $i++)
{
    // 합계금액 계산
    $sql = " select SUM(IF(io_type = 1, (io_price * ct_qty), ((ct_price + io_price) * ct_qty))) as price,
                    SUM(io_price * ct_qty) as option_price,
                    SUM(ct_point * ct_qty) as point,
                    SUM(ct_qty) as qty
                from {$g5['g5_shop_cart_table']}
                where it_id = '{$row['it_id']}'
                  and od_id = '$s_cart_id' ";
    $sum = sql_fetch($sql);

    if (!$goods)
    {
        // 토스 v2 상품명은 원문을 보존하고 출력 위치에서 이스케이프한다.
        $goods = $default['de_pg_service'] === 'toss' ? $row['it_name'] : preg_replace("/\'|\"|\||\,|\&|\;/", "", $row['it_name']);
        $goods_it_id = $row['it_id'];
    }
    $goods_count++;

    // 에스크로 상품정보
    if($default['de_escrow_use']) {
        if ($i>0)
            $good_info .= chr(30);
        $good_info .= "seq=".($i+1).chr(31);
        $good_info .= "ordr_numb={$od_id}_".sprintf("%04d", $i).chr(31);
        $good_info .= "good_name=".addslashes($row['it_name']).chr(31);
        $good_info .= "good_cntx=".$row['ct_qty'].chr(31);
        $good_info .= "good_amtx=".$row['ct_price'].chr(31);
    }

    // 복합과세금액
    if($default['de_tax_flag_use']) {
        if($row['it_notax']) {
            $comm_free_mny += $sum['price'];
        } else {
            $tot_tax_mny += $sum['price'];
        }
    }

    $point      = $sum['point'];
    $sell_price = $sum['price'];

    // 토스페이먼츠 escrowProducts 배열에 상품 정보 추가
    $escrow_products[] = array(
        'id'        => $row['ct_id'],
        'name'      => $row['it_name'],
        'code'      => $row['it_id'],
        'unitPrice' => (int) $row['ct_price'],
        'quantity'  => (int) $row['ct_qty']
    );

    // 쿠폰
    $use_coupon = false;
    if($is_member) {
        $cp_count = 0;

        $sql = " select cp_id
                    from {$g5['g5_shop_coupon_table']}
                    where mb_id IN ( '{$member['mb_id']}', '전체회원' )
                      and cp_start <= '".G5_TIME_YMD."'
                      and cp_end >= '".G5_TIME_YMD."'
                      and cp_minimum <= '$sell_price'
                      and (
                            ( cp_method = '0' and cp_target = '{$row['it_id']}' )
                            OR
                            ( cp_method = '1' and ( cp_target IN ( '{$row['ca_id']}', '{$row['ca_id2']}', '{$row['ca_id3']}' ) ) )
                          ) ";
        $res = sql_query($sql);

        for($k=0; $cp=sql_fetch_array($res); $k++) {
            if(is_used_coupon($member['mb_id'], $cp['cp_id']))
                continue;

            $cp_count++;
        }

        if($cp_count) {
            $use_coupon = true;
            $it_cp_count++;
        }
    }

    // 배송비
    switch($row['ct_send_cost'])
    {
        case 1:
            $ct_send_cost = '착불';
            break;
        case 2:
            $ct_send_cost = '무료';
            break;
        default:
            $ct_send_cost = '선불';
            break;
    }

    // 조건부무료
    if($row['it_sc_type'] == 2) {
        $sendcost = get_item_sendcost($row['it_id'], $sum['price'], $sum['qty'], $s_cart_id);

        if($sendcost == 0)
            $ct_send_cost = '무료';
    }

    $order_items[] = array(
        'it_id'        => $row['it_id'],
        'it_name'      => $row['it_name'],
        'it_notax'     => $row['it_notax'],
        'image'        => get_it_image($row['it_id'], 80, 80),
        'options'      => print_item_options($row['it_id'], $s_cart_id),
        'use_coupon'   => $use_coupon,
        'qty'          => $sum['qty'],
        'price'        => $row['ct_price'],
        'option_price' => $sum['option_price'],
        'sell_price'   => $sell_price,
        'point'        => $point,
        'send_cost'    => $ct_send_cost
    );

    $tot_point      += $point;
    $tot_sell_price += $sell_price;
} // for 끝

if (!$order_items)
    alert('장바구니가 비어 있습니다.', G5_SHOP_URL.'/cart.php');

if ($goods_count) $goods .= ' 외 '.$goods_count.'건';

// 배송비 계산
$send_cost = get_sendcost($s_cart_id);

// 총계 = 주문상품금액합계 + 배송비
$tot_price = $tot_sell_price + $send_cost;

// 복합과세처리
if($default['de_tax_flag_use']) {
    $comm_tax_mny = round(($tot_tax_mny + $send_cost) / 1.1);
    $comm_vat_mny = ($tot_tax_mny + $send_cost) - $comm_tax_mny;
}

//------------------------------------------------------------------------------
// 배송지, 쿠폰, 포인트
//------------------------------------------------------------------------------
// 저장된 배송지. 화면에서 고르면 js/shop.orderform.js 가 받는 분 칸에 넣는다.
$order_addresses = array();
// 본인 정보. 받는 분과 보내는 분 칸을 미리 채울 때 쓴다. 회원정보에 없으면 기본배송지에서 가져온다.
// 회원정보의 이름이 별명과 같으면 실제 이름이 아닐 수 있어 기본배송지의 이름을 먼저 쓴다.
$order_self = array('name'=>'', 'phone'=>'', 'tel'=>'', 'zip'=>'', 'addr1'=>'', 'addr2'=>'', 'addr3'=>'', 'jibeon'=>'');
if($is_member) {
    $order_self['name'] = has_member_name($member) && $member['mb_name'] !== $member['mb_nick'] ? $member['mb_name'] : '';
    $order_self['phone'] = $member['mb_hp'] ? $member['mb_hp'] : $member['mb_tel'];
    $order_self['tel'] = $member['mb_tel'];
    if($member['mb_addr1']) {
        $order_self['zip'] = $member['mb_zip1'].$member['mb_zip2'];
        $order_self['addr1'] = $member['mb_addr1'];
        $order_self['addr2'] = $member['mb_addr2'];
        $order_self['addr3'] = $member['mb_addr3'];
        $order_self['jibeon'] = $member['mb_addr_jibeon'];
    }

    // 본인의 배송지. 기본배송지가 없으면 가장 먼저 쓴 배송지를 보되, 회원정보와 이름이 다르면 쓰지 않는다.
    $order_own = sql_fetch(" select *
                from {$g5['g5_shop_order_address_table']}
                where mb_id = '{$member['mb_id']}'
                order by ad_default desc, ad_id
                limit 1 ");
    if(empty($order_own['ad_id']) || (!$order_own['ad_default'] && $order_self['name'] && str_replace(' ', '', $order_self['name']) !== str_replace(' ', '', $order_own['ad_name'])))
        $order_own = array();

    // 기본배송지와 최근배송지 하나씩
    foreach(array(1, 0) as $ad_default) {
        $row = sql_fetch(" select *
                    from {$g5['g5_shop_order_address_table']}
                    where mb_id = '{$member['mb_id']}'
                      and ad_default = '$ad_default'
                    order by ad_id desc
                    limit 1 ");
        if(! (isset($row['ad_id']) && $row['ad_id']))
            continue;

        $ad_label = $row['ad_subject'] ? $row['ad_subject'] : $row['ad_name'];
        $order_addresses[] = array(
            'label'   => $ad_default ? ($row['ad_subject'] ? $row['ad_subject'].' (기본배송지)' : '기본배송지') : '최근 배송지 ('.$ad_label.')',
            'value'   => implode(chr(30), array($row['ad_name'], $row['ad_tel'], $row['ad_hp'], $row['ad_zip1'], $row['ad_zip2'], $row['ad_addr1'], $row['ad_addr2'], $row['ad_addr3'], $row['ad_jibeon'], $row['ad_subject'])),
            'default' => $ad_default,
            // 미리 골라 둘 배송지. 기본배송지가 없으면 회원정보의 주소를, 그것도 없으면 최근에 쓴 본인의 배송지를 쓴다.
            'checked' => $ad_default || (!$order_addresses && !$member['mb_addr1'] && $order_own && $order_own['ad_name'] === $row['ad_name'])
        );
    }

    if($order_own) {
        if(!$order_self['name']) $order_self['name'] = $order_own['ad_name'];
        if(!$order_self['phone']) {
            $order_self['phone'] = $order_own['ad_hp'] ? $order_own['ad_hp'] : $order_own['ad_tel'];
            $order_self['tel'] = $order_own['ad_tel'];
        }
        if(!$order_self['addr1']) {
            $order_self['zip'] = $order_own['ad_zip1'].$order_own['ad_zip2'];
            $order_self['addr1'] = $order_own['ad_addr1'];
            $order_self['addr2'] = $order_own['ad_addr2'];
            $order_self['addr3'] = $order_own['ad_addr3'];
            $order_self['jibeon'] = $order_own['ad_jibeon'];
        }
    }

    if(!$order_self['name'] && has_member_name($member)) $order_self['name'] = $member['mb_name'];
}

$oc_cnt = $sc_cnt = 0;
if($is_member) {
    // 주문쿠폰
    $sql = " select cp_id
                from {$g5['g5_shop_coupon_table']}
                where mb_id IN ( '{$member['mb_id']}', '전체회원' )
                  and cp_method = '2'
                  and cp_start <= '".G5_TIME_YMD."'
                  and cp_end >= '".G5_TIME_YMD."'
                  and cp_minimum <= '$tot_sell_price' ";
    $res = sql_query($sql);

    for($k=0; $cp=sql_fetch_array($res); $k++) {
        if(is_used_coupon($member['mb_id'], $cp['cp_id']))
            continue;

        $oc_cnt++;
    }

    if($send_cost > 0) {
        // 배송비쿠폰
        $sql = " select cp_id
                    from {$g5['g5_shop_coupon_table']}
                    where mb_id IN ( '{$member['mb_id']}', '전체회원' )
                      and cp_method = '3'
                      and cp_start <= '".G5_TIME_YMD."'
                      and cp_end >= '".G5_TIME_YMD."'
                      and cp_minimum <= '$tot_sell_price' ";
        $res = sql_query($sql);

        for($k=0; $cp=sql_fetch_array($res); $k++) {
            if(is_used_coupon($member['mb_id'], $cp['cp_id']))
                continue;

            $sc_cnt++;
        }
    }
}

// 회원이면서 포인트사용이면
$temp_point = 0;
$point_unit = 0;
$use_point = $is_member && $config['cf_use_point'] && $member['mb_point'] >= $default['de_settle_min_point'];
if ($use_point) {
    $temp_point = min((int)$default['de_settle_max_point'], (int)$tot_sell_price, (int)$member['mb_point']);
    $point_unit = max(1, (int)$default['de_settle_point_unit']);
    $temp_point = (int)((int)($temp_point / $point_unit) * $point_unit);
}

//------------------------------------------------------------------------------
// 결제 모듈: 결제대행사 규격이 PC와 모바일로 나뉘어 있어 접속한 기기에 맞는 것을 쓴다.
// 화면은 theme/테마명/shop/orderform.php 한 벌을 함께 쓴다.
//------------------------------------------------------------------------------
if($is_mobile_order) {
    $order_action_url = G5_HTTPS_MSHOP_URL.'/orderformupdate.php';
    require_once(G5_MSHOP_PATH.'/orderform.sub.php');
} else {
    $order_action_url = G5_HTTPS_SHOP_URL.'/orderformupdate.php';
    require_once(G5_SHOP_PATH.'/orderform.sub.php');
}

//------------------------------------------------------------------------------
// 결제수단
//------------------------------------------------------------------------------
$escrow_title = $default['de_escrow_use'] ? '에스크로<br>' : '';
$settle_cases = array();

// 신용카드 사용
if ($default['de_card_use'])
    $settle_cases['card'] = array('value' => '신용카드', 'label' => '신용카드');

// 계좌이체 사용 (토스페이먼츠 v2 - 퀵계좌이체 명칭 사용)
if ($default['de_iche_use'])
    $settle_cases['iche'] = array('value' => '계좌이체', 'label' => $escrow_title.($default['de_pg_service'] == 'toss' ? '퀵계좌이체' : '계좌이체'));

// 가상계좌 사용
if ($default['de_vbank_use'])
    $settle_cases['vbank'] = array('value' => '가상계좌', 'label' => $escrow_title.'가상계좌');

// 휴대폰 사용
if ($default['de_hp_use'])
    $settle_cases['hp'] = array('value' => '휴대폰', 'label' => '휴대폰');

// 무통장입금 사용
if ($default['de_bank_use'])
    $settle_cases['bank'] = array('value' => '무통장', 'label' => '무통장입금');

// 간편결제 사용
$easypay_buttons = '';
$easypay_prints = shop_easypay_buttons($is_mobile_order);
if ($easypay_prints)
    $easypay_buttons = run_replace('shop_orderform_easypay_buttons', implode(PHP_EOL, $easypay_prints), $easypay_prints, count($settle_cases) + count($easypay_prints));

// 무통장입금 계좌
$bank_accounts = array_map('trim', explode("\n", trim($default['de_bank_account'])));

include_once(get_theme_path('shop/orderform.php'));

include_once(G5_SHOP_PATH.'/_tail.php');
