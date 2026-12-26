<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/shop.tail.php'));
    return;
}
?>

    </div>
    <div id="aside">
        <?php echo outlogin(); // 외부 로그인 ?>
        <?php
        // 최신글을 추출하는 함수입니다.
        // 사용방법 : latest(모양, 게시판아이디, 출력라인, 글자수);
        echo latest('basic', 'notice', 5, 30);

        // 첫 화면은 설문조사를 왼쪽에 두고 이 자리에 할인상품을 보여 준다.
        if (!defined('_INDEX_')) {
            echo poll(); // 설문조사
        } else if (defined('G5_USE_SHOP') && G5_USE_SHOP && $default['de_type5_list_use']) {
            $list = new item_list();
            $list->set_type(5);
            $list->set_list_skin(get_theme_path('shop/main.60.php'));
            $list->set_list_mod(1);
            $list->set_list_row(4);
        ?>
        <section class="bx">
            <h2 class="bx_tit">할인상품 <a href="<?php echo shop_type_url(5); ?>">더보기</a></h2>
            <?php echo $list->run(); ?>
        </section>
        <?php } ?>
    </div>
</div>

</div>
<!-- } 콘텐츠 끝 -->

<hr>

<!-- 하단 시작 { -->
<div id="ft">

    <div id="ft_wr">
        <ul id="ft_link">
            <li><a href="<?php echo get_pretty_url('content', 'company'); ?>">회사소개</a></li>
            <li><a href="<?php echo get_pretty_url('content', 'provision'); ?>">이용약관</a></li>
            <li><a href="<?php echo get_pretty_url('content', 'privacy'); ?>">개인정보처리방침</a></li>
        </ul>
        <p id="ft_company">
            <span>회사명 : 회사명</span>
            <span>대표 : 대표자명</span>
            <span>주소 : OO도 OO시 OO구 OO동 123-45</span>
            <span>사업자등록번호 : 123-45-67890</span>
            <span>통신판매업신고번호 : 제 OO구 - 123호</span>
            <span>전화 : 02-123-4567</span>
            <span>팩스 : 02-123-4568</span>
            <span>개인정보관리책임자 : 정보책임자명</span>
        </p>
        <?php echo visit(); // 접속자집계 ?>
        <p id="ft_copy">Copyright &copy; 소유하신 도메인. All rights reserved.</p>
    </div>

    <button type="button" id="top_btn">
    	<i class="fa fa-arrow-up" aria-hidden="true"></i><span class="sound_only">상단으로</span>
    </button>
    <script>
    $(function() {
        $("#top_btn").on("click", function() {
            $("html, body").animate({scrollTop:0}, '500');
            return false;
        });

        // 화면 맨 위에서는 감춘다.
        $(window).on("scroll", function() {
            $("#top_btn").toggleClass("is_top", $(window).scrollTop() < 200);
        }).trigger("scroll");
    });
    </script>
</div>

<?php
if ($config['cf_analytics']) {
    echo $config['cf_analytics'];
}
?>

<!-- } 하단 끝 -->

<script>
$(function() {
    // 폰트 리사이즈 쿠키있으면 실행
    font_resize("container", get_cookie("ck_font_resize_rmv_class"), get_cookie("ck_font_resize_add_class"));
});
</script>

<?php
include_once(get_theme_path('tail.sub.php'));