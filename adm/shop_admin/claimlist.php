<?php
$sub_menu = '400430';
include_once('./_common.php');
require_once(G5_LIB_PATH.'/shop_claim.lib.php');

auth_check_menu($auth, $sub_menu, 'r');

$g5['title'] = '취소·반품·교환';
include_once(G5_ADMIN_PATH.'/admin.head.php');
add_stylesheet('<link rel="stylesheet" href="'.G5_ADMIN_URL.'/css/claim.css">', 11);

if (!shop_claim_ready()) {
    echo '<div class="local_desc01 local_desc"><p>신청을 저장할 테이블이 아직 없습니다. <a href="'.G5_ADMIN_URL.'/dbupgrade.php">DB업그레이드</a>를 먼저 해 주십시오.</p></div>';
    include_once(G5_ADMIN_PATH.'/admin.tail.php');
    exit;
}

$tabs = array('todo' => '할 일', 'coming' => '오는 중', 'end' => '끝난 것', 'all' => '전체');
$tab = isset($_GET['tab']) && is_string($_GET['tab']) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'todo';
$search_id = isset($_GET['od_id']) && is_string($_GET['od_id']) ? safe_replace_regex($_GET['od_id'], 'od_id') : '';
$counts = array();
foreach ($tabs as $key => $name) $counts[$key] = shop_claim_count($key);

$where = $search_id !== '' ? " c.od_id = '".sql_real_escape_string($search_id)."' " : shop_claim_tab_sql($tab);
$count = sql_fetch(" select count(*) as cnt from {$g5['g5_shop_claim_table']} c where $where ");
$rows = $config['cf_page_rows'];
$total_page = ceil($count['cnt'] / $rows);
$page = max(1, (int)$page);
$from = ($page - 1) * $rows;
// 할 일은 오래 기다린 것부터, 나머지는 새것부터 보여 준다.
$order = $tab === 'todo' && $search_id === '' ? 'asc' : 'desc';
$result = sql_query(" select c.*, o.od_name from {$g5['g5_shop_claim_table']} c left join {$g5['g5_shop_order_table']} o on o.od_id = c.od_id where $where order by c.cm_id $order limit $from, $rows ");
$types = shop_claim_types();
$set = shop_claim_config();
?>
<?php if (!$set['use']) { ?>
<div class="local_desc01 local_desc"><p>지금은 고객의 신청을 받지 않습니다. <a href="./claimconfig.php">신청 설정</a>에서 켤 수 있습니다.</p></div>
<?php } ?>

<?php if ($search_id !== '') { ?>
<p class="local_desc">주문번호 <strong><?php echo $search_id; ?></strong>의 신청 <?php echo (int)$count['cnt']; ?>건입니다. <a href="./claimlist.php">전체 목록</a></p>
<?php } else { ?>
<ul class="anchor">
    <?php foreach ($tabs as $key => $name) { ?>
    <li<?php echo $tab === $key ? ' class="on"' : ''; ?>><a href="./claimlist.php?tab=<?php echo $key; ?>"<?php echo $tab === $key ? ' aria-current="page"' : ''; ?>><?php echo $name; ?> <?php echo number_format($counts[$key]); ?></a></li>
    <?php } ?>
</ul>
<?php } ?>

<div class="tbl_head01 tbl_wrap" id="claim_list">
    <table>
    <caption><?php echo $g5['title']; ?> 목록</caption>
    <thead>
    <tr>
        <th scope="col">상태</th>
        <th scope="col">구분</th>
        <th scope="col">상품</th>
        <th scope="col">주문자</th>
        <th scope="col">이유</th>
        <th scope="col">금액</th>
        <th scope="col">신청</th>
    </tr>
    </thead>
    <tbody>
    <?php for ($i = 0; $row = sql_fetch_array($result); $i++) {
        $claim = shop_claim_row($row);
        $label = shop_claim_label($claim);
        $sum = 0;
        foreach ($claim['cm_items'] as $item) $sum += $item['price'] * $item['qty'];
        $first = $claim['cm_items'][0]['name'].(count($claim['cm_items']) > 1 ? ' 외 '.(count($claim['cm_items']) - 1).'건' : '');
    ?>
    <tr class="bg<?php echo $i % 2; ?>">
        <td><span class="claim_tag claim_<?php echo $label[1]; ?>"><?php echo $label[0]; ?></span></td>
        <td><?php echo $types[$claim['cm_type']]; ?></td>
        <td class="td_left"><a href="./claimform.php?cm_id=<?php echo $claim['cm_id']; ?>"><?php echo shop_claim_h($first); ?></a></td>
        <td><?php echo shop_claim_h($row['od_name']); ?></td>
        <td><?php echo shop_claim_reason_text($claim); ?></td>
        <td class="td_num"><?php echo $claim['cm_type'] === 'exchange' ? '교환' : number_format($claim['cm_status'] === 'done' ? $claim['cm_refund'] : $sum); ?></td>
        <td class="td_datetime"><?php echo substr($claim['cm_time'], 2, 14); ?></td>
    </tr>
    <?php }
    if (!$i) echo '<tr><td colspan="7" class="empty_table">'.($tab === 'todo' && $search_id === '' ? '지금 처리할 신청이 없습니다.' : '신청이 없습니다.').'</td></tr>'; ?>
    </tbody>
    </table>
</div>

<?php echo get_paging($config['cf_write_pages'], $page, $total_page, './claimlist.php?tab='.$tab.($search_id !== '' ? '&amp;od_id='.$search_id : '').'&amp;page='); ?>

<?php
include_once(G5_ADMIN_PATH.'/admin.tail.php');
