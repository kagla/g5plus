<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 왼쪽 메뉴와 좁은 화면의 위쪽 줄. head.php 와 shop/shop.head.php 가 함께 쓴다.

$is_shop_page = defined('_SHOP_');
$use_shop = defined('G5_USE_SHOP') && G5_USE_SHOP;
$cart_count = $use_shop ? get_boxcart_datas_count() : 0;
$here_file = basename($_SERVER['SCRIPT_NAME'], '.php');

// 쇼핑몰설정에 올린 상단로고이미지가 없으면 사이트 이름을 쓴다.
$logo = $use_shop && is_file(G5_DATA_PATH.'/common/logo_img')
    ? '<img src="'.G5_DATA_URL.'/common/logo_img" alt="'.get_text($config['cf_title']).'">'
    : get_text($config['cf_title']);
$logo = '<a href="'.G5_URL.'/" class="ln_logo">'.$logo.'</a>';

// 분류는 지금 보는 것만 하위분류를 펼친다.
$ln_here_ca = isset($ca_id) ? (string) $ca_id : '';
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

    <div id="ln_bar">
        <button type="button" id="ln_open" class="hd_icon" aria-expanded="false" aria-controls="ln_side"><i class="fa fa-bars" aria-hidden="true"></i><span class="sound_only">메뉴 열기</span></button>
        <?php echo $logo; ?>
        <?php if ($use_shop) { ?>
        <a href="<?php echo G5_SHOP_URL ?>/cart.php" class="hd_icon hd_cart"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span class="sound_only">장바구니</span><?php if ($cart_count) echo '<span class="count">'.$cart_count.'</span>'; ?></a>
        <?php } ?>
    </div>

    <div id="ln_side">
        <div class="ln_top">
            <?php echo $logo; ?>
            <button type="button" id="btn_color_mode" class="hd_icon" title="다크모드로 보기"><i class="fa fa-moon-o" aria-hidden="true"></i><i class="fa fa-sun-o" aria-hidden="true"></i></button>
        </div>

        <?php if ($is_shop_page) { ?>
        <form name="frmsearch1" id="ln_sch" role="search" action="<?php echo G5_SHOP_URL; ?>/search.php">
            <label for="sch_stx" class="sound_only">상품 검색어 필수</label>
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="text" name="q" value="<?php echo stripslashes(get_text(get_search_string($q))); ?>" id="sch_stx" required minlength="2" placeholder="상품 검색" autocomplete="off">
            <kbd title="/ 를 누르면 검색칸으로 갑니다">/</kbd>
        </form>
        <?php } else { ?>
        <form name="fsearchbox" id="ln_sch" role="search" method="get" action="<?php echo G5_BBS_URL ?>/search.php">
            <input type="hidden" name="sfl" value="wr_subject||wr_content">
            <input type="hidden" name="sop" value="and">
            <label for="sch_stx" class="sound_only">검색어 필수</label>
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="text" name="stx" id="sch_stx" required minlength="2" maxlength="20" placeholder="글 검색" autocomplete="off">
            <kbd title="/ 를 누르면 검색칸으로 갑니다">/</kbd>
        </form>
        <?php } ?>

        <nav id="ln_nav">
            <h2 class="sound_only">메뉴</h2>
            <ul>
                <li><a href="<?php echo G5_URL ?>/"<?php if (defined('_INDEX_') && !$is_shop_page) echo ' aria-current="page"'; ?>>홈</a></li>
                <li><a href="<?php echo G5_BBS_URL ?>/new.php"<?php if ($here_file === 'new') echo ' aria-current="page"'; ?>>새글</a></li>
                <?php foreach (get_theme_menus() as $menu) {
                    if ($use_shop && rtrim($menu['href'], '/') === G5_SHOP_URL) continue; // 쇼핑은 아래에 따로 둔다
                ?>
                <li class="<?php echo $menu['class']; ?>">
                    <a href="<?php echo $menu['href']; ?>" target="_<?php echo $menu['target']; ?>"<?php if ($menu['is_here']) echo ' aria-current="page"'; ?>><?php echo $menu['name']; ?></a>
                    <?php if ($menu['sub']) { ?>
                    <ul>
                        <?php foreach ($menu['sub'] as $sub) { ?>
                        <li class="<?php echo $sub['class']; ?>"><a href="<?php echo $sub['href']; ?>" target="_<?php echo $sub['target']; ?>"<?php if ($sub['is_here']) echo ' aria-current="page"'; ?>><?php echo $sub['name']; ?></a></li>
                        <?php } ?>
                    </ul>
                    <?php } ?>
                </li>
                <?php } ?>
            </ul>

            <?php if ($use_shop) { ?>
            <h2>쇼핑</h2>
            <ul>
                <li><a href="<?php echo G5_SHOP_URL ?>/"<?php if (defined('_INDEX_') && $is_shop_page) echo ' aria-current="page"'; ?>>쇼핑몰 홈</a></li>
                <?php foreach (get_shop_category_array(true) as $cate) {
                    if (empty($cate['text'])) continue;
                    $row = $cate['text'];
                    $is_open = $is_shop_page && $ln_here_ca !== '' && strpos($ln_here_ca, $row['ca_id']) === 0;
                ?>
                <li>
                    <a href="<?php echo $row['url']; ?>"<?php if ($is_shop_page && $ln_here_ca === $row['ca_id']) echo ' aria-current="page"'; ?>><?php echo get_text($row['ca_name']); ?></a>
                    <?php if ($is_open && count($cate) > 1) { ?>
                    <ul>
                        <?php foreach ($cate as $key => $sub) {
                            if ($key === 'text' || empty($sub['text'])) continue;
                        ?>
                        <li><a href="<?php echo $sub['text']['url']; ?>"<?php if (strpos($ln_here_ca, $sub['text']['ca_id']) === 0) echo ' aria-current="page"'; ?>><?php echo get_text($sub['text']['ca_name']); ?></a></li>
                        <?php } ?>
                    </ul>
                    <?php } ?>
                </li>
                <?php } ?>
                <li><a href="<?php echo G5_SHOP_URL ?>/cart.php"<?php if ($is_shop_page && $here_file === 'cart') echo ' aria-current="page"'; ?>>장바구니<?php if ($cart_count) echo '<span class="count">'.$cart_count.'</span>'; ?></a></li>
                <li><a href="<?php echo G5_SHOP_URL ?>/orderinquiry.php"<?php if ($here_file === 'orderinquiry') echo ' aria-current="page"'; ?>>주문내역</a></li>
            </ul>
            <?php } ?>

            <h2>도움말</h2>
            <ul>
                <li><a href="<?php echo G5_BBS_URL ?>/faq.php"<?php if ($here_file === 'faq') echo ' aria-current="page"'; ?>>FAQ</a></li>
                <li><a href="<?php echo G5_BBS_URL ?>/qalist.php"<?php if (strpos($here_file, 'qa') === 0) echo ' aria-current="page"'; ?>>1:1문의</a></li>
            </ul>
        </nav>

        <?php echo outlogin('side'); // 로그인, 내 정보 ?>
    </div>
    <div id="ln_dim"></div>

    <script>
    jQuery(function($){
        var $html = $("html"), $open = $("#ln_open");

        function menu(is_open) {
            $html.toggleClass("ln_menu_on", is_open);
            $open.attr("aria-expanded", is_open);
        }

        $open.on("click", function() { menu(true); });
        $("#ln_dim").on("click", function() { menu(false); $open.focus(); });

        $(document).on("keydown", function(e) {
            if (e.key === "Escape" && $html.hasClass("ln_menu_on")) {
                menu(false);
                $open.focus();
            }
            // 입력칸 밖에서 / 를 누르면 검색칸으로 간다.
            if (e.key === "/" && !e.ctrlKey && !e.metaKey && !e.altKey && !$(e.target).closest("input, textarea, select, [contenteditable]").length) {
                e.preventDefault();
                if ($open.is(":visible")) menu(true);
                $("#sch_stx").focus();
            }
        });

        // 메뉴가 길면 지금 보는 메뉴가 보이는 곳까지 내린다.
        var here = $("#ln_nav [aria-current]")[0], nav = $("#ln_nav")[0];
        if (here && here.offsetTop > nav.clientHeight) nav.scrollTop = here.offsetTop - nav.clientHeight / 2;
    });
    </script>
</div>
<!-- } 상단 끝 -->
