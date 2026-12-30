<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 주문 상품 아래에 보이는 반품·교환 신청 단추. 취소 신청은 결제정보의 영수증 아래에 링크로 보인다.
if (!isset($claim_kinds['return'])) return;
$claim_url = G5_SHOP_URL.'/claim.php?od_id='.$od['od_id'];
$claim_until = $claim_fault_until = '';
$claim_known = true;
foreach ($claim_lines as $line) {
    if ($line['kind'] !== 'return' || $line['left'] < 1) continue;
    $claim_known = $claim_known && $line['known'];
    $claim_until = max($claim_until, $line['until']);
    $claim_fault_until = max($claim_fault_until, $line['fault_until']);
}
$claim_day = function ($ymd) { return (int)substr($ymd, 5, 2).'월 '.(int)substr($ymd, 8, 2).'일'; };
$claim_days = shop_claim_config();
?>
<div class="claim_go">
    <a href="<?php echo $claim_url; ?>" class="claim_btn">반품·교환 신청</a>
    <p><?php
        if (G5_TIME_YMD > $claim_until) echo '신청 기간이 지났습니다. 불량이거나 다른 상품이 왔다면 '.$claim_day($claim_fault_until).'까지 신청할 수 있습니다.';
        else echo '받은 날부터 '.$claim_days['days'].'일 안에 신청할 수 있습니다.'.($claim_known ? ' '.$claim_day($claim_until).'까지입니다.' : '');
    ?></p>
</div>
