<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 주문 상세 맨 위에 보이는 취소·반품·교환 신청 내역. 신청이 없으면 아무것도 보이지 않는다.
add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('css/claim.css').'">', 10);
if (!$claim_list) return;

$claim_types = shop_claim_types();
$claim_set = shop_claim_config();
$claim_token = g5_get_form_token('shop_claim_view', $od['od_id']);
$claim_hidden = '<input type="hidden" name="token" value="'.$claim_token.'"><input type="hidden" name="od_id" value="'.$od['od_id'].'">';
?>
<div id="claim">
<?php foreach ($claim_list as $claim) {
    $type = $claim['cm_type'];
    $status = $claim['cm_status'];
    $fault = shop_claim_is_fault($claim);
    $open = shop_claim_is_open($claim);
    $steps = shop_claim_steps($type);
    $now = $status === 'check' ? ($type === 'cancel' ? 'request' : 'receive') : $status;
    $at = array_search($now, array_keys($steps), true);
    $calc = $open && $status !== 'check' ? shop_claim_calc($od, $type, $claim['cm_items'], $fault, null) : null;
    $label = shop_claim_label($claim);
?>
    <section class="claim_card">
        <div class="claim_head">
            <h2><?php echo $claim_types[$type]; ?> 신청</h2>
            <?php if ($at === false) { ?><span class="claim_tag claim_<?php echo $label[1]; ?>"><?php echo $label[0]; ?></span><?php } ?>
        </div>
        <?php if ($at !== false) { ?>
        <ol class="claim_steps">
            <?php $i = 0; foreach ($steps as $text) { ?>
            <li class="<?php echo ($i <= $at ? 'on' : '').($i === $at ? ' now' : ''); ?>"<?php echo $i === $at ? ' aria-current="step"' : ''; ?>><?php echo $text; ?></li>
            <?php $i++; } ?>
        </ol>
        <?php } ?>
        <?php foreach ($claim['cm_items'] as $item) { $image = get_it_image($item['it_id'], 64, 64); ?>
        <div class="claim_item">
            <span class="claim_img"><?php echo $image; ?></span>
            <div>
                <strong><?php echo shop_claim_h($item['name']); ?></strong>
                <small><?php if ($item['option'] !== $item['name']) echo get_cart_option_badge($item['io_type'], $item['io_id']).shop_claim_h($item['option']).' · '; ?><?php echo number_format($item['qty']); ?>개</small>
                <?php if ($type === 'exchange') { ?><small>바꿀 상품 <b><?php echo $item['to_id'] === $item['io_id'] ? '같은 상품' : shop_claim_h($item['to_option']); ?></b></small><?php } ?>
                <small><?php echo number_format($item['price'] * $item['qty']); ?>원</small>
            </div>
        </div>
        <?php } ?>

        <?php if ($calc && $type !== 'exchange') { ?>
        <p class="claim_money">환불 예정 금액 <b><?php echo number_format($calc['refund']); ?>원</b><?php if ($calc['point']) echo ' (포인트 '.number_format($calc['point']).'점 포함)'; ?></p>
        <?php } ?>

        <?php if ($status === 'request') { ?>
            <p class="claim_note">판매자가 확인하고 있습니다. <?php echo $type === 'cancel' ? '이미 보낸 상품이면 반품으로 바꿔 신청해야 합니다.' : '승인되기 전에는 물건을 보내지 마세요.'; ?></p>
        <?php } elseif ($status === 'approve' && $claim['cm_invoice'] === '') { ?>
            <p class="claim_note"><b>이 주소로 보내 주세요</b><br><?php echo shop_claim_h($claim['cm_address']); ?></p>
            <?php if ($type === 'exchange' && $calc['fee']) { ?>
            <p class="claim_note"><b>교환 배송비 <?php echo number_format($calc['fee']); ?>원</b><br><?php echo $default['de_bank_use'] && trim($default['de_bank_account']) !== '' ? nl2br(shop_claim_h(trim($default['de_bank_account']))) : '보내실 계좌는 고객센터에서 알려 드립니다.'; ?></p>
            <?php } ?>
            <form method="post" action="<?php echo G5_SHOP_URL; ?>/claimupdate.php" class="claim_send">
                <?php echo $claim_hidden; ?>
                <input type="hidden" name="act" value="invoice"><input type="hidden" name="cm_id" value="<?php echo $claim['cm_id']; ?>">
                <div><label for="company_<?php echo $claim['cm_id']; ?>">택배사</label>
                    <select name="company" id="company_<?php echo $claim['cm_id']; ?>" required><?php echo str_replace(array('>없음<', '<option value="자체배송" >자체배송</option>'), array('>고르기<', '<option value="직접 전달">직접 전달</option>'), get_delivery_company('')); ?></select></div>
                <div><label for="invoice_<?php echo $claim['cm_id']; ?>">송장 번호</label>
                    <input type="text" name="invoice" id="invoice_<?php echo $claim['cm_id']; ?>" required maxlength="50" inputmode="numeric" autocomplete="off" placeholder="숫자만 입력"></div>
                <button type="submit" class="claim_btn claim_main">송장 번호 보내기</button>
            </form>
        <?php } elseif ($status === 'approve') { ?>
            <p class="claim_note"><b>보낸 송장</b> <?php echo shop_claim_h($claim['cm_company'].' '.$claim['cm_invoice']); ?><br>물건이 도착하면 <?php echo $type === 'exchange' ? '교환품을 보내' : '환불해'; ?> 드립니다. 그만두시려면 고객센터로 연락해 주세요.</p>
        <?php } elseif ($status === 'receive' || $status === 'check') { ?>
            <p class="claim_note"><?php if ($claim['cm_soldout'] !== '') { ?><b><?php echo shop_claim_h($claim['cm_soldout']); ?></b><br>고르신 옵션이 품절되어 환불로 바꿨습니다. 배송비는 빼지 않습니다.<?php } else { echo $type === 'cancel' ? '환불을 확인하고 있습니다.' : '물건을 받아 확인하고 있습니다.'; } ?></p>
        <?php } elseif ($status === 'done' && $type === 'exchange') { ?>
            <p class="claim_note claim_good"><b>교환품을 보냈습니다</b><br><?php echo shop_claim_h($claim['cm_out_company'].' '.$claim['cm_out_invoice']); ?> <?php echo get_delivery_inquiry($claim['cm_out_company'], $claim['cm_out_invoice'], 'dvr_link'); ?></p>
        <?php } elseif ($status === 'done') { $cash = $claim['cm_refund'] - $claim['cm_refund_point']; ?>
            <p class="claim_note claim_good"><b><?php echo number_format($claim['cm_refund']); ?>원 환불했습니다</b><br><?php
                if ($cash > 0) echo $claim['cm_bank_account'] !== '' ? '입력하신 계좌로 보냈습니다.' : '결제사에 따라 며칠 뒤 확인될 수 있습니다.';
                if ($claim['cm_refund_point']) echo ' '.number_format($claim['cm_refund_point']).'점은 포인트로 돌려 드렸습니다.';
                if ($claim['cm_fee']) echo ' 반품 배송비 '.number_format($claim['cm_fee']).'원을 뺐습니다.'; ?></p>
        <?php } elseif ($status === 'reject') { ?>
            <p class="claim_note claim_stop"><b><?php echo $claim['cm_got_time'] ? '물건을 확인했지만 '.($type === 'exchange' ? '교환해' : '환불해').' 드리지 못했습니다' : '신청을 받지 못했습니다'; ?></b><br><?php echo nl2br(shop_claim_h($claim['cm_answer'])); ?>
            <?php if ($claim['cm_out_invoice'] !== '') echo '<br>되돌려 보낸 송장 '.shop_claim_h(trim($claim['cm_out_company'].' '.$claim['cm_out_invoice'])); ?></p>
        <?php } elseif ($status === 'withdraw') { ?>
            <p class="claim_note">신청을 거둬들였습니다. 기간 안에는 다시 신청할 수 있습니다.</p>
        <?php } else { ?>
            <p class="claim_note"><?php echo nl2br(shop_claim_h($claim['cm_answer'])); ?></p>
        <?php } ?>

        <?php if ($status === 'request' || ($status === 'approve' && $claim['cm_invoice'] === '')) { ?>
        <form method="post" action="<?php echo G5_SHOP_URL; ?>/claimupdate.php" onsubmit="return confirm('신청을 거둬들일까요?');">
            <?php echo $claim_hidden; ?>
            <input type="hidden" name="act" value="withdraw"><input type="hidden" name="cm_id" value="<?php echo $claim['cm_id']; ?>">
            <button type="submit" class="claim_btn">신청 거둬들이기</button>
        </form>
        <?php } ?>
    </section>
<?php } ?>
</div>
