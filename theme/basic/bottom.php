<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 화면 맨 아래. parts/tail.php 와 parts/shop.tail.php 가 불러온다. 회사 정보는 쇼핑몰설정의 사업자정보를 쓴다.

// 업종 테마는 site.php 의 업체 정보를 쓴다.
if (function_exists('get_site')) {
    include get_theme_path('biz/foot.php');
    if ($config['cf_analytics']) echo $config['cf_analytics'];
    return;
}

$company = defined('G5_USE_SHOP') && G5_USE_SHOP ? array(
    $default['de_admin_company_name'],
    '대표 '.$default['de_admin_company_owner'],
    $default['de_admin_company_addr'],
    '사업자등록번호 '.$default['de_admin_company_saupja_no'],
    '통신판매업신고번호 '.$default['de_admin_tongsin_no'],
    '전화 '.$default['de_admin_company_tel'],
    '개인정보보호책임자 '.$default['de_admin_info_name'],
) : array('회사명', '대표 대표자명', 'OO도 OO시 OO구 OO동 123-45', '사업자등록번호 123-45-67890', '전화 02-123-4567');
?>
<!-- 하단 시작 { -->
<div id="ft">
    <div id="ft_wr">
        <ul id="ft_link">
            <li><a href="<?php echo get_pretty_url('content', 'company'); ?>">회사소개</a></li>
            <li><a href="<?php echo get_pretty_url('content', 'provision'); ?>">이용약관</a></li>
            <li><a href="<?php echo get_pretty_url('content', 'privacy'); ?>">개인정보처리방침</a></li>
            <?php if (defined('_SHOP_')) { ?>
            <li><a href="<?php echo G5_SHOP_URL ?>/itemuselist.php">사용후기</a></li>
            <li><a href="<?php echo G5_SHOP_URL ?>/itemqalist.php">상품문의</a></li>
            <li><a href="<?php echo G5_SHOP_URL ?>/couponzone.php">쿠폰존</a></li>
            <li><a href="<?php echo G5_SHOP_URL ?>/personalpay.php">개인결제</a></li>
            <?php } ?>
        </ul>
        <p id="ft_company"><?php foreach ($company as $text) echo '<span>'.$text.'</span> '; ?></p>
        <div id="ft_visit"><?php echo visit(); // 접속자집계 ?></div>
    </div>

    <button type="button" id="top_btn"><i class="fa fa-arrow-up" aria-hidden="true"></i><span class="sound_only">상단으로</span></button>
    <script>
    jQuery(function($){
        $("#top_btn").on("click", function() {
            $("html, body").animate({scrollTop:0}, 300);
        });

        // 화면 맨 위에서는 감춘다.
        $(window).on("scroll", function() {
            $("#top_btn").toggleClass("is_top", $(window).scrollTop() < 200);
        }).trigger("scroll");
    });
    </script>
</div>
<!-- } 하단 끝 -->

<?php
if ($config['cf_analytics']) {
    echo $config['cf_analytics'];
}
