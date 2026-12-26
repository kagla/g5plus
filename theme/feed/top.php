<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 위쪽 줄, 전체 메뉴, 좁은 화면의 아래쪽 단추. head.php 와 shop/shop.head.php 가 함께 쓴다.
include_once(get_theme_path('card.php'));

$is_shop_page = defined('_SHOP_');
$use_shop = defined('G5_USE_SHOP') && G5_USE_SHOP;
$cart_count = $use_shop ? get_boxcart_datas_count() : 0;
$here_file = basename($_SERVER['SCRIPT_NAME'], '.php');
$fd_menus = get_theme_menus();
$fd_cates = $use_shop ? get_shop_category_array(true) : array();
$fd_user = outlogin('card'); // 로그인, 내 정보. 오른쪽 칸과 전체 메뉴에 보인다.

// 글쓰기 단추는 보고 있는 게시판으로, 다른 화면에서는 메뉴의 첫 게시판으로 간다.
$fd_write = '';
if (!empty($bo_table)) {
    $fd_write = $bo_table;
} else {
    foreach ($fd_menus as $menu) {
        if (preg_match('#(?:bo_table=|/board/)([a-z0-9_]+)#i', $menu['href'], $match)) {
            $fd_write = $match[1];
            break;
        }
    }
}
$fd_write_href = $fd_write ? get_pretty_url($fd_write, 'write') : G5_BBS_URL.'/new.php';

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

    <div id="fd_bar">
        <a href="<?php echo G5_URL ?>/" id="fd_logo"><?php echo $logo; ?></a>

        <ul id="fd_tabs">
            <li><a href="<?php echo G5_URL ?>/"<?php if (defined('_INDEX_') && !$is_shop_page) echo ' aria-current="page"'; ?>><i class="fa fa-home" aria-hidden="true"></i> 홈</a></li>
            <li><a href="<?php echo G5_BBS_URL ?>/new.php"<?php if ($here_file === 'new') echo ' aria-current="page"'; ?>><i class="fa fa-clock-o" aria-hidden="true"></i> 새글</a></li>
            <?php if ($use_shop) { ?>
            <li><a href="<?php echo G5_SHOP_URL ?>/"<?php if ($is_shop_page) echo ' aria-current="page"'; ?>><i class="fa fa-shopping-bag" aria-hidden="true"></i> 쇼핑</a></li>
            <?php } ?>
        </ul>

        <?php if ($is_shop_page) { ?>
        <form name="frmsearch1" id="fd_sch" role="search" action="<?php echo G5_SHOP_URL; ?>/search.php">
            <label for="sch_stx" class="sound_only">상품 검색어 필수</label>
            <input type="text" name="q" value="<?php echo stripslashes(get_text(get_search_string($q))); ?>" id="sch_stx" required minlength="2" placeholder="상품 검색" autocomplete="off">
            <button type="submit"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">검색</span></button>
        </form>
        <?php } else { ?>
        <form name="fsearchbox" id="fd_sch" role="search" method="get" action="<?php echo G5_BBS_URL ?>/search.php">
            <input type="hidden" name="sfl" value="wr_subject||wr_content">
            <input type="hidden" name="sop" value="and">
            <label for="sch_stx" class="sound_only">검색어 필수</label>
            <input type="text" name="stx" id="sch_stx" required minlength="2" maxlength="20" placeholder="글 검색" autocomplete="off">
            <button type="submit"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">검색</span></button>
        </form>
        <?php } ?>

        <button type="button" id="fd_sch_open" class="hd_icon" aria-expanded="false" aria-controls="fd_sch"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">검색칸 열기</span></button>
        <button type="button" id="btn_color_mode" class="hd_icon" title="다크모드로 보기"><i class="fa fa-moon-o" aria-hidden="true"></i><i class="fa fa-sun-o" aria-hidden="true"></i></button>
        <?php if ($use_shop) { ?>
        <a href="<?php echo G5_SHOP_URL ?>/cart.php" class="hd_icon hd_cart" title="장바구니"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span class="sound_only">장바구니</span><?php if ($cart_count) echo '<span class="count">'.$cart_count.'</span>'; ?></a>
        <?php } ?>
        <button type="button" class="fd_open is_bar" aria-expanded="false" aria-controls="fd_menu" title="전체 메뉴"><?php echo $is_member ? get_fd_avatar($member['mb_id'], $member['mb_nick']) : '<i class="fa fa-bars" aria-hidden="true"></i>'; ?><span class="sound_only">전체 메뉴</span></button>
    </div>
</div>

<div id="fd_menu" role="dialog" aria-label="전체 메뉴" hidden>
    <?php echo $fd_user; ?>
    <div class="fd_cols">
        <section>
            <h2>커뮤니티</h2>
            <ul>
                <?php foreach ($fd_menus as $menu) {
                    if ($use_shop && rtrim($menu['href'], '/') === G5_SHOP_URL) continue;
                ?>
                <li><a href="<?php echo $menu['href']; ?>" target="_<?php echo $menu['target']; ?>"><?php echo $menu['name']; ?></a>
                    <?php foreach ($menu['sub'] as $sub) { ?><a href="<?php echo $sub['href']; ?>" target="_<?php echo $sub['target']; ?>" class="sub"><?php echo $sub['name']; ?></a> <?php } ?></li>
                <?php } ?>
                <li><a href="<?php echo G5_BBS_URL ?>/faq.php">FAQ</a></li>
                <li><a href="<?php echo G5_BBS_URL ?>/qalist.php">1:1문의</a></li>
            </ul>
        </section>
        <?php if ($use_shop) { ?>
        <section>
            <h2>쇼핑</h2>
            <ul>
                <?php foreach ($fd_cates as $cate) {
                    if (empty($cate['text'])) continue;
                ?>
                <li><a href="<?php echo $cate['text']['url']; ?>"><?php echo get_text($cate['text']['ca_name']); ?></a></li>
                <?php } ?>
                <li><a href="<?php echo G5_SHOP_URL ?>/orderinquiry.php">주문내역</a></li>
                <li><a href="<?php echo G5_SHOP_URL ?>/couponzone.php">쿠폰존</a></li>
            </ul>
        </section>
        <?php } ?>
    </div>
</div>
<div id="fd_dim" hidden></div>

<nav id="fd_dock">
    <h2 class="sound_only">바로 가기</h2>
    <a href="<?php echo G5_URL ?>/"<?php if (defined('_INDEX_') && !$is_shop_page) echo ' aria-current="page"'; ?>><i class="fa fa-home" aria-hidden="true"></i>홈</a>
    <?php if ($is_shop_page) { ?>
    <a href="<?php echo G5_SHOP_URL ?>/"<?php if (defined('_INDEX_')) echo ' aria-current="page"'; ?>><i class="fa fa-shopping-bag" aria-hidden="true"></i>쇼핑</a>
    <button type="button" class="btn_quick" data-quick="2"><i class="fa fa-eye" aria-hidden="true"></i>최근 본</button>
    <button type="button" class="btn_quick" data-quick="4"><i class="fa fa-heart-o" aria-hidden="true"></i>찜</button>
    <?php } else { ?>
    <a href="<?php echo G5_BBS_URL ?>/new.php"<?php if ($here_file === 'new') echo ' aria-current="page"'; ?>><i class="fa fa-clock-o" aria-hidden="true"></i>새글</a>
    <a href="<?php echo $fd_write_href ?>" class="write"><i class="fa fa-pencil" aria-hidden="true"></i><span class="sound_only">글쓰기</span></a>
    <?php if ($use_shop) { ?><a href="<?php echo G5_SHOP_URL ?>/"><i class="fa fa-shopping-bag" aria-hidden="true"></i>쇼핑</a><?php } ?>
    <?php } ?>
    <button type="button" class="fd_open" aria-expanded="false" aria-controls="fd_menu"><i class="fa fa-bars" aria-hidden="true"></i>전체</button>
</nav>

<script>
jQuery(function($){
    var $menu = $("#fd_menu"), $open = $(".fd_open"), $sch = $("#fd_sch"), $opener = null;

    function menu(is_open) {
        $menu.add("#fd_dim").prop("hidden", !is_open);
        $open.attr("aria-expanded", is_open);
        $("html").toggleClass("fd_menu_on", is_open);
        if (!is_open && $opener) $opener.focus();
    }

    $open.on("click", function() {
        $opener = $(this);
        menu($menu.prop("hidden"));
    });
    $("#fd_dim").on("click", function() { menu(false); });
    $(document).on("keydown", function(e) {
        if (e.key === "Escape" && !$menu.prop("hidden")) menu(false);
    });

    // 좁은 화면에서는 돋보기를 눌러 검색칸을 연다.
    $("#fd_sch_open").on("click", function() {
        var is_open = $sch.toggleClass("is_open").hasClass("is_open");

        $(this).attr("aria-expanded", is_open);
        if (is_open) $("#sch_stx").focus();
    });

    // 게시판 단추가 옆으로 길면 지금 보는 것이 보이는 곳까지 민다.
    $("#fd_chips ul, #fd_shop_bar ul").each(function() {
        var here = $(this).find("[aria-current]")[0];
        if (here && this.scrollWidth > this.clientWidth) this.scrollLeft = here.offsetLeft - 16;
    });
});
</script>
<!-- } 상단 끝 -->
