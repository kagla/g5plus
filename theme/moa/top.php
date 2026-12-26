<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 검색칸이 있는 위쪽 줄, 메뉴 줄, 전체 메뉴. head.php 와 shop/shop.head.php 가 함께 쓴다.
include_once(get_theme_path('tile.php'));

$is_shop_page = defined('_SHOP_');
$use_shop = defined('G5_USE_SHOP') && G5_USE_SHOP;
$cart_count = $use_shop ? get_boxcart_datas_count() : 0;
$here_file = basename($_SERVER['SCRIPT_NAME'], '.php');
$moa_cates = $use_shop ? get_shop_category_array(true) : array();
$moa_here_ca = $is_shop_page && isset($ca_id) ? (string) $ca_id : '';

// 쇼핑은 위쪽 줄에 따로 있으므로 게시판 메뉴에서는 뺀다.
$moa_menus = array_filter(get_theme_menus(), function($menu) use ($use_shop) {
    return !($use_shop && rtrim($menu['href'], '/') === G5_SHOP_URL);
});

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

    <div id="moa_bar">
        <a href="<?php echo G5_URL ?>/" id="moa_logo"><?php echo $logo; ?></a>

        <?php if ($use_shop) { ?>
        <ul id="moa_tabs">
            <li><a href="<?php echo G5_URL ?>/"<?php if (!$is_shop_page) echo ' aria-current="true"'; ?>>커뮤니티</a></li>
            <li><a href="<?php echo G5_SHOP_URL ?>/"<?php if ($is_shop_page) echo ' aria-current="true"'; ?>>쇼핑</a></li>
        </ul>
        <?php } ?>

        <?php if ($is_shop_page) { ?>
        <form name="frmsearch1" id="moa_sch" role="search" action="<?php echo G5_SHOP_URL; ?>/search.php">
            <label for="sch_stx" class="sound_only">상품 검색어 필수</label>
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="<?php echo stripslashes(get_text(get_search_string($q))); ?>" id="sch_stx" required minlength="2" placeholder="상품 검색" autocomplete="off">
            <button type="submit" class="sound_only">검색</button>
        </form>
        <?php } else { ?>
        <form name="fsearchbox" id="moa_sch" role="search" method="get" action="<?php echo G5_BBS_URL ?>/search.php">
            <input type="hidden" name="sfl" value="wr_subject||wr_content">
            <input type="hidden" name="sop" value="and">
            <label for="sch_stx" class="sound_only">검색어 필수</label>
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="stx" id="sch_stx" required minlength="2" maxlength="20" placeholder="글 검색" autocomplete="off">
            <button type="submit" class="sound_only">검색</button>
        </form>
        <?php } ?>

        <?php if ($use_shop) { ?>
        <a href="<?php echo G5_SHOP_URL ?>/cart.php" class="hd_icon hd_cart" title="장바구니"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span class="sound_only">장바구니</span><?php if ($cart_count) echo '<span class="count">'.$cart_count.'</span>'; ?></a>
        <?php } ?>
        <button type="button" id="btn_color_mode" class="hd_icon" title="다크모드로 보기"><i class="fa fa-moon-o" aria-hidden="true"></i><i class="fa fa-sun-o" aria-hidden="true"></i></button>
        <?php echo outlogin('bar'); // 로그인, 내 정보 ?>
        <button type="button" id="moa_open" class="hd_icon" aria-expanded="false" aria-controls="moa_all"><i class="fa fa-bars" aria-hidden="true"></i><span class="sound_only">전체 메뉴</span></button>
    </div>
</div>

<nav id="moa_nav">
    <h2 class="sound_only"><?php echo $is_shop_page ? '상품 분류' : '게시판'; ?></h2>
    <ul>
        <?php if ($is_shop_page) { ?>
        <li><a href="<?php echo G5_SHOP_URL ?>/"<?php if (defined('_INDEX_')) echo ' aria-current="page"'; ?>>쇼핑홈</a></li>
        <?php foreach ($moa_cates as $cate) {
            if (empty($cate['text'])) continue;
        ?>
        <li><a href="<?php echo $cate['text']['url']; ?>"<?php if ($moa_here_ca !== '' && strpos($moa_here_ca, $cate['text']['ca_id']) === 0) echo ' aria-current="page"'; ?>><?php echo get_text($cate['text']['ca_name']); ?></a>
            <?php if (count($cate) > 1) { ?>
            <ul>
                <?php foreach ($cate as $key => $sub) {
                    if ($key === 'text' || empty($sub['text'])) continue;
                ?>
                <li><a href="<?php echo $sub['text']['url']; ?>"><?php echo get_text($sub['text']['ca_name']); ?></a></li>
                <?php } ?>
            </ul>
            <?php } ?></li>
        <?php } ?>
        <li class="end"><button type="button" class="btn_quick" data-quick="2">오늘 본 상품</button></li>
        <li><button type="button" class="btn_quick" data-quick="4">위시리스트</button></li>
        <?php } else { ?>
        <li><a href="<?php echo G5_URL ?>/"<?php if (defined('_INDEX_')) echo ' aria-current="page"'; ?>>홈</a></li>
        <li><a href="<?php echo G5_BBS_URL ?>/new.php"<?php if ($here_file === 'new') echo ' aria-current="page"'; ?>>새글</a></li>
        <?php foreach ($moa_menus as $menu) { ?>
        <li class="<?php echo $menu['class']; ?>"><a href="<?php echo $menu['href']; ?>" target="_<?php echo $menu['target']; ?>"<?php if ($menu['is_here']) echo ' aria-current="page"'; ?>><?php echo $menu['name']; ?></a>
            <?php if ($menu['sub']) { ?>
            <ul>
                <?php foreach ($menu['sub'] as $sub) { ?>
                <li class="<?php echo $sub['class']; ?>"><a href="<?php echo $sub['href']; ?>" target="_<?php echo $sub['target']; ?>"><?php echo $sub['name']; ?></a></li>
                <?php } ?>
            </ul>
            <?php } ?></li>
        <?php } ?>
        <?php } ?>
    </ul>
</nav>

<div id="moa_all" role="dialog" aria-label="전체 메뉴" hidden>
    <button type="button" id="moa_close" class="hd_icon"><i class="fa fa-times" aria-hidden="true"></i><span class="sound_only">전체 메뉴 닫기</span></button>

    <h2>커뮤니티</h2>
    <ul>
        <?php foreach ($moa_menus as $menu) { ?>
        <li><a href="<?php echo $menu['href']; ?>" target="_<?php echo $menu['target']; ?>"><?php echo $menu['name']; ?></a>
            <?php foreach ($menu['sub'] as $sub) { ?><a href="<?php echo $sub['href']; ?>" target="_<?php echo $sub['target']; ?>" class="sub"><?php echo $sub['name']; ?></a> <?php } ?></li>
        <?php } ?>
        <li><a href="<?php echo G5_BBS_URL ?>/new.php">새글</a></li>
    </ul>
    <?php if ($use_shop) { ?>
    <h2>쇼핑</h2>
    <ul>
        <?php foreach ($moa_cates as $cate) {
            if (empty($cate['text'])) continue;
        ?>
        <li><a href="<?php echo $cate['text']['url']; ?>"><?php echo get_text($cate['text']['ca_name']); ?></a>
            <?php foreach ($cate as $key => $sub) {
                if ($key === 'text' || empty($sub['text'])) continue;
            ?><a href="<?php echo $sub['text']['url']; ?>" class="sub"><?php echo get_text($sub['text']['ca_name']); ?></a> <?php } ?></li>
        <?php } ?>
    </ul>
    <?php } ?>
    <h2>고객센터</h2>
    <ul>
        <?php if ($use_shop) { ?>
        <li><a href="<?php echo G5_SHOP_URL ?>/orderinquiry.php">주문내역</a></li>
        <li><a href="<?php echo G5_SHOP_URL ?>/couponzone.php">쿠폰존</a></li>
        <?php } ?>
        <li><a href="<?php echo G5_BBS_URL ?>/qalist.php">1:1문의</a></li>
        <li><a href="<?php echo G5_BBS_URL ?>/faq.php">FAQ</a></li>
    </ul>
</div>

<script>
jQuery(function($){
    var $all = $("#moa_all"), $my = $("#moa_my"), $me = $("#moa_me");

    // 전체 메뉴
    function menu(is_open) {
        $all.prop("hidden", !is_open);
        $("#moa_open").attr("aria-expanded", is_open);
        $("html").toggleClass("moa_all_on", is_open);
        $(is_open ? "#moa_close" : "#moa_open").focus();
    }

    // 내 정보
    function my(is_open) {
        $my.prop("hidden", !is_open);
        $me.attr("aria-expanded", is_open);
    }

    $("#moa_open").on("click", function() { menu(true); });
    $("#moa_close").on("click", function() { menu(false); });
    $me.on("click", function() { my($my.prop("hidden")); });

    $(document).on("click", function(e) {
        if (!$(e.target).closest(".moa_user").length) my(false);
    }).on("keydown", function(e) {
        if (e.key !== "Escape") return;
        if (!$all.prop("hidden")) menu(false);
        else if ($my.length && !$my.prop("hidden")) { my(false); $me.focus(); }
    });

    // 좁은 화면에서 메뉴 줄이 옆으로 길면 지금 보는 것이 보이는 곳까지 민다.
    var nav = $("#moa_nav > ul")[0], here = $("#moa_nav [aria-current]")[0];
    if (here && nav.scrollWidth > nav.clientWidth) nav.scrollLeft = here.offsetLeft - 16;
});
</script>
<!-- } 상단 끝 -->
