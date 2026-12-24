<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.$outlogin_theme_url.'/style.css">', 0);
?>

<!-- 로그인 전 아웃로그인 시작 { -->
<section id="s_ol_before" class="s_ol">
    <h2>마이메뉴</h2>
    <div class="s_ol_btn">
        <a href="<?php echo G5_BBS_URL ?>/login.php?url=<?php echo $urlencode; ?>" class="btn_submit">로그인</a>
        <a href="<?php echo G5_BBS_URL ?>/register.php" class="btn_b03">회원가입</a>
    </div>
</section>
<!-- } 로그인 전 아웃로그인 끝 -->
