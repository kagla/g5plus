<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가
// 빠른 메뉴(마이메뉴, 오늘 본 상품, 장바구니, 위시리스트). class="btn_quick" data-quick="번호" 인 단추로 연다. shop.head.php 에서 불러온다.
?>
<!-- 빠른 메뉴: 좁은 화면은 아래쪽 가로줄에서, 넓은 화면은 메뉴 오른쪽의 단추로 연다 -->
<div id="side_menu">
    <ul id="quick">
        <li><button type="button" class="btn_quick" data-quick="1"><i class="fa fa-user-o" aria-hidden="true"></i><span class="qk_tit">마이메뉴</span></button></li>
        <li><button type="button" class="btn_quick" data-quick="2"><i class="fa fa-archive" aria-hidden="true"></i><span class="qk_tit">오늘 본 상품</span></button></li>
        <li><button type="button" class="btn_quick" data-quick="3"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span class="qk_tit">장바구니</span></button></li>
        <li><button type="button" class="btn_quick" data-quick="4"><i class="fa fa-heart-o" aria-hidden="true"></i><span class="qk_tit">위시리스트</span></button></li>
    </ul>
    <div id="tabs_con">
	    <div class="side_mn_wr1 qk_con">
	    	<div class="qk_con_wr">
	    		<?php echo outlogin('shop_side'); // 아웃로그인 ?>
		        <ul class="side_tnb">
		        	<?php if ($is_member) { ?>
					<li><a href="<?php echo G5_SHOP_URL; ?>/mypage.php">마이페이지</a></li>
		            <?php } ?>
					<li><a href="<?php echo G5_SHOP_URL; ?>/orderinquiry.php">주문내역</a></li>
					<li><a href="<?php echo G5_BBS_URL ?>/faq.php">FAQ</a></li>
		            <li><a href="<?php echo G5_BBS_URL ?>/qalist.php">1:1문의</a></li>
		            <li><a href="<?php echo G5_SHOP_URL ?>/personalpay.php">개인결제</a></li>
		            <li><a href="<?php echo G5_SHOP_URL ?>/itemuselist.php">사용후기</a></li>
		            <li><a href="<?php echo G5_SHOP_URL ?>/itemqalist.php">상품문의</a></li>
		            <li><a href="<?php echo G5_SHOP_URL; ?>/couponzone.php">쿠폰존</a></li>
		        </ul>
	        	<?php // include_once(get_theme_path('shop/boxcommunity.php')); // 커뮤니티 ?>
	    		<button type="button" class="con_close"><i class="fa fa-times-circle" aria-hidden="true"></i><span class="sound_only">나의정보 닫기</span></button>
	    	</div>
	    </div>
	    <div class="side_mn_wr2 qk_con">
	    	<div class="qk_con_wr">
	        	<?php include(get_theme_path('shop/boxtodayview.php')); // 오늘 본 상품 ?>
	    		<button type="button" class="con_close"><i class="fa fa-times-circle" aria-hidden="true"></i><span class="sound_only">오늘 본 상품 닫기</span></button>
	    	</div>
	    </div>
	    <div class="side_mn_wr3 qk_con">
	    	<div class="qk_con_wr">
	        	<?php include_once(get_theme_path('shop/boxcart.php')); // 장바구니 ?>
	    		<button type="button" class="con_close"><i class="fa fa-times-circle" aria-hidden="true"></i><span class="sound_only">장바구니 닫기</span></button>
	    	</div>
	    </div>
	    <div class="side_mn_wr4 qk_con">
	    	<div class="qk_con_wr">
	        	<?php include_once(get_theme_path('shop/boxwish.php')); // 위시리스트 ?>
	    		<button type="button" class="con_close"><i class="fa fa-times-circle" aria-hidden="true"></i><span class="sound_only">위시리스트 닫기</span></button>
	    	</div>
	    </div>
    </div>
</div>
<script>
jQuery(function ($){
	$(".btn_member_mn").on("click", function() {
        $(".member_mn").toggle();
        $(".btn_member_mn").toggleClass("btn_member_mn_on");
    });
    
    // 빠른 메뉴 열고 닫기
    function quick_close() {
        $(".qk_con").hide();
        $(".btn_quick").removeClass("btn_quick_on");
    }

    $(".btn_quick").on("click", function(){
        var no = $(this).data("quick"),
            is_open = $(this).hasClass("btn_quick_on");

        quick_close();

        // 열려 있는 단추를 다시 누르면 닫는다.
        if (is_open) return;

        $('.btn_quick[data-quick="' + no + '"]').addClass("btn_quick_on");
        $(".side_mn_wr" + no).show();
    });

    $(".con_close").on("click", quick_close);

    $(document).mouseup(function (e){
        if (!$(e.target).closest(".qk_con, .btn_quick").length) {
            quick_close();
        }
        if (!$(e.target).closest(".shop_login").length) {
            $(".member_mn").hide();
            $(".btn_member_mn").removeClass("btn_member_mn_on");
        }
    });
});
</script>
