<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가
?>
<div id="ln_user" class="is_guest">
    <a href="<?php echo G5_BBS_URL ?>/login.php?url=<?php echo $urlencode ?>" class="ln_btn">로그인</a>
    <a href="<?php echo G5_BBS_URL ?>/register.php" class="ln_btn line">회원가입</a>
</div>
