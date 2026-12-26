<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

$q = isset($_GET['q']) ? clean_xss_tags($_GET['q'], 1, 1) : '';

include_once(get_theme_path('head.sub.php'));
include_once(G5_LIB_PATH.'/outlogin.lib.php');
include_once(G5_LIB_PATH.'/poll.lib.php');
include_once(G5_LIB_PATH.'/visit.lib.php');
include_once(G5_LIB_PATH.'/latest.lib.php');

add_javascript('<script src="'.G5_JS_URL.'/owlcarousel/owl.carousel.min.js"></script>', 10);
add_stylesheet('<link rel="stylesheet" href="'.G5_JS_URL.'/owlcarousel/owl.carousel.css">', 0);
add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('shop/style.css').'">', 0);

include_once(get_theme_path('top.php'));
include_once(get_theme_path('shop/quick.php')); // 빠른 메뉴

$content_class = array('shop-content');
if (isset($it_id) && isset($it['it_id']) && $it_id === $it['it_id']) $content_class[] = 'is_item';
if (defined('IS_SHOP_SEARCH') && IS_SHOP_SEARCH) $content_class[] = 'is_search';
if (defined('_INDEX_') && _INDEX_) $content_class[] = 'is_index';

$jn_here_ca = isset($ca_id) ? (string) $ca_id : '';
?>

<!-- 전체 콘텐츠 시작 { -->
<div id="wrapper"<?php if (defined('G5_IS_COMMUNITY_PAGE') && G5_IS_COMMUNITY_PAGE) echo ' class="is_community"'; ?>>
    <div id="container">
        <div id="jn_shop_bar">
            <ul>
                <?php foreach ($jn_cates as $cate) {
                    if (empty($cate['text'])) continue;
                ?>
                <li><a href="<?php echo $cate['text']['url']; ?>"<?php if ($jn_here_ca !== '' && strpos($jn_here_ca, $cate['text']['ca_id']) === 0) echo ' aria-current="page"'; ?>><?php echo get_text($cate['text']['ca_name']); ?></a></li>
                <?php } ?>
            </ul>
            <button type="button" class="btn_quick" data-quick="2">오늘 본 상품</button>
            <button type="button" class="btn_quick" data-quick="4">위시리스트</button>
        </div>

        <!-- .shop-content 시작 { -->
        <div class="<?php echo implode(' ', $content_class); ?>">
            <?php if ((!$bo_table || $w == 's' ) && !defined('_INDEX_')) { ?><div id="wrapper_title"><?php echo $g5['title'] ?></div><?php } ?>
