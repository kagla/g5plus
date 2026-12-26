<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가
// 테마의 shop/shop.head.php 가 불러오는 공통 틀. 위쪽 모양은 테마의 top.php 에 있다.

$q = isset($_GET['q']) ? clean_xss_tags($_GET['q'], 1, 1) : '';

include_once(get_theme_path('parts/start.php'));

add_javascript('<script src="'.G5_JS_URL.'/owlcarousel/owl.carousel.min.js"></script>', 10);
add_stylesheet('<link rel="stylesheet" href="'.G5_JS_URL.'/owlcarousel/owl.carousel.css">', 0);
add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('shop/style.css').'">', 0);

include_once(get_theme_path('top.php'));
include_once(get_theme_path('shop/quick.php')); // 빠른 메뉴

$content_class = array('shop-content');
if (isset($it_id) && isset($it['it_id']) && $it_id === $it['it_id']) $content_class[] = 'is_item';
if (defined('IS_SHOP_SEARCH') && IS_SHOP_SEARCH) $content_class[] = 'is_search';
if (defined('_INDEX_') && _INDEX_) $content_class[] = 'is_index';
?>

<!-- 전체 콘텐츠 시작 { -->
<div id="wrapper"<?php if (defined('G5_IS_COMMUNITY_PAGE') && G5_IS_COMMUNITY_PAGE) echo ' class="is_community"'; ?>>
    <div id="container" class="is_shop">
        <!-- .shop-content 시작 { -->
        <div class="<?php echo implode(' ', $content_class); ?>">
            <?php if ((!$bo_table || $w == 's' ) && !defined('_INDEX_')) { ?><div id="wrapper_title"><?php echo $g5['title'] ?></div><?php } ?>
