<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 전체 메뉴. class="t_open" 인 단추로 연다. 테마의 top.php 끝에서 불러온다.
// $t_user 를 미리 만들어 두면 맨 위에 로그인과 내 정보가 들어간다. $t_user = outlogin('links');
?>
<div id="t_dim" hidden></div>
<div id="t_all" role="dialog" aria-label="전체 메뉴" hidden>
    <button type="button" id="t_close" class="hd_icon"><i class="fa fa-times" aria-hidden="true"></i><span class="sound_only">전체 메뉴 닫기</span></button>
    <?php if (!empty($t_user)) echo $t_user; ?>
    <section>
        <h2>커뮤니티</h2>
        <ul>
            <?php print_theme_menus(); ?>
            <li><a href="<?php echo G5_BBS_URL ?>/new.php">새글</a></li>
        </ul>
    </section>
    <?php if ($use_shop) { ?>
    <section>
        <h2><a href="<?php echo G5_SHOP_URL ?>/">쇼핑</a></h2>
        <ul><?php print_theme_cates(); ?></ul>
    </section>
    <?php } ?>
    <section>
        <h2>고객센터</h2>
        <ul>
            <?php if ($use_shop) { ?>
            <li><a href="<?php echo G5_SHOP_URL ?>/orderinquiry.php">주문내역</a></li>
            <li><a href="<?php echo G5_SHOP_URL ?>/couponzone.php">쿠폰존</a></li>
            <?php } ?>
            <li><a href="<?php echo G5_BBS_URL ?>/qalist.php">1:1문의</a></li>
            <li><a href="<?php echo G5_BBS_URL ?>/faq.php">FAQ</a></li>
        </ul>
    </section>
</div>

<script>
jQuery(function($){
    var $all = $("#t_all"), $opener = null;

    function menu(is_open) {
        $all.add("#t_dim").prop("hidden", !is_open);
        $(".t_open").attr("aria-expanded", is_open);
        $("html").toggleClass("t_all_on", is_open);
        if (is_open) $("#t_close").focus();
        else if ($opener) $opener.focus();
    }

    $(".t_open").on("click", function() { $opener = $(this); menu($all.prop("hidden")); });
    $("#t_close, #t_dim").on("click", function() { menu(false); });
    $(document).on("keydown", function(e) {
        if (e.key === "Escape" && !$all.prop("hidden")) menu(false);
    });

    // 옆으로 미는 줄(class="t_scroll")은 지금 보는 것이 보이는 곳까지 민다.
    $(".t_scroll").each(function() {
        var here = $(this).find("[aria-current]")[0];
        if (here && this.scrollWidth > this.clientWidth) this.scrollLeft = here.getBoundingClientRect().left - this.getBoundingClientRect().left - 16;
    });
});
</script>
