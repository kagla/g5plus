<?php
$sub_menu = '400430';
include_once('./_common.php');
require_once(G5_LIB_PATH.'/shop_claim.lib.php');

auth_check_menu($auth, $sub_menu, 'r');

$claim = shop_claim_ready() ? shop_claim_get(isset($_GET['cm_id']) ? (int)$_GET['cm_id'] : 0) : null;
if (!$claim) alert('신청 내역이 없습니다.', './claimlist.php');

$types = shop_claim_types();
$set = shop_claim_config();
$type = $claim['cm_type'];
$status = $claim['cm_status'];
$is_open = shop_claim_is_open($claim);
$od = shop_claim_order($claim['od_id']);
if (!$od) $od = array();
$fault = shop_claim_is_fault($claim);
$rows = $is_open && $od ? shop_claim_check_items($claim) : null;
$calc = $is_open && $od && $status !== 'check' ? shop_claim_calc($od, $type, $claim['cm_items'], $fault) : null;
$mode = $calc && $type !== 'exchange' ? shop_claim_refund_mode($od, $calc) : '';
$short = $status === 'receive' && $type === 'exchange' && $rows ? shop_claim_short($claim, $rows) : array();
$late = shop_claim_late_days($claim);
// 같은 주문에 환불됐는지 확인하지 못한 다른 신청이 있으면 환불하거나 교환품을 보낼 수 없다.
$checking = $rows && ($status === 'receive' || ($status === 'request' && $type === 'cancel')) ? shop_claim_checking($claim['od_id'], $claim['cm_id']) : null;
$changed = $status === 'check' && shop_claim_is_changed($claim);
$can_write = $is_admin === 'super' || (isset($auth[$sub_menu]) && strpos($auth[$sub_menu], 'w') !== false);
$account = trim($claim['cm_bank'].' '.$claim['cm_bank_account'].' '.$claim['cm_bank_holder']);

// 이미 보낸 상품의 취소 신청인지
$sent = false;
if ($type === 'cancel' && $is_open && !$rows) {
    $ids = array();
    foreach ($claim['cm_items'] as $item) $ids[] = (int)$item['ct_id'];
    $row = sql_fetch(" select count(*) as cnt from {$g5['g5_shop_cart_table']} where od_id = '{$claim['od_id']}' and ct_id in (".implode(',', $ids).") and ct_status in ('배송', '완료') ");
    $sent = $row['cnt'] > 0;
}
// 지워진 상품은 재고에 다시 넣을 수 없다.
$gone = array();
foreach ($claim['cm_items'] as $item) {
    $it = sql_fetch(" select it_id from {$g5['g5_shop_item_table']} where it_id = '".sql_real_escape_string($item['it_id'])."' ");
    if (empty($it['it_id'])) $gone[$item['it_id']] = true;
}
$all_gone = $gone && count($gone) === count(array_unique(array_column($claim['cm_items'], 'it_id')));

$g5['title'] = $types[$type].' 신청'.(!empty($od['od_name']) ? ' · '.get_text($od['od_name']) : '');
include_once(G5_ADMIN_PATH.'/admin.head.php');
add_stylesheet('<link rel="stylesheet" href="'.G5_ADMIN_URL.'/css/claim.css">', 11);

$steps = shop_claim_steps($type);
$at = array_search($status === 'check' ? ($type === 'cancel' ? 'request' : 'receive') : $status, array_keys($steps), true);
$button = function ($act, $text, $class = 'btn_submit', $extra = '') {
    return '<button type="submit" name="act" value="'.$act.'" class="btn '.$class.'" '.$extra.'>'.$text.'</button>';
};
?>
<p class="claim_up"><a href="./claimlist.php">← 취소·반품·교환 목록</a></p>
<div class="claim_two">
<div>
    <?php if ($at !== false) { ?>
    <ol class="claim_steps">
        <?php $i = 0; foreach ($steps as $text) { ?><li class="<?php echo ($i <= $at ? 'on' : '').($i === $at ? ' now' : ''); ?>"<?php echo $i === $at ? ' aria-current="step"' : ''; ?>><?php echo $text; ?></li><?php $i++; } ?>
    </ol>
    <?php } ?>

    <section class="claim_sec">
        <h2>상품</h2>
        <?php foreach ($claim['cm_items'] as $item) { ?>
        <div class="claim_item">
            <span class="claim_img"><?php echo get_it_image($item['it_id'], 60, 60); ?></span>
            <div>
                <strong><?php echo shop_claim_h($item['name']); ?></strong>
                <small><?php if ($item['option'] !== $item['name']) echo get_cart_option_badge($item['io_type'], $item['io_id']).shop_claim_h($item['option']).' · '; ?><?php echo number_format($item['qty']); ?>개 · <?php echo number_format($item['price'] * $item['qty']); ?>원</small>
                <?php if ($type === 'exchange') { ?><small>바꿀 상품 <b><?php echo $item['to_id'] === $item['io_id'] ? '같은 상품' : shop_claim_h($item['to_option']); ?></b></small><?php } ?>
                <?php if (isset($gone[$item['it_id']])) { ?><small>삭제된 상품</small><?php } ?>
            </div>
        </div>
        <?php } ?>
    </section>

    <section class="claim_sec">
        <h2>이유</h2>
        <p><b><?php echo shop_claim_reason_text($claim); ?></b></p>
        <?php if ($claim['cm_text'] !== '') { ?><p><?php echo nl2br(shop_claim_h($claim['cm_text'])); ?></p><?php } ?>
        <?php if ($claim['cm_photos']) { ?><p class="claim_photos"><?php foreach ($claim['cm_photos'] as $n => $file) { $url = shop_claim_h(G5_DATA_URL.'/'.$file); ?><a href="<?php echo $url; ?>" target="_blank"><img src="<?php echo $url; ?>" alt="고객이 올린 사진 <?php echo $n + 1; ?>"></a><?php } ?></p><?php } ?>
    </section>

    <section class="claim_sec">
        <h2>주문</h2>
        <dl class="claim_kv">
            <dt>주문번호</dt><dd><?php echo $od ? '<a href="./orderform.php?od_id='.$od['od_id'].'">'.$od['od_id'].'</a>' : $claim['od_id'].' (삭제된 주문)'; ?></dd>
            <?php if ($od) { ?>
            <dt>연락처</dt><dd><?php echo shop_claim_h($od['od_hp'] ? $od['od_hp'] : $od['od_tel']); ?></dd>
            <dt>결제</dt><dd><?php echo get_text(check_pay_name_replace($od['od_settle_case'], $od)); ?> · <?php echo number_format($od['od_receipt_price']); ?>원<?php if ($od['od_receipt_point']) echo ' · 포인트 '.number_format($od['od_receipt_point']).'점'; ?><?php if ($od['od_refund_price']) echo ' · 환불한 금액 '.number_format($od['od_refund_price']).'원'; ?></dd>
            <?php } ?>
            <?php if ($account !== '') { ?><dt>환불 계좌</dt><dd><?php echo shop_claim_h($account); ?></dd><?php } ?>
            <dt>신청</dt><dd><?php echo $claim['cm_time']; ?></dd>
            <?php if ($type !== 'cancel') { ?><dt>배송비</dt><dd><?php echo $fault ? '판매자 부담' : '고객 부담'; ?></dd><?php } ?>
            <?php if ($claim['cm_invoice'] !== '') { ?><dt>고객 송장</dt><dd><?php echo shop_claim_h($claim['cm_company'].' '.$claim['cm_invoice']); ?> <?php echo get_delivery_inquiry($claim['cm_company'], $claim['cm_invoice']); ?></dd><?php } ?>
        </dl>
    </section>

    <section class="claim_sec">
        <h2>처리 기록</h2>
        <p class="claim_log"><?php echo nl2br(shop_claim_h(trim($claim['cm_history']))); ?></p>
    </section>
</div>

<aside class="claim_act">
<form name="fclaim" id="fclaim" method="post" action="./claimformupdate.php">
    <input type="hidden" name="cm_id" value="<?php echo $claim['cm_id']; ?>">
    <input type="hidden" name="was" value="<?php echo $status; ?>">
    <input type="hidden" name="token" value="">

<?php
// 환불 금액과 확인 단추. 취소와 반품에서 함께 쓴다.
$refund_box = function () use ($claim, $od, $calc, $mode, $type, $account, $gone, $all_gone, $fault, $button) {
    $discount = $calc['discount'];
?>
    <dl class="claim_sum">
        <div><dt>상품 금액</dt><dd><?php echo number_format($calc['goods']); ?>원</dd></div>
        <?php if ($discount) { ?><div><dt>할인받은 금액</dt><dd>−<?php echo number_format($discount); ?>원</dd></div><?php } ?>
        <?php if ($calc['send']) { ?><div><dt>처음에 낸 배송비</dt><dd><?php echo number_format($calc['send']); ?>원</dd></div><?php } ?>
        <?php if ($calc['max'] < $calc['goods'] - $discount + $calc['send']) { ?><div><dt>남은 결제 금액까지만</dt><dd><?php echo number_format($calc['max']); ?>원</dd></div><?php } ?>
    </dl>
    <?php if ($type === 'return') { ?>
    <p><label for="fee">뺄 배송비</label><span class="claim_unit"><input type="text" name="fee" id="fee" value="<?php echo $calc['fee']; ?>" class="frm_input" inputmode="numeric" autocomplete="off"> 원</span></p>
    <?php } ?>
    <dl class="claim_sum"><div class="total"><dt>환불할 금액</dt><dd data-refund><?php echo number_format($calc['refund']); ?>원</dd></div></dl>
    <?php if ($calc['point']) { ?><p class="claim_note">이 가운데 <?php echo number_format($calc['point']); ?>점은 포인트로 돌아갑니다. 배송비를 바꾸면 포인트부터 줄어듭니다.</p><?php } ?>
    <?php if ($claim['cm_soldout'] !== '') { ?><p class="claim_note">품절 때문에 교환에서 바뀐 신청이라 배송비를 빼지 않았습니다. 고객이 교환 배송비를 이미 냈다면 따로 돌려주세요.</p><?php } ?>
    <?php if ($mode === 'bank' && $account === '') { ?><p class="claim_note claim_stop"><b>이 신청에는 환불 계좌가 없습니다</b><br>고객에게 은행, 계좌번호, 예금주를 따로 확인해 직접 보내야 합니다. 환불 처리를 눌러도 돈은 나가지 않습니다.</p><?php } ?>
    <?php if ($gone && $type === 'return') { ?><p class="claim_note">삭제된 상품은 재고에 넣지 않습니다.</p><?php } ?>
    <?php if ($type === 'return' && !$all_gone) { ?><label class="claim_check"><input type="checkbox" name="restock" value="1"<?php echo $fault && $claim['cm_soldout'] === '' ? '' : ' checked'; ?>> 받은 상품을 재고에 다시 넣기</label><?php } ?>
    <input type="hidden" name="max" value="<?php echo $calc['max']; ?>">
    <input type="hidden" name="refund_before" value="<?php echo (int)$od['od_refund_price']; ?>">
    <?php if ($mode === 'wait') { ?>
    <p class="claim_note claim_stop">계좌이체로 결제한 주문은 결제한 다음 날부터 일부 금액을 환불할 수 있습니다.</p>
    <?php } else { ?>
    <button type="button" class="btn btn_submit" data-open="sure"><span data-refund><?php echo number_format($calc['refund']); ?>원</span> <?php echo $mode === 'bank' || $mode === 'hand' ? '환불 처리' : '환불하기'; ?></button>
    <?php $late = $mode === 'hand' && $od['od_settle_case'] === '휴대폰' && substr($od['od_receipt_time'], 0, 7) < substr(G5_TIME_YMD, 0, 7); ?>
    <div class="claim_box" id="sure" hidden>
        <p class="claim_note claim_stop"><?php if ($mode === 'bank') { ?><b><?php echo $account !== '' ? shop_claim_h($account) : '고객 계좌'; ?>(으)로 <span data-refund><?php echo number_format($calc['refund']); ?>원</span>을 보냈나요?</b><br>여기에서 돈을 보내지는 않습니다. 은행에서 보낸 뒤 눌러 주세요.
            <?php } elseif ($late) { ?><b>고객에게 <span data-refund><?php echo number_format($calc['refund']); ?>원</span>을 보냈나요?</b><br>결제한 달이 지난 휴대폰 결제는 결제사에서 취소되지 않습니다. 고객 계좌로 보낸 뒤 눌러 주세요.
            <?php } elseif ($mode === 'hand') { ?><b>결제사 관리자 화면에서 <span data-refund><?php echo number_format($calc['refund']); ?>원</span>을 취소했나요?</b><br>이 결제 방법은 여기에서 일부 금액을 취소할 수 없습니다. 결제사에서 취소하거나 고객 계좌로 보낸 뒤 눌러 주세요.
            <?php } else { ?><b><span data-refund><?php echo number_format($calc['refund']); ?>원</span>을 환불할까요?</b><br><?php echo $mode === 'none' ? '돌려줄 결제 금액이 없어 주문만 바꿉니다.' : '결제사에서 바로 취소되며 되돌릴 수 없습니다.'; ?><?php } ?></p>
        <?php echo $button('refund', $mode === 'bank' || $late ? '보냈습니다' : ($mode === 'hand' ? '취소했습니다' : '네, 환불합니다')); ?>
        <button type="button" class="btn btn_02" data-close="sure">취소</button>
    </div>
    <?php }
};

// 거절하는 이유를 적는 칸
$reject_box = function ($text, $got = false) use ($button) { ?>
    <button type="button" class="btn claim_red" data-open="no"><?php echo $text; ?></button>
    <div class="claim_box" id="no" hidden>
        <label for="why">거절하는 이유</label>
        <textarea name="why" id="why" maxlength="1000" placeholder="고객에게 그대로 보입니다"></textarea>
        <?php if ($got) { ?><label for="back_invoice">되돌려 보낸 송장 번호</label><input type="text" name="back_invoice" id="back_invoice" class="frm_input" maxlength="50" autocomplete="off" placeholder="택배사와 번호. 비워도 됩니다"><?php } ?>
        <?php echo $button('reject', '거절하기', 'claim_red'); ?>
        <button type="button" class="btn btn_02" data-close="no">취소</button>
    </div>
<?php };

if ($is_open && !$can_write) { ?>
    <h2>보기만 할 수 있습니다</h2><p class="claim_note">이 메뉴의 쓰기 권한이 있어야 처리할 수 있습니다.</p>
<?php } elseif ($checking) { ?>
    <h2>먼저 확인할 신청이 있습니다</h2>
    <p class="claim_note claim_stop"><b>같은 주문의 <?php echo $types[$checking['cm_type']]; ?> 신청 <?php echo $checking['cm_id']; ?>번이 환불됐는지 아직 모릅니다</b><br>그 신청을 먼저 확인해야 이 신청을 처리할 수 있습니다. 먼저 처리하면 두 신청의 수량과 금액이 어긋날 수 있습니다.</p>
    <p><a href="./claimform.php?cm_id=<?php echo $checking['cm_id']; ?>" class="btn btn_submit">확인할 신청 보기</a></p>
<?php } elseif ($changed) { ?>
    <h2>직접 맞춰 주세요</h2>
    <p class="claim_note claim_stop"><b>이 신청을 보류한 뒤 주문이 바뀌었습니다</b><br>자동으로 처리하면 나중에 끝난 환불의 수량과 금액이 지워질 수 있어 멈췄습니다. 주문은 그대로입니다.</p>
    <p class="claim_note">결제사 관리자 화면에서 이 신청의 <?php if (!empty($claim['cm_undo']['calc'])) echo number_format($claim['cm_undo']['calc']['cash']).'원이 '; ?>환불됐는지 먼저 확인하세요. 아래 단추를 누르면 주문은 바꾸지 않고 신청만 닫습니다. 그 뒤 <a href="./orderform.php?od_id=<?php echo $claim['od_id']; ?>">주문서</a>에서 상품 상태와 환불 금액을 맞추세요.</p>
    <?php if ($claim['cm_answer'] !== '') { ?><p class="claim_note">받은 내용: <?php echo shop_claim_h($claim['cm_answer']); ?></p><?php } ?>
    <?php echo $button('manual', '주문서에서 직접 맞추기', 'btn_submit', 'data-ask="결제사 취소 내역을 확인했나요? 주문은 바꾸지 않고 신청만 닫습니다."'); ?>
<?php } elseif ($status === 'check') { $c = $claim['cm_undo']['calc']; ?>
    <h2>환불됐는지 확인해 주세요</h2>
    <p class="claim_note claim_stop"><b>결제사의 답을 받지 못했습니다</b><br><?php echo number_format($c['cash']); ?>원이 이미 환불됐을 수도 있습니다. 두 번 환불하지 않도록 결제사 관리자 화면에서 먼저 확인하세요. 확인하기 전에는 이 주문의 상품과 금액을 바꿀 수 없습니다.</p>
    <?php if ($claim['cm_answer'] !== '') { ?><p class="claim_note">받은 내용: <?php echo shop_claim_h($claim['cm_answer']); ?></p><?php } ?>
    <?php echo $button('paid', '환불된 것을 확인함'); ?>
    <?php echo $button('retry', '환불 안 됨, 다시 하기', 'btn_02', 'data-ask="결제사 관리자 화면에서 환불되지 않은 것을 확인했나요?"'); ?>
<?php } elseif ($is_open && $sent) { ?>
    <h2>이미 보낸 상품입니다</h2>
    <p class="claim_note">주문이 배송으로 바뀐 뒤라 취소할 수 없습니다. 고객에게 받은 뒤 반품으로 신청하라고 알립니다.</p>
    <?php echo $button('sent', '이미 보냈다고 알리기'); ?>
<?php } elseif ($is_open && !$rows) { ?>
    <h2>주문이 바뀌었습니다</h2>
    <p class="claim_note claim_stop">신청한 상품이 주문에 없거나 상태가 달라졌습니다. 주문서를 확인하고 신청을 닫아 주세요.</p>
    <?php echo $button('close', '신청 닫기', 'claim_red'); ?>
<?php } elseif ($status === 'request' && $type === 'cancel') { ?>
    <h2>취소해도 될까요?</h2>
    <p class="claim_note">아직 보내지 않은 상품입니다. 환불하면 재고가 돌아옵니다.</p>
    <?php $refund_box(); ?>
    <?php echo $button('sent', '이미 보냈음', 'claim_red', 'data-ask="고객에게 이미 보냈다고 알리고 신청을 거절할까요?"'); ?>
    <?php $reject_box('거절'); ?>
<?php } elseif ($status === 'request') { ?>
    <h2><?php echo $types[$type]; ?>을 받을까요?</h2>
    <?php if ($set['address'] === '') { ?>
    <p class="claim_note claim_stop">고객이 물건을 보낼 주소가 없습니다. <a href="./claimconfig.php">신청 설정</a>에서 반품 받을 주소를 먼저 적어 주세요.</p>
    <?php } else { ?>
    <p class="claim_note">승인하면 고객에게 반품 주소와 송장 입력칸이 보입니다.</p>
    <?php echo $button('approve', '승인'); ?>
    <?php } ?>
    <?php $reject_box('거절'); ?>
<?php } elseif ($status === 'approve') { ?>
    <h2>물건을 기다리는 중</h2>
    <p class="claim_note"><?php if ($late) { ?><b><?php echo $claim['cm_invoice'] !== '' ? '고객이 보낸 지' : '승인한 지'; ?> <?php echo $late; ?>일이 지났습니다</b><br><?php } ?>
        <?php if ($claim['cm_invoice'] !== '') { ?><b>고객이 보낸 송장</b><br><?php echo shop_claim_h($claim['cm_company'].' '.$claim['cm_invoice']); ?> <?php echo get_delivery_inquiry($claim['cm_company'], $claim['cm_invoice']); ?>
        <?php } else { ?>고객이 아직 송장 번호를 넣지 않았습니다. 물건이 먼저 와도 받음을 누를 수 있습니다.<?php } ?></p>
    <?php echo $button('receive', '물건 받음'); ?>
    <?php echo $button('close', '신청 닫기', 'claim_red', 'data-ask="물건이 오지 않아 신청을 닫을까요?"'); ?>
<?php } elseif ($status === 'receive' && $type === 'exchange' && $short) { ?>
    <h2>바꿔 줄 상품이 없습니다</h2>
    <p class="claim_note claim_stop"><b><?php echo shop_claim_h(implode(', ', $short)); ?> 품절</b><br>신청할 때는 있었지만 지금 재고가 모자랍니다. 고객과 먼저 이야기하고 고르세요.</p>
    <?php echo $button('toreturn', '환불로 바꾸기', 'btn_submit', 'data-ask="교환을 환불로 바꿀까요? 배송비는 빼지 않습니다."'); ?>
    <p class="claim_note">재고가 들어왔다면 <a href="./itemstocklist.php">상품재고관리</a>나 <a href="./optionstocklist.php">상품옵션재고관리</a>에서 수량을 늘린 뒤 이 화면을 다시 여세요.</p>
<?php } elseif ($status === 'receive' && $type === 'exchange') { ?>
    <h2>교환품 보내기</h2>
    <?php if ($calc['fee']) { ?><p class="claim_note">교환 배송비 <b><?php echo number_format($calc['fee']); ?>원</b>이 들어왔는지 먼저 확인하세요.</p><?php } ?>
    <p><label for="company">택배사</label><select name="company" id="company"><?php echo get_delivery_company($od['od_delivery_company']); ?></select></p>
    <p><label for="invoice">새 송장 번호</label><input type="text" name="invoice" id="invoice" class="frm_input" maxlength="50" autocomplete="off"></p>
    <?php if (!$all_gone) { ?><label class="claim_check"><input type="checkbox" name="restock" value="1"<?php echo $fault ? '' : ' checked'; ?>> 받은 상품을 재고에 다시 넣기</label><?php } ?>
    <?php echo $button('ship', '교환품 보냄'); ?>
    <?php $reject_box('교환하지 않기', true); ?>
<?php } elseif ($status === 'receive') { ?>
    <h2>환불 금액</h2>
    <?php $refund_box(); ?>
    <?php $reject_box('환불하지 않기', true); ?>
    <p class="claim_tip">물건을 받은 날부터 3영업일 안에 환불해야 합니다. 받은 날은 <?php echo substr($claim['cm_got_time'], 0, 10); ?>입니다.</p>
<?php } elseif ($status === 'done') { ?>
    <h2>끝났습니다</h2>
    <p class="claim_note claim_good"><?php if ($type === 'exchange') { ?>교환품 송장 <?php echo shop_claim_h($claim['cm_out_company'].' '.$claim['cm_out_invoice']); ?>
        <?php } else { echo number_format($claim['cm_refund']).'원 환불'; if ($claim['cm_refund_point']) echo ' (포인트 '.number_format($claim['cm_refund_point']).'점 포함)'; if ($claim['cm_fee']) echo '<br>반품 배송비 '.number_format($claim['cm_fee']).'원을 뺐습니다.'; } ?></p>
<?php } else { ?>
    <h2><?php echo $status === 'reject' ? '거절했습니다' : ($status === 'close' ? '닫은 신청입니다' : '고객이 거둬들였습니다'); ?></h2>
    <?php if ($claim['cm_answer'] !== '') { ?><p class="claim_note"><?php echo nl2br(shop_claim_h($claim['cm_answer'])); ?><?php if ($claim['cm_out_invoice'] !== '') echo '<br>되돌려 보낸 송장 '.shop_claim_h($claim['cm_out_invoice']); ?></p><?php } ?>
<?php } ?>
</form>
</aside>
</div>

<script>
(function () {
    var form = document.getElementById('fclaim'), fee = form.elements.fee, max = form.elements.max ? +form.elements.max.value : 0, done = false;
    function money() {
        var n = Math.min(max, +fee.value.replace(/\D/g, '') || 0);
        form.querySelectorAll('[data-refund]').forEach(function (e) { e.textContent = (max - n).toLocaleString('ko-KR') + '원'; });
    }
    if (fee) fee.addEventListener('input', money);
    form.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) return;
        var id = b.dataset.open || b.dataset.close;
        if (id) {
            var box = document.getElementById(id), open = !!b.dataset.open;
            box.hidden = !open;
            form.querySelector('[data-open="' + id + '"]').hidden = open;
            if (fee && id === 'sure') fee.readOnly = open;
            var first = box.querySelector('textarea, button');
            if (open && first) first.focus();
        }
    });
    // 빠진 칸 옆에 무엇이 필요한지 보여 준다.
    function stop(e, field, text) {
        e.preventDefault();
        field.setCustomValidity(text);
        field.reportValidity();
        field.addEventListener('input', function () { field.setCustomValidity(''); }, { once: true });
    }
    form.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });
    form.addEventListener('submit', function (e) {
        var b = e.submitter, need = { reject: 'why', ship: 'invoice' }[b && b.value];
        if (done || !b) return e.preventDefault();
        if (need && !form.elements[need].value.trim()) return stop(e, form.elements[need], need === 'why' ? '거절하는 이유를 적어 주십시오.' : '송장 번호를 적어 주십시오.');
        if (b.value === 'ship' && !form.elements.company.value) return stop(e, form.elements.company, '택배사를 골라 주십시오.');
        if (b.dataset.ask && !confirm(b.dataset.ask)) return e.preventDefault();
        // 누른 단추의 값은 단추를 막으면 보내지지 않으므로 따로 넣는다.
        var act = document.createElement('input');
        act.type = 'hidden'; act.name = 'act'; act.value = b.value;
        form.appendChild(act);
        done = true;
        setTimeout(function () { form.querySelectorAll('button').forEach(function (x) { x.disabled = true; }); }, 0);
    });
    window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
})();
</script>
<?php
include_once(G5_ADMIN_PATH.'/admin.tail.php');
