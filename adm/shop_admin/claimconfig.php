<?php
$sub_menu = '400435';
include_once('./_common.php');
require_once(G5_LIB_PATH.'/shop_claim.lib.php');

auth_check_menu($auth, $sub_menu, 'r');

$g5['title'] = '취소·반품·교환 설정';
include_once(G5_ADMIN_PATH.'/admin.head.php');

$set = shop_claim_config();
$can_save = get_config_extra() !== false && shop_claim_ready();
?>
<?php if (!$can_save) { ?>
<div class="local_desc01 local_desc"><p><a href="<?php echo G5_ADMIN_URL; ?>/dbupgrade.php">DB업그레이드</a>를 먼저 해야 쓸 수 있습니다.</p></div>
<?php } ?>
<form name="fclaimconfig" method="post" action="./claimconfigupdate.php">
<input type="hidden" name="token" value="">
<div class="tbl_frm01 tbl_wrap">
    <table>
    <caption><?php echo $g5['title']; ?></caption>
    <tbody>
    <tr>
        <th scope="row">고객 신청 받기</th>
        <td><label><input type="checkbox" name="use" value="1"<?php echo $set['use'] ? ' checked' : ''; ?>> 주문 상세에 신청 단추 보이기</label>
            <span class="frm_info">끄면 고객센터로만 받습니다. 이미 들어온 신청은 그대로 처리할 수 있습니다.</span></td>
    </tr>
    <tr>
        <th scope="row"><label for="days">신청 기간</label></th>
        <td>받은 날부터 <input type="text" name="days" id="days" value="<?php echo $set['days']; ?>" class="frm_input" size="4" inputmode="numeric" required> 일
            <span class="frm_info">법에서 정한 7일보다 짧게 할 수 없습니다. 불량이거나 다른 상품이 온 경우는 받은 날부터 3개월까지 신청할 수 있습니다.</span></td>
    </tr>
    <tr>
        <th scope="row"><label for="return_fee">반품 배송비</label></th>
        <td><input type="text" name="return_fee" id="return_fee" value="<?php echo $set['return_fee']; ?>" class="frm_input" size="9" inputmode="numeric" required> 원
            <span class="frm_info">고객 사정일 때 환불 금액에서 뺍니다. 불량과 오배송은 빼지 않습니다.</span></td>
    </tr>
    <tr>
        <th scope="row"><label for="exchange_fee">교환 배송비</label></th>
        <td><input type="text" name="exchange_fee" id="exchange_fee" value="<?php echo $set['exchange_fee']; ?>" class="frm_input" size="9" inputmode="numeric" required> 원
            <span class="frm_info">고객 사정일 때 왕복 배송비입니다. 고객이 쇼핑몰 입금 계좌로 보냅니다.</span></td>
    </tr>
    <tr>
        <th scope="row"><label for="address">반품 받을 주소</label></th>
        <td><input type="text" name="address" id="address" value="<?php echo shop_claim_h($set['address']); ?>" class="frm_input" size="70" maxlength="250" placeholder="주소, 받는 사람, 전화번호">
            <span class="frm_info">승인한 고객에게만 보입니다. 비어 있으면 반품과 교환을 승인할 수 없습니다.</span></td>
    </tr>
    </tbody>
    </table>
</div>
<div class="btn_fixed_top"><input type="submit" value="저장" class="btn_submit btn" accesskey="s"<?php echo $can_save ? '' : ' disabled'; ?>></div>
</form>
<?php
include_once(G5_ADMIN_PATH.'/admin.tail.php');
