<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 화면 맨 아래. 기본 테마는 쓰지 않는다. tail.php 를 따로 둔 테마가 자기 bottom.php 가 없을 때 이 파일을 불러온다.

// 업종 테마는 site.php 의 업체 정보를 쓴다.
if (function_exists('get_site')) {
    include get_theme_path('biz/foot.php');
    if ($config['cf_analytics']) echo $config['cf_analytics'];
    return;
}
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
        <?php include(get_theme_path('company.inc.php')); // 사업자정보 ?>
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
