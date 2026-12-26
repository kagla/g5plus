<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가
?>
<ul class="t_user">
    <li class="login"><a href="<?php echo G5_BBS_URL ?>/login.php?url=<?php echo $urlencode ?>">로그인</a></li>
    <li class="join"><a href="<?php echo G5_BBS_URL ?>/register.php">회원가입</a></li>
</ul>
