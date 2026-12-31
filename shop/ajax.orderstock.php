<?php
include_once('./_common.php');
include_once(G5_LIB_PATH.'/shop_order_access.lib.php');

// 주문서를 다시 열어야 하는 안내이면 화면이 주문서를 새로 불러오게 알린다.
function order_stock_reopen($msg)
{
    header('X-G5-Order-Reopen: 1');
    die($msg);
}

// 주문서로 돌아왔을 때 상품이 바뀌었는지만 본다. 다른 창의 결제를 방해하지 않게 세션은 바꾸지 않는다.
if (!empty($_POST['check_only'])) {
    $entry = shop_order_checkout_entry();
    if (!empty($entry['items']) && get_cart_count($entry['cart']) && !shop_order_equals($entry['items'], shop_order_cart_items($entry['cart'], isset($entry['select']) ? $entry['select'] : array())))
        order_stock_reopen("다른 창에서 장바구니 상품이 바뀌었습니다.\n주문서를 새로 불러오니 상품을 확인해 주세요.");
    die('');
}

if (($msg = shop_order_checkout_select()) !== '') order_stock_reopen($msg);

if (get_session('ss_direct'))
    $tmp_cart_id = get_session('ss_cart_direct');
else
    $tmp_cart_id = get_session('ss_cart_id');

shop_order_cart_select($tmp_cart_id);

if (get_cart_count($tmp_cart_id) == 0)// 장바구니에 담기
    die("장바구니가 비어 있습니다.\n\n이미 주문하셨거나 장바구니에 담긴 상품이 없는 경우입니다.");

if (($msg = shop_order_cart_changed($tmp_cart_id)) !== '') order_stock_reopen($msg);

$keep_term = $default['de_cart_keep_term'];
if(!$keep_term)
    $keep_term = 15; // 기본값 15일

if(defined('G5_CART_STOCK_LIMIT'))
    $cart_stock_limit = G5_CART_STOCK_LIMIT;
else
    $cart_stock_limit = 3;

// 기준 시간을 초과한 경우 체크
if($cart_stock_limit > 0) {
    if($cart_stock_limit > $keep_term * 24)
        $cart_stock_limit = $keep_term * 24;

    $stocktime = G5_SERVER_TIME - (3600 * $cart_stock_limit);

    $sql = " select count(*) as cnt
                from {$g5['g5_shop_cart_table']}
                where od_id = '$tmp_cart_id'
                  and ct_status = '쇼핑'
                  and ct_select = '1'
                  and UNIX_TIMESTAMP(ct_select_time) > '$stocktime' ";
    $row = sql_fetch($sql);

    if(!$row['cnt'])
        die("주문 요청 때까지 ".$cart_stock_limit."시간 이상 경과되어 주문 상품이 초기화 됐습니다.\n\n 장바구니에서 주문하실 상품을 다시 확인해 주십시오.");
}

if (function_exists('before_check_cart_price')) {
    if(! before_check_cart_price($tmp_cart_id) ) die("장바구니 금액에 변동사항이 있습니다.\n장바구니를 다시 확인해 주세요.");
}

// 재고체크
$sql = " select *, sum(ct_qty) as sum_ct_qty
            from {$g5['g5_shop_cart_table']}
            where od_id = '$tmp_cart_id'
              and ct_select = '1'
              and ct_status = '쇼핑' GROUP BY od_id, it_id, it_name, ct_option, io_id, io_type ";
$result = sql_query($sql);

for($i=0; $row=sql_fetch_array($result); $i++) {
    $ct_qty = $row['sum_ct_qty'];

    // 해당 상품이 품절 또는 판매중지 상태인지 체크합니다.
    $sql = " select it_soldout, it_use, ca_id, ca_id2, ca_id3 from {$g5['g5_shop_item_table']} where it_id = '".$row['it_id']."' ";
    $item = sql_fetch($sql);
    
    $category_str = '';

    // 분류에서 판매가능한지 체크합니다.
    if( $item['it_use'] && ($item['ca_id'] || $item['ca_id2'] || $item['ca_id3']) ){
        $sql = " select ca_use from {$g5['g5_shop_category_table']} where (ca_id = '".$item['ca_id']."' or ca_id = '".$item['ca_id2']."' or ca_id = '".$item['ca_id3']."') ";
        $result2 = sql_query($sql);

        while($ca=sql_fetch_array($result2)){
            if ( ! $ca['ca_use']) {
                $item['it_use'] = false;
                $category_str = '분류에서 ';
            }
        }
    }

    // 해당 상품이 품절 상태 또는 판매중지이면
    if( $item['it_soldout'] || !$item['it_use'] ){

        $soldout_txt = $item['it_soldout'] ? '품절' : $category_str.'판매중지';
        $item_option = $row['it_name'];
        if($row['io_id'])
            $item_option .= '('.$row['ct_option'].')';

        die( $item_option." 상품이 ".$soldout_txt." 되었습니다.\n\n장바구니에서 해당 상품을 삭제후 다시 주문해 주세요." );
    }

    if(!$row['io_id'])
        $it_stock_qty = get_it_stock_qty($row['it_id']);
    else
        $it_stock_qty = get_option_stock_qty($row['it_id'], $row['io_id'], $row['io_type']);

    if ($ct_qty > $it_stock_qty)
    {
        $item_option = $row['it_name'];
        if($row['io_id'])
            $item_option .= '('.$row['ct_option'].')';

        die($item_option." 의 재고수량이 부족합니다.\n\n현재 재고수량 : " . number_format($it_stock_qty) . " 개");
    }
}

die("");