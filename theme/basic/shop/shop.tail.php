<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

$admin = get_admin("super");

// 사용자 화면 우측과 하단을 담당하는 페이지입니다.
// 우측, 하단 화면을 꾸미려면 이 파일을 수정합니다.
?>
        </div>  <!-- } .shop-content 끝 -->
	</div>      <!-- } #container 끝 -->
</div>
<!-- } 전체 콘텐츠 끝 -->

<!-- 하단 시작 { -->
<div id="ft">
    <div id="ft_wr">
        <ul id="ft_link">
            <li><a href="<?php echo get_pretty_url('content', 'company'); ?>">회사소개</a></li>
            <li><a href="<?php echo get_pretty_url('content', 'provision'); ?>">이용약관</a></li>
            <li><a href="<?php echo get_pretty_url('content', 'privacy'); ?>">개인정보처리방침</a></li>
            <li><a href="<?php echo G5_SHOP_URL ?>/itemuselist.php">사용후기</a></li>
            <li><a href="<?php echo G5_SHOP_URL ?>/itemqalist.php">상품문의</a></li>
            <li><a href="<?php echo G5_SHOP_URL ?>/personalpay.php">개인결제</a></li>
        </ul>
        <p id="ft_company">
            <span>회사명 : <?php echo $default['de_admin_company_name']; ?></span>
            <span>대표 : <?php echo $default['de_admin_company_owner']; ?></span>
            <span>주소 : <?php echo $default['de_admin_company_addr']; ?></span>
            <span>사업자등록번호 : <?php echo $default['de_admin_company_saupja_no']; ?></span>
            <span>통신판매업신고번호 : <?php echo $default['de_admin_tongsin_no']; ?></span>
            <?php if ($default['de_admin_buga_no']) echo '<span>부가통신사업신고번호 : '.$default['de_admin_buga_no'].'</span>'.PHP_EOL; ?>
            <span>전화 : <?php echo $default['de_admin_company_tel']; ?></span>
            <span>팩스 : <?php echo $default['de_admin_company_fax']; ?></span>
            <span>개인정보보호책임자 : <?php echo $default['de_admin_info_name']; ?></span>
        </p>
        <?php echo visit(); // 접속자집계 ?>
        <p id="ft_copy">Copyright &copy; <?php echo $default['de_admin_company_name']; ?>. All rights reserved.</p>
    </div>

    <button type="button" id="top_btn"><i class="fa fa-arrow-up" aria-hidden="true"></i><span class="sound_only">상단으로</span></button>
</div>

<?php
$sec = get_microtime() - $begin_time;
$file = $_SERVER['SCRIPT_NAME'];

if ($config['cf_analytics']) {
    echo $config['cf_analytics'];
}
?>

<script src="<?php echo G5_JS_URL; ?>/sns.js"></script>
<script>
jQuery(function($){
    $("#top_btn").on("click", function() {
        $("html, body").animate({scrollTop:0}, 500);
        return false;
    });

    // 화면 맨 위에서는 감춘다.
    $(window).on("scroll", function() {
        $("#top_btn").toggleClass("is_top", $(window).scrollTop() < 200);
    }).trigger("scroll");
});
</script>
<!-- } 하단 끝 -->

<?php
include_once(get_theme_path('tail.sub.php'));