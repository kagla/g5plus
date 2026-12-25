<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

$q = isset($_GET['q']) ? clean_xss_tags($_GET['q'], 1, 1) : '';

include_once(G5_THEME_PATH.'/head.sub.php');
include_once(G5_LIB_PATH.'/outlogin.lib.php');
include_once(G5_LIB_PATH.'/poll.lib.php');
include_once(G5_LIB_PATH.'/visit.lib.php');
include_once(G5_LIB_PATH.'/connect.lib.php');
include_once(G5_LIB_PATH.'/popular.lib.php');
include_once(G5_LIB_PATH.'/latest.lib.php');

add_javascript('<script src="'.G5_JS_URL.'/owlcarousel/owl.carousel.min.js"></script>', 10);
add_stylesheet('<link rel="stylesheet" href="'.G5_JS_URL.'/owlcarousel/owl.carousel.css">', 0);
?>

<!-- 상단 시작 { -->
<div id="hd">
    <h1 id="hd_h1"><?php echo $g5['title'] ?></h1>
    <div id="skip_to_container"><a href="#container">본문 바로가기</a></div>

    <?php if(defined('_INDEX_')) { // index에서만 실행
        include G5_BBS_PATH.'/newwin.inc.php'; // 팝업레이어
	} ?>
     
    <div id="hd_wrapper">
        <div id="logo"><a href="<?php echo G5_URL; ?>/"><?php
            // 쇼핑몰설정에 올린 상단로고이미지가 없으면 사이트 이름을 쓴다.
            if (is_file(G5_DATA_PATH.'/common/logo_img'))
                echo '<img src="'.G5_DATA_URL.'/common/logo_img" alt="'.get_text($config['cf_title']).'">';
            else
                echo get_text($config['cf_title']);
        ?></a></div>

        <div class="hd_sch_wr">
            <fieldset id="hd_sch">
                <legend>쇼핑몰 전체검색</legend>
                <form name="frmsearch1" action="<?php echo G5_SHOP_URL; ?>/search.php" onsubmit="return search_submit(this);">
                <label for="sch_stx" class="sound_only">검색어<strong class="sound_only"> 필수</strong></label>
                <input type="text" name="q" value="<?php echo stripslashes(get_text(get_search_string($q))); ?>" id="sch_stx" required placeholder="상품 검색">
                <button type="submit" id="sch_submit" value="검색"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">검색</span></button>
                </form>
                <script>
                function search_submit(f) {
                    if (f.q.value.length < 2) {
                        alert("검색어는 두글자 이상 입력하십시오.");
                        f.q.select();
                        f.q.focus();
                        return false;
                    }
                    return true;
                }
                </script>
            </fieldset>
        </div>

        <div class="hd_user">
            <ul class="hd_login">
                <?php if ($is_member) {  ?>
                <li class="shop_login"><?php echo outlogin('shop_basic'); // 아웃로그인 ?></li>
                <?php } else { ?>
                <li><a href="<?php echo G5_BBS_URL ?>/register.php">회원가입</a></li>
                <li><a href="<?php echo G5_BBS_URL ?>/login.php?url=<?php echo $urlencode; ?>">로그인</a></li>
                <?php }  ?>
            </ul>
            <a href="<?php echo G5_SHOP_URL; ?>/cart.php" class="hd_icon hd_cart"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span class="sound_only">장바구니</span><?php if ($cart_count = get_boxcart_datas_count()) echo '<span class="count">'.$cart_count.'</span>'; ?></a>
            <button type="button" id="btn_color_mode" class="hd_icon" title="다크모드로 보기"><i class="fa fa-moon-o" aria-hidden="true"></i><i class="fa fa-sun-o" aria-hidden="true"></i></button>
        </div>
    </div>

    <nav id="gnb">
        <h2>메인메뉴</h2>
        <div class="gnb_wrap">
            <div class="gnb_row">
            <button type="button" id="menu_open" class="gnb_menu_btn"><i class="fa fa-bars" aria-hidden="true"></i> 카테고리</button>
            <ul id="gnb_1dul">
                <?php
                // 지금 보는 상품유형을 메뉴에 표시한다.
                $gnb_type = basename($_SERVER['SCRIPT_NAME']) === 'listtype.php' && isset($type) ? (int) $type : 0;
                if (defined('G5_COMMUNITY_USE') && G5_COMMUNITY_USE) { // 로고는 커뮤니티 메인으로 간다
                ?>
                <li class="gnb_1dli<?php if (defined('_INDEX_')) echo ' gnb_here'; ?>"><a href="<?php echo G5_SHOP_URL; ?>/" class="gnb_1da"<?php if (defined('_INDEX_')) echo ' aria-current="page"'; ?>>쇼핑몰 홈</a></li>
                <?php }
                foreach (array(1=>'히트상품', 2=>'추천상품', 3=>'최신상품', 4=>'인기상품', 5=>'할인상품') as $key => $val) {
                    $is_here = $gnb_type === $key;
                ?>
                <li class="gnb_1dli<?php if ($is_here) echo ' gnb_here'; ?>"><a href="<?php echo shop_type_url($key); ?>" class="gnb_1da"<?php if ($is_here) echo ' aria-current="page"'; ?>><?php echo $val; ?></a></li>
                <?php } ?>
                <?php if (defined('G5_COMMUNITY_USE') && G5_COMMUNITY_USE) { ?>
                <li class="gnb_1dli"><a href="<?php echo G5_URL ?>/" class="gnb_1da">커뮤니티</a></li>
                <?php } ?>
            </ul>
            <ul id="hd_qnb">
                <li class="pc_only"><button type="button" class="btn_quick" data-quick="2">오늘 본 상품</button></li>
                <li class="pc_only"><button type="button" class="btn_quick" data-quick="4">위시리스트</button></li>
                <li><a href="<?php echo G5_SHOP_URL; ?>/couponzone.php">쿠폰존</a></li>
                <li><a href="<?php echo G5_BBS_URL ?>/faq.php">FAQ</a></li>
                <li><a href="<?php echo G5_BBS_URL ?>/qalist.php">1:1문의</a></li>
            </ul>
            </div>
            <?php include_once(get_theme_path('shop/category.php')); // 분류 ?>
        </div>
    </nav>
</div>
<!-- } 상단 끝 -->
        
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
<?php
    $wrapper_class = array();
    if( defined('G5_IS_COMMUNITY_PAGE') && G5_IS_COMMUNITY_PAGE ){
        $wrapper_class[] = 'is_community';
    }
?>
<!-- 전체 콘텐츠 시작 { -->
<div id="wrapper" class="<?php echo implode(' ', $wrapper_class); ?>">
    <!-- #container 시작 { -->
    <div id="container"<?php if(defined('_INDEX_')) echo ' class="has_aside"'; ?>>

        <?php if(defined('_INDEX_')) { ?>
        <div id="aside">
            <?php include_once(get_theme_path('shop/boxcategory.php')); // 상품분류 ?>
            <?php if($default['de_type4_list_use']) { ?>
            <!-- 인기상품 시작 { -->
            <section class="bx">
                <h2 class="bx_tit">인기상품 <a href="<?php echo shop_type_url('4'); ?>">더보기</a></h2>
                <?php
                $list = new item_list();
                $list->set_type(4);
                $list->set_order_by('it_sum_qty desc, it_order, it_id desc'); // 많이 팔린 순서
                echo $list->run();
                ?>
            </section>
            <!-- } 인기상품 끝 -->
            <?php } ?>

            <?php echo display_banner('왼쪽', 'boxbanner.php'); ?>
            <?php echo poll(); // 설문조사 ?>
        </div>
        <?php } // end if ?>
        <?php
            $content_class = array('shop-content');
            if( isset($it_id) && isset($it) && isset($it['it_id']) && $it_id === $it['it_id']){
                $content_class[] = 'is_item';
            }
            if( defined('IS_SHOP_SEARCH') && IS_SHOP_SEARCH ){
                $content_class[] = 'is_search';
            }
            if( defined('_INDEX_') && _INDEX_ ){
                $content_class[] = 'is_index';
            }
        ?>
        <!-- .shop-content 시작 { -->
        <div class="<?php echo implode(' ', $content_class); ?>">
            <?php if ((!$bo_table || $w == 's' ) && !defined('_INDEX_')) { ?><div id="wrapper_title"><?php echo $g5['title'] ?></div><?php } ?>
