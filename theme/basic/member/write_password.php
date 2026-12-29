<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

add_stylesheet('<link rel="stylesheet" href="'.$member_theme_url.'/style.css">', 0);
?>

<!-- 비회원 글 비밀번호 다시 정하기 { -->
<div id="pw_confirm" class="mbskin">
    <h1><?php echo $g5['title'] ?></h1>
    <?php if ($token !== '') { // 메일로 받은 링크 ?>
    <p>새로 쓸 비밀번호를 입력해 주세요.</p>

    <form name="fwritepassword" action="<?php echo $action_url; ?>" onsubmit="return fwritepassword_submit(this);" method="post" autocomplete="off">
    <input type="hidden" name="bo_table" value="<?php echo $bo_table; ?>">
    <input type="hidden" name="wr_id" value="<?php echo (int)$write['wr_id']; ?>">
    <input type="hidden" name="token" value="<?php echo get_text($token); ?>">
    <fieldset>
        <label for="wr_password" class="sound_only">새 비밀번호<strong> 필수</strong></label>
        <input type="password" name="wr_password" id="wr_password" required minlength="8" autocomplete="new-password" class="frm_input required" placeholder="새 비밀번호 (8글자 이상)">
        <label for="wr_password_re" class="sound_only">새 비밀번호 확인<strong> 필수</strong></label>
        <input type="password" name="wr_password_re" id="wr_password_re" required autocomplete="new-password" class="frm_input required" placeholder="새 비밀번호 확인">
        <button type="submit" class="btn_submit">비밀번호 바꾸기</button>
    </fieldset>
    </form>
    <?php } else { ?>
    <p><?php echo $write_kind; ?>을 쓸 때 적은 이메일로 새 비밀번호를 정할 링크를 보냅니다.</p>

    <form name="fwritepassword" action="<?php echo $action_url; ?>" onsubmit="return fwritepassword_submit(this);" method="post" autocomplete="off">
    <input type="hidden" name="bo_table" value="<?php echo $bo_table; ?>">
    <input type="hidden" name="wr_id" value="<?php echo (int)$write['wr_id']; ?>">
    <fieldset>
        <label for="wr_email" class="sound_only">이메일<strong> 필수</strong></label>
        <input type="email" name="wr_email" id="wr_email" required maxlength="100" class="frm_input required" placeholder="<?php echo $write_kind; ?>을 쓸 때 적은 이메일">
        <?php echo $captcha_html; ?>
        <button type="submit" class="btn_submit">메일 받기</button>
        <a href="<?php echo $return_url; ?>" class="pw_back">글로 돌아가기</a>
    </fieldset>
    </form>
    <?php } ?>
</div>

<script>
function fwritepassword_submit(f)
{
    if (f.wr_password && f.wr_password.value != f.wr_password_re.value) {
        alert("새 비밀번호와 비밀번호 확인이 다릅니다.");
        f.wr_password_re.focus();
        return false;
    }
    <?php echo $captcha_js; ?>
    return true;
}
</script>
<!-- } 비회원 글 비밀번호 다시 정하기 끝 -->
