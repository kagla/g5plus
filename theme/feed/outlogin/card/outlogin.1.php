<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가
?>
<div class="fd_user">
    <p>로그인하면 글을 쓰고 추천할 수 있습니다.</p>
    <div class="btns">
        <a href="<?php echo G5_BBS_URL ?>/login.php?url=<?php echo $urlencode ?>" class="fd_btn">로그인</a>
        <a href="<?php echo G5_BBS_URL ?>/register.php" class="fd_btn line">회원가입</a>
    </div>
</div>
