<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('css/claim.css').'">', 10);

$is_cancel = $kind === 'cancel';
$claim_js = array('coupon' => $claim_base['coupon'], 'goods' => $claim_base['goods'], 'send' => $claim_base['send'],
    'returnFee' => $claim_set['return_fee'], 'exchangeFee' => $claim_set['exchange_fee'],
    'cash' => max(0, $od['od_receipt_price'] - $od['od_refund_price']) + ($od['mb_id'] ? (int)$od['od_receipt_point'] : 0), 'rest' => 0, 'lines' => array());
$one = 0;
foreach ($claim_lines as $line) if ($line['kind'] === $kind && $line['left'] > 0) $one++;
$late = !$is_cancel; // 마음이 바뀐 경우의 기간이 모두 지났는지
foreach ($claim_lines as $line) if ($line['kind'] === $kind && $line['left'] > 0 && G5_TIME_YMD <= $line['until']) $late = false;
if ($is_cancel) $late = false;
?>
<form name="fclaim" id="claim_form" method="post" action="<?php echo G5_SHOP_URL; ?>/claimupdate.php" enctype="multipart/form-data" autocomplete="off">
<input type="hidden" name="act" value="request">
<input type="hidden" name="token" value="<?php echo $claim_token; ?>">
<input type="hidden" name="od_id" value="<?php echo $od['od_id']; ?>">

<?php if ($is_cancel) { ?>
<input type="hidden" name="type" value="cancel">
<?php } else { ?>
<fieldset class="claim_card">
    <legend>어떻게 해 드릴까요?</legend>
    <div class="claim_seg">
        <label><input type="radio" name="type" value="return" checked><span><b>반품</b><small>돌려주고 환불받기</small></span></label>
        <label><input type="radio" name="type" value="exchange"><span><b>교환</b><small>같은 값의 상품으로 바꾸기</small></span></label>
    </div>
</fieldset>
<?php } ?>

<fieldset class="claim_card">
    <legend>상품 고르기</legend>
    <?php foreach ($claim_lines as $id => $line) {
        if ($line['ct_status'] === '취소' || $line['ct_status'] === '반품' || $line['ct_status'] === '품절') continue;
        $claim_js['rest'] += (int)$line['ct_qty'];
        $able = $line['kind'] === $kind && $line['left'] > 0;
        $name = stripslashes($line['it_name']);
        $options = $able && !$is_cancel ? shop_claim_options($line) : array();
        $can_change = false;
        foreach ($options as $option) $can_change = $can_change || $option['stock'] > 0;
        if ($able) $claim_js['lines'][$id] = array('price' => $line['price'], 'cp' => (int)$line['cp_price'], 'qty' => (int)$line['ct_qty'], 'left' => $line['left'], 'change' => $can_change,
            'late' => !$is_cancel && G5_TIME_YMD > $line['until']);
    ?>
    <div class="claim_item claim_pick" data-id="<?php echo $id; ?>">
        <input type="checkbox" name="ct[]" value="<?php echo $id; ?>" id="ct_<?php echo $id; ?>"<?php echo $able ? ($one === 1 ? ' checked' : '') : ' disabled'; ?>>
        <span class="claim_img"><?php echo get_it_image($line['it_id'], 64, 64); ?></span>
        <div>
            <label for="ct_<?php echo $id; ?>"><strong><?php echo shop_claim_h($name); ?></strong>
            <small><?php if ($line['ct_option'] !== $name) echo get_cart_option_badge($line['io_type'], $line['io_id']).shop_claim_h($line['ct_option']).' · '; ?><?php echo number_format($line['price']); ?>원 · <?php echo number_format($line['ct_qty']); ?>개</small></label>
            <?php if (!$able) { ?><small><?php
                if ($line['used'] > 0) echo '이미 신청한 상품입니다';
                elseif ($line['kind'] === '') echo '아직 신청할 수 없는 상품입니다';
                elseif ($line['kind'] !== $kind) echo $is_cancel ? '이미 보낸 상품입니다. 받으신 뒤 반품으로 신청해 주세요.' : '아직 보내지 않은 상품입니다. 주문 취소로 신청해 주세요.';
                else echo '신청 기간이 지났습니다'; ?></small>
            <?php } else { ?>
            <?php if (!$is_cancel && !$can_change) { ?><small class="claim_nochange" hidden><?php echo $options ? '품절되어 교환할 수 없습니다. 반품은 됩니다.' : '판매가 끝나 교환할 수 없습니다. 반품은 됩니다.'; ?></small><?php } ?>
            <div class="claim_more" hidden>
                <span class="claim_qty"<?php echo $line['left'] > 1 ? '' : ' hidden'; ?>><button type="button" data-step="-1" aria-label="줄이기">−</button><input type="text" name="qty[<?php echo $id; ?>]" value="1" readonly aria-label="수량"><button type="button" data-step="1" aria-label="늘리기">+</button></span>
                <?php if ($can_change) { ?>
                <select name="to[<?php echo $id; ?>]" class="claim_to" aria-label="바꿀 상품" hidden>
                    <?php if (count($options) > 1) { ?><option value="">바꿀 옵션 고르기</option><?php } ?>
                    <?php foreach ($options as $io_id => $option) { ?>
                    <option value="<?php echo md5((string)$io_id); ?>"<?php echo $option['stock'] > 0 ? '' : ' disabled'; ?>><?php echo $option['same'] ? '지금과 같은 상품으로' : shop_claim_h($option['option']); ?><?php echo $option['stock'] > 0 ? '' : ' (품절)'; ?></option>
                    <?php } ?>
                </select>
                <?php } ?>
            </div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>
</fieldset>

<fieldset class="claim_card">
    <legend>이유</legend>
    <?php if ($late) { ?><p class="claim_note">신청 기간 <?php echo $claim_set['days']; ?>일이 지나 불량이거나 다른 상품이 온 경우만 신청할 수 있습니다.</p><?php } ?>
    <div class="claim_reason">
        <?php foreach (shop_claim_reasons($is_cancel ? 'cancel' : 'return') as $key => $row) { ?>
        <label><input type="radio" name="reason" value="<?php echo $key; ?>" data-fault="<?php echo $row[1] ? 1 : 0; ?>" required<?php echo $late && !$row[1] ? ' disabled' : ''; ?>><span><?php echo $row[0]; ?></span><?php if (!$is_cancel) { ?><span class="claim_fee"><?php echo $row[1] ? '배송비 없음' : ''; ?></span><?php } ?></label>
        <?php } ?>
    </div>
    <?php if (!$is_cancel) { ?>
    <label for="claim_text" class="claim_label">자세한 내용</label>
    <textarea name="text" id="claim_text" maxlength="1000" placeholder="적지 않아도 됩니다"></textarea>
    <div class="claim_photo">
        <label>사진 넣기<input type="file" name="photo[]" id="claim_photo" accept="image/jpeg,image/png,image/gif,image/webp" multiple></label>
        <small>3장까지</small>
    </div>
    <?php } ?>
</fieldset>

<?php if ($claim_account) { ?>
<fieldset class="claim_card" id="claim_account">
    <legend>환불받을 계좌</legend>
    <div class="claim_bank">
        <div><label for="claim_bank">은행</label><input type="text" name="bank" id="claim_bank" list="claim_banks" maxlength="50" placeholder="은행 이름">
            <datalist id="claim_banks"><?php foreach (array('국민은행', '신한은행', '우리은행', '하나은행', '농협', '기업은행', '카카오뱅크', '토스뱅크', '케이뱅크', '우체국', '새마을금고', '신협', '수협', 'SC제일은행', '부산은행', 'iM뱅크', '광주은행', '전북은행', '경남은행', '제주은행') as $bank) echo '<option value="'.$bank.'">'; ?></datalist></div>
        <div class="wide"><label for="claim_number">계좌번호</label><input type="text" name="account" id="claim_number" maxlength="50" inputmode="numeric"></div>
        <div><label for="claim_holder">예금주</label><input type="text" name="holder" id="claim_holder" maxlength="50"></div>
    </div>
</fieldset>
<?php } ?>

<section class="claim_card">
    <dl class="claim_sum" id="claim_sum" aria-live="polite"></dl>
    <p class="claim_note" id="claim_feenote" hidden>배송비를 보낼 계좌는 승인할 때 알려 드립니다.</p>
</section>

<button type="submit" class="claim_btn claim_main claim_big" id="claim_submit" disabled><?php echo $is_cancel ? '취소' : '반품'; ?> 신청하기</button>
</form>

<script>
(function () {
    var form = document.getElementById('claim_form'), data = <?php echo json_encode($claim_js); ?>, cancel = <?php echo $is_cancel ? 'true' : 'false'; ?>;
    var won = function (n) { return n.toLocaleString('ko-KR') + '원'; };
    var part = function (amount, some, whole) { return whole <= 0 || some >= whole ? amount : Math.floor(amount * some / whole); };
    var value = function (name) { var e = form.querySelector('[name=' + name + ']:checked, [name=' + name + '][type=hidden]'); return e ? e.value : ''; };
    var row = function (label, text, cls) { return '<div class="' + (cls || '') + '"><dt>' + label + '</dt><dd>' + text + '</dd></div>'; };

    function draw() {
        var type = value('type'), change = type === 'exchange', picked = form.querySelector('[name=reason]:checked'),
            fault = picked && picked.dataset.fault === '1', gross = 0, minus = 0, count = 0, ok = true;
        form.querySelectorAll('.claim_fee').forEach(function (e) {
            if (e.closest('label').querySelector('input').dataset.fault === '0') e.textContent = '배송비 ' + won(change ? data.exchangeFee : data.returnFee);
        });
        form.querySelectorAll('.claim_pick').forEach(function (e) {
            var line = data.lines[e.dataset.id];
            if (!line) return;
            var box = e.querySelector('[type=checkbox]'), more = e.querySelector('.claim_more'), qty = e.querySelector('.claim_qty input'), to = e.querySelector('.claim_to'), no = e.querySelector('.claim_nochange');
            box.disabled = (change && !line.change) || (line.late && !!picked && !fault);
            if (box.disabled) box.checked = false;
            if (no) no.hidden = !change;
            more.hidden = !box.checked;
            if (to) { to.hidden = !change; to.required = change && box.checked; }
            if (!box.checked) return;
            var n = +qty.value, sum = line.price * n, cp = part(line.cp, n, line.qty);
            e.querySelector('[data-step="-1"]').disabled = n < 2;
            e.querySelector('[data-step="1"]').disabled = n >= line.left;
            gross += sum; count += n;
            minus += cp + (data.goods > 0 ? part(data.coupon, sum - cp, data.goods) : 0);
            if (change && !to.value) ok = false;
        });
        var fee = cancel || fault ? 0 : change ? data.exchangeFee : data.returnFee, html, why = !picked ? '이유를 고르면 정해집니다' : fee ? won(fee) : '판매자 부담';
        if (change) {
            html = row('교환 상품', count + '개') + row('교환 배송비', why, 'total' + (picked ? '' : ' small'));
        } else {
            var send = count && count === data.rest && (cancel || fault) ? data.send : 0, max = Math.min(gross - minus + send, data.cash);
            html = row('상품 금액', won(gross)) + (minus ? row('할인받은 금액', '−' + won(minus)) : '') + (send ? row('처음에 내신 배송비', won(send)) : '')
                + (cancel ? '' : row('반품 배송비', (picked && fee ? '−' : '') + why)) + row('환불 예정 금액', won(Math.max(0, max - (picked ? fee : 0))), 'total');
        }
        document.getElementById('claim_sum').innerHTML = html;
        document.getElementById('claim_feenote').hidden = !(change && picked && fee);
        var account = document.getElementById('claim_account');
        if (account) {
            account.hidden = change;
            account.querySelectorAll('input').forEach(function (e) { e.required = !change; if (!change && !e.value.trim()) ok = false; });
        }
        var text = document.getElementById('claim_text'), submit = document.getElementById('claim_submit');
        if (text) text.placeholder = fault ? '어디가 어떻게 잘못되었는지 적어 주세요' : '적지 않아도 됩니다';
        submit.textContent = (cancel ? '취소' : change ? '교환' : '반품') + ' 신청하기';
        submit.disabled = !(count && picked && ok);
    }

    form.addEventListener('click', function (e) {
        var b = e.target.closest('[data-step]');
        if (!b) return;
        var pick = b.closest('.claim_pick'), qty = pick.querySelector('.claim_qty input');
        qty.value = Math.min(data.lines[pick.dataset.id].left, Math.max(1, +qty.value + +b.dataset.step));
        draw();
    });
    form.addEventListener('change', function (e) {
        if (e.target.type === 'file') {
            var box = e.target.closest('.claim_photo'), files = Array.prototype.slice.call(e.target.files);
            box.querySelectorAll('img').forEach(function (i) { URL.revokeObjectURL(i.src); i.remove(); });
            if (files.length > 3) { alert('사진은 3장까지 넣을 수 있습니다.'); e.target.value = ''; files = []; }
            files.forEach(function (f) { var i = new Image(); i.alt = f.name; i.src = URL.createObjectURL(f); box.insertBefore(i, box.firstChild); });
        }
        draw();
    });
    form.addEventListener('input', draw);
    form.addEventListener('submit', function () { setTimeout(function () { document.getElementById('claim_submit').disabled = true; }, 0); });
    window.addEventListener('pageshow', draw);
    draw();
})();
</script>
