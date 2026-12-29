<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('member').'/style.css">', 0);
?>

<!-- 비회원 주문 비밀번호 다시 정하기 { -->
<div id="pw_confirm" class="mbskin pw_order">
    <?php if ($od) { // 메일로 받은 링크 ?>
    <p>주문서번호 <?php echo $od['od_id']; ?><br>새로 쓸 비밀번호를 입력해 주세요.</p>

    <form name="forderpassword" action="<?php echo $action_url; ?>" onsubmit="return forderpassword_submit(this);" method="post" autocomplete="off">
    <input type="hidden" name="od_id" value="<?php echo $od['od_id']; ?>">
    <input type="hidden" name="token" value="<?php echo get_text($token); ?>">
    <fieldset>
        <label for="od_pwd" class="sound_only">새 비밀번호<strong> 필수</strong></label>
        <input type="password" name="od_pwd" id="od_pwd" required minlength="8" autocomplete="new-password" class="frm_input required" placeholder="새 비밀번호 (8글자 이상)">
        <label for="od_pwd_re" class="sound_only">새 비밀번호 확인<strong> 필수</strong></label>
        <input type="password" name="od_pwd_re" id="od_pwd_re" required autocomplete="new-password" class="frm_input required" placeholder="새 비밀번호 확인">
        <button type="submit" class="btn_submit">비밀번호 바꾸기</button>
    </fieldset>
    </form>
    <?php } else { ?>
    <p>주문할 때 적은 이메일로<br>새 비밀번호를 정할 링크를 보냅니다.</p>

    <form name="forderpassword" action="<?php echo $action_url; ?>" onsubmit="return forderpassword_submit(this);" method="post" autocomplete="off">
    <fieldset>
        <label for="od_id" class="sound_only">주문서번호<strong> 필수</strong></label>
        <input type="text" name="od_id" id="od_id" required class="frm_input required" placeholder="주문서번호">
        <label for="od_email" class="sound_only">이메일<strong> 필수</strong></label>
        <input type="email" name="od_email" id="od_email" required maxlength="100" class="frm_input required" placeholder="주문할 때 적은 이메일">
        <?php echo $captcha_html; ?>
        <button type="submit" class="btn_submit">메일 받기</button>
    </fieldset>
    </form>
    <a href="<?php echo htmlspecialchars($inquiry_url, ENT_QUOTES, 'UTF-8'); ?>" class="pw_back">주문조회로 돌아가기</a>
    <?php } ?>
</div>

<script>
function forderpassword_submit(f)
{
    if (f.od_pwd && f.od_pwd.value != f.od_pwd_re.value) {
        alert("새 비밀번호와 비밀번호 확인이 다릅니다.");
        f.od_pwd_re.focus();
        return false;
    }
    <?php echo $captcha_js; ?>
    return true;
}
</script>
<!-- } 비회원 주문 비밀번호 다시 정하기 끝 -->
