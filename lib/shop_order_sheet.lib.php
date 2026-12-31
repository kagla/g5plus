<?php
if (!defined('_GNUBOARD_')) exit;

// 주문서 번호. 바로구매나 장바구니의 주문하기를 누를 때마다 주문서를 하나 만들고 /shop/orderform/번호 로 연다.
// 목록은 서버 세션에만 두므로 다른 사람이 주소를 열어도 내용이 보이지 않는다. DB 구조는 바꾸지 않는다.
// 번호가 숫자 키가 되면 배열을 줄일 때 다시 매겨지므로 앞에 n 을 붙여 담는다.
//   n번호 => array(cart: 장바구니 번호, direct: 바로구매인지, select: 주문할 장바구니 줄(ct_id))

function shop_order_sheets()
{
    $sheets = get_session('ss_order_sheets');
    return is_array($sheets) ? $sheets : array();
}

function shop_order_sheet_get($no)
{
    $sheets = shop_order_sheets();
    return is_scalar($no) && isset($sheets['n'.$no]) ? $sheets['n'.$no] : null;
}

// 요청한 주소의 주문서 번호. 번호가 없는 예전 주소이면 빈 값
function shop_order_sheet_request()
{
    $no = isset($_GET['sheet']) ? $_GET['sheet'] : '';
    // 서버가 규칙보다 먼저 orderform.php 를 찾으면 번호가 뒤에 붙어 온다.
    if ($no === '' && isset($_SERVER['PATH_INFO'])) $no = trim($_SERVER['PATH_INFO'], '/');
    return is_string($no) && preg_match('/\A[0-9]{1,20}\z/D', $no) ? $no : '';
}

// 주문서 주소. 번호를 넘기지 않으면 지금 다루는 주문서이고, 번호를 모르면 예전 주소를 돌려준다.
function shop_order_sheet_url($no = null, $direct = null)
{
    if ($no === null) $no = get_session('ss_order_sheet');
    if ($direct === null) $direct = get_session('ss_direct');
    if (!is_scalar($no) || !preg_match('/\A[0-9]{1,20}\z/D', (string)$no))
        return G5_SHOP_URL.'/orderform.php'.($direct ? '?sw_direct=1' : '');
    // .htaccess 규칙이 번호 주소를 모르는 서버에서는 번호를 뒤에 붙인다.
    return g5_clean_url_level() > 2 ? G5_SHOP_URL.'/orderform/'.$no : G5_SHOP_URL.'/orderform.php?sheet='.$no;
}

// 주문할 수 있는 줄 가운데 고른 것만 남긴다. $select 가 null 이면 지금 선택된 줄
function shop_order_sheet_rows($cart_id, $select = null)
{
    global $g5;
    $id = sql_escape_string((string)$cart_id);
    $where = $select === null ? "ct_select = '1'" : 'ct_id in ('.implode(',', array_map('intval', $select ? $select : array(0))).')';
    $result = sql_query("select ct_id from {$g5['g5_shop_cart_table']} where od_id = '$id' and ct_status = '쇼핑' and $where order by ct_id");
    $rows = array();
    while ($row = sql_fetch_array($result)) $rows[] = (int)$row['ct_id'];
    return $rows;
}

// 바로구매마다 새 장바구니 번호를 쓴다. 앞서 연 바로구매 주문서는 남겨 두되, 재고를 잡고 있지 않게 선택만 푼다.
function shop_order_sheet_begin_direct()
{
    global $g5;
    $carts = array();
    foreach (shop_order_sheets() as $sheet) if ($sheet['direct']) $carts[] = "'".sql_escape_string($sheet['cart'])."'";
    if ($carts) sql_query("update {$g5['g5_shop_cart_table']} set ct_select = '0' where od_id in (".implode(',', $carts).") and ct_direct = '1' and ct_status = '쇼핑'");
    set_session('ss_cart_direct', get_uniqid());
}

// 선택된 상품으로 주문서를 만들고 번호를 돌려준다. 고른 상품이 없으면 빈 값
function shop_order_sheet_create($direct)
{
    global $g5;
    $direct = (bool)$direct;
    $cart_id = (string)get_session($direct ? 'ss_cart_direct' : 'ss_cart_id');
    $select = $cart_id === '' ? array() : shop_order_sheet_rows($cart_id);
    if (!$select) return '';

    $sheets = shop_order_sheets();
    $sheet = array('cart'=>$cart_id, 'direct'=>$direct, 'select'=>$select);
    // 같은 상품으로 다시 누르면 앞서 만든 번호를 그대로 쓴다.
    $key = array_search($sheet, $sheets, true);
    if ($key === false) {
        $key = 'n'.get_uniqid();
        $sheets[$key] = $sheet;
        // 세션이 끝없이 커지지 않게 오래된 주문서부터 버린다.
        while (count($sheets) > 30) {
            $old = array_shift($sheets);
            if ($old['direct']) sql_query("delete from {$g5['g5_shop_cart_table']} where od_id = '".sql_escape_string($old['cart'])."' and ct_direct = '1' and ct_status = '쇼핑'");
        }
        set_session('ss_order_sheets', $sheets);
    }
    $no = substr($key, 1);
    set_session('ss_order_sheet', $no);
    return $no;
}

// 주문서를 연다. 그 주문서의 상품을 선택해 두고 세션을 맞춘다. 이미 주문했거나 장바구니에서 빠진 상품이 있으면 false
function shop_order_sheet_open($no)
{
    global $g5;
    $sheet = shop_order_sheet_get($no);
    if (!$sheet) return false;
    if (!$sheet['direct']) {
        // 회원 장바구니는 다른 기기에서 열면 번호가 바뀐다. 지금 번호로 맞춘 뒤 같은 줄이 있는지 본다.
        set_cart_id(0);
        $sheet['cart'] = (string)get_session('ss_cart_id');
    }
    if (shop_order_sheet_rows($sheet['cart'], $sheet['select']) !== $sheet['select']) return false;

    $sheets = shop_order_sheets();
    $sheets['n'.$no] = $sheet;
    set_session('ss_order_sheets', $sheets);
    set_session('ss_order_sheet', (string)$no);
    set_session('ss_direct', $sheet['direct'] ? '1' : '');
    if ($sheet['direct']) set_session('ss_cart_direct', $sheet['cart']);
    shop_order_sheet_select($sheet['cart'], $sheet['select']);
    $id = sql_escape_string($sheet['cart']);
    sql_query("update {$g5['g5_shop_cart_table']} set ct_select_time = '".G5_TIME_YMDHIS."' where od_id = '$id' and ct_select = '1' and ct_status = '쇼핑'");
    return true;
}

// 다른 창에서 장바구니를 보거나 담으면 선택이 풀린다. 이 주문서의 상품만 다시 선택한다.
function shop_order_sheet_select($cart_id, $select)
{
    global $g5;
    if (!$select) return;
    $id = sql_escape_string((string)$cart_id);
    $ids = implode(',', array_map('intval', $select));
    sql_query("update {$g5['g5_shop_cart_table']} set ct_select = if(ct_id in ($ids), '1', '0') where od_id = '$id' and ct_status = '쇼핑'");
}

// 주문을 마친 주문서를 목록에서 뺀다.
function shop_order_sheet_forget()
{
    $sheets = shop_order_sheets();
    unset($sheets['n'.get_session('ss_order_sheet')]);
    set_session('ss_order_sheets', $sheets);
    set_session('ss_order_sheet', '');
}
