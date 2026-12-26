<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 가운데 사이트 이름, 메뉴 줄, 전체 메뉴. head.php 와 shop/shop.head.php 가 함께 쓴다.

$is_shop_page = defined('_SHOP_');
$use_shop = defined('G5_USE_SHOP') && G5_USE_SHOP;
$cart_count = $use_shop ? get_boxcart_datas_count() : 0;
$here_file = basename($_SERVER['SCRIPT_NAME'], '.php');
$jn_menus = get_theme_menus();
$jn_user = outlogin('mast'); // 로그인, 내 정보. 넓은 화면은 오른쪽 위에, 좁은 화면은 전체 메뉴에 보인다.
$jn_cates = $use_shop ? get_shop_category_array(true) : array();

// 쇼핑몰설정에 올린 상단로고이미지가 없으면 사이트 이름을 쓴다.
$logo = $use_shop && is_file(G5_DATA_PATH.'/common/logo_img')
    ? '<img src="'.G5_DATA_URL.'/common/logo_img" alt="'.get_text($config['cf_title']).'">'
    : get_text($config['cf_title']);
?>

<!-- 상단 시작 { -->
<div id="hd">
    <h1 id="hd_h1"><?php echo $g5['title'] ?></h1>
    <div id="skip_to_container"><a href="#container">본문 바로가기</a></div>

    <?php
    if(defined('_INDEX_')) { // index에서만 실행
        include G5_BBS_PATH.'/newwin.inc.php'; // 팝업레이어
    }
    ?>

    <div id="jn_mast">
        <div class="jn_l">
            <button type="button" class="jn_open" aria-expanded="false" aria-controls="jn_all"><i class="fa fa-bars" aria-hidden="true"></i><span>전체 메뉴</span></button>
            <button type="button" class="jn_open is_sch" aria-expanded="false" aria-controls="jn_all" data-focus="#sch_stx"><i class="fa fa-search" aria-hidden="true"></i><span>검색</span></button>
        </div>
        <a href="<?php echo G5_URL ?>/" id="jn_logo"><?php echo $logo; ?></a>
        <div class="jn_r">
            <?php echo $jn_user; ?>
            <button type="button" id="btn_color_mode" class="hd_icon" title="다크모드로 보기"><i class="fa fa-moon-o" aria-hidden="true"></i><i class="fa fa-sun-o" aria-hidden="true"></i></button>
            <?php if ($use_shop) { ?>
            <a href="<?php echo G5_SHOP_URL ?>/cart.php" class="hd_icon hd_cart" title="장바구니"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span class="sound_only">장바구니</span><?php if ($cart_count) echo '<span class="count">'.$cart_count.'</span>'; ?></a>
            <?php } ?>
        </div>
    </div>
</div>

<nav id="jn_nav">
    <h2 class="sound_only">메뉴</h2>
    <ul>
        <li><a href="<?php echo G5_BBS_URL ?>/new.php"<?php if ($here_file === 'new') echo ' aria-current="page"'; ?>>새글</a></li>
        <?php foreach ($jn_menus as $menu) { ?>
        <li class="<?php echo $menu['class']; ?>">
            <a href="<?php echo $menu['href']; ?>" target="_<?php echo $menu['target']; ?>"<?php if ($menu['is_here'] || ($is_shop_page && $use_shop && rtrim($menu['href'], '/') === G5_SHOP_URL)) echo ' aria-current="page"'; ?>><?php echo $menu['name']; ?></a>
            <?php if ($menu['sub']) { ?>
            <ul>
                <?php foreach ($menu['sub'] as $sub) { ?>
                <li class="<?php echo $sub['class']; ?>"><a href="<?php echo $sub['href']; ?>" target="_<?php echo $sub['target']; ?>"><?php echo $sub['name']; ?></a></li>
                <?php } ?>
            </ul>
            <?php } ?>
        </li>
        <?php } ?>
    </ul>
</nav>

<div id="jn_all" role="dialog" aria-label="전체 메뉴" hidden>
    <div class="jn_all_in">
        <button type="button" id="jn_close" class="hd_icon"><i class="fa fa-times" aria-hidden="true"></i><span class="sound_only">전체 메뉴 닫기</span></button>

        <?php if ($is_shop_page) { ?>
        <form name="frmsearch1" id="jn_sch" role="search" action="<?php echo G5_SHOP_URL; ?>/search.php">
            <label for="sch_stx" class="sound_only">상품 검색어 필수</label>
            <input type="text" name="q" value="<?php echo stripslashes(get_text(get_search_string($q))); ?>" id="sch_stx" required minlength="2" placeholder="상품 검색" autocomplete="off">
            <button type="submit"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">검색</span></button>
        </form>
        <?php } else { ?>
        <form name="fsearchbox" id="jn_sch" role="search" method="get" action="<?php echo G5_BBS_URL ?>/search.php">
            <input type="hidden" name="sfl" value="wr_subject||wr_content">
            <input type="hidden" name="sop" value="and">
            <label for="sch_stx" class="sound_only">검색어 필수</label>
            <input type="text" name="stx" id="sch_stx" required minlength="2" maxlength="20" placeholder="글 검색" autocomplete="off">
            <button type="submit"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">검색</span></button>
        </form>
        <?php } ?>

        <div class="jn_cols">
            <section class="is_user">
                <h2>내 정보</h2>
                <?php echo $jn_user; ?>
            </section>
            <section>
                <h2>커뮤니티</h2>
                <ul>
                    <?php foreach ($jn_menus as $menu) { ?>
                    <li>
                        <a href="<?php echo $menu['href']; ?>" target="_<?php echo $menu['target']; ?>"><?php echo $menu['name']; ?></a>
                        <?php foreach ($menu['sub'] as $sub) { ?><a href="<?php echo $sub['href']; ?>" target="_<?php echo $sub['target']; ?>" class="sub"><?php echo $sub['name']; ?></a> <?php } ?>
                    </li>
                    <?php } ?>
                </ul>
            </section>
            <?php if ($use_shop) { ?>
            <section>
                <h2>쇼핑</h2>
                <ul>
                    <?php foreach ($jn_cates as $cate) {
                        if (empty($cate['text'])) continue;
                    ?>
                    <li>
                        <a href="<?php echo $cate['text']['url']; ?>"><?php echo get_text($cate['text']['ca_name']); ?></a>
                        <?php foreach ($cate as $key => $sub) {
                            if ($key === 'text' || empty($sub['text'])) continue;
                        ?><a href="<?php echo $sub['text']['url']; ?>" class="sub"><?php echo get_text($sub['text']['ca_name']); ?></a> <?php } ?>
                    </li>
                    <?php } ?>
                </ul>
            </section>
            <section>
                <h2>주문</h2>
                <ul>
                    <li><a href="<?php echo G5_SHOP_URL ?>/cart.php">장바구니</a></li>
                    <li><a href="<?php echo G5_SHOP_URL ?>/orderinquiry.php">주문내역</a></li>
                    <li><a href="<?php echo G5_SHOP_URL ?>/wishlist.php">위시리스트</a></li>
                    <li><a href="<?php echo G5_SHOP_URL ?>/couponzone.php">쿠폰존</a></li>
                </ul>
            </section>
            <?php } ?>
            <section>
                <h2>도움말</h2>
                <ul>
                    <li><a href="<?php echo G5_BBS_URL ?>/faq.php">FAQ</a></li>
                    <li><a href="<?php echo G5_BBS_URL ?>/qalist.php">1:1문의</a></li>
                </ul>
            </section>
        </div>
    </div>
</div>

<script>
jQuery(function($){
    var $all = $("#jn_all"), $opener = null;

    function close() {
        if ($all.prop("hidden")) return;
        $all.prop("hidden", true);
        $(".jn_open").attr("aria-expanded", "false");
        $("html").removeClass("jn_all_on");
        if ($opener) $opener.focus();
    }

    $(".jn_open").on("click", function() {
        $opener = $(this).attr("aria-expanded", "true");
        $all.prop("hidden", false);
        $("html").addClass("jn_all_on");
        $($opener.data("focus") || "#jn_close").focus();
    });
    $("#jn_close").on("click", close);
    $all.on("click", function(e) { if (e.target === this) close(); });
    $(document).on("keydown", function(e) { if (e.key === "Escape") close(); });

    // 좁은 화면에서는 메뉴가 옆으로 길다. 지금 보는 메뉴가 보이는 곳까지 민다.
    var here = $("#jn_nav [aria-current]")[0], row = $("#jn_nav > ul")[0];
    if (here && row.scrollWidth > row.clientWidth) row.scrollLeft = here.offsetLeft - 16;
});
</script>
<!-- } 상단 끝 -->
