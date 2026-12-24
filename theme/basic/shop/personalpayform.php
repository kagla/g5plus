<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 개인결제 화면. PC와 모바일이 함께 쓴다.
// 결제 모듈이 넣는 부분($order_pay)은 접속한 기기에 따라
// shop/personalpayform.sub.php 또는 mobile/shop/personalpayform.sub.php 가 만든다.

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('shop/style.css').'">', 0);
?>

<?php echo $order_pay['before']; ?>

<script src="<?php echo G5_JS_URL; ?>/shop.order-state.js"></script>
<form name="forderform" id="forderform" method="post" action="<?php echo $order_action_url; ?>" autocomplete="off">
<?php echo shop_order_checkout_fields((string)$pp['pp_id'], true); ?>
<input type="hidden" name="pp_id" value="<?php echo $pp['pp_id']; ?>">
<?php echo $order_pay['fields']; ?>

<div id="pv_sod_frm">
    <section class="pesonal sod_left">
        <h2>개인결제정보</h2>

        <div class="tbl_frm01 tbl_wrap">
            <table>
            <tbody>
            <?php if(trim($pp['pp_content'])) { ?>
            <tr>
                <th scope="col" colspan="2">상세내용</th>
            </tr>
            <tr>
                <td colspan="2"><?php echo conv_content($pp['pp_content'], 0); ?></td>
            </tr>
            <?php } ?>
            <tr>
                <th scope="col" colspan="2">결제금액</th>
            </tr>

            <tr>
                <td colspan="2"><?php echo display_price($pp['pp_price']); ?></td>
            </tr>
            <tr>
                <th scope="col"><label for="pp_name">이름<strong class="sound_only"> 필수</strong></label></th>
                <th scope="col"><label for="pp_hp">휴대폰</label></th>
            </tr>
            <tr>
                <td><input type="text" name="pp_name" value="<?php echo get_text($pp['pp_name']); ?>" id="pp_name" required class="required frm_input"></td>
                <td><input type="text" name="pp_hp" value="<?php echo get_text($member['mb_hp']); ?>" id="pp_hp" required class="required frm_input"></td>
            </tr>
            <tr>
                <th scope="col" colspan="2"><label for="pp_email">이메일<strong class="sound_only"> 필수</strong></label></th>
            </tr>
            <tr>
                <td colspan="2"><input type="email" name="pp_email" value="<?php echo $member['mb_email']; ?>" id="pp_email" required class="required frm_input" size="30"></td>
            </tr>
            </tbody>
            </table>
        </div>
    </section>

    <div class="sod_right" id="personal_pay">
        <h2>결제수단</h2>

        <?php if ($settle_cases) { ?>
        <fieldset id="sod_frm_paysel">
            <legend>결제방법 선택</legend>
            <?php foreach ($settle_cases as $key => $row) { ?>
            <input type="radio" id="pp_settle_<?php echo $key; ?>" name="pp_settle_case" value="<?php echo $row['value']; ?>"> <label for="pp_settle_<?php echo $key; ?>" class="lb_icon <?php echo $key; ?>_icon"><?php echo $row['label']; ?></label>
            <?php } ?>
        </fieldset>
        <?php } else { ?>
        <p>결제할 방법이 없습니다.<br>운영자에게 알려주시면 감사하겠습니다.</p>
        <?php } ?>

        <?php echo $order_pay['buttons']; ?>
    </div>
</div>
</form>

<?php echo $order_pay['after']; ?>
