<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 상품이 많지 않은 가게의 쇼핑몰 첫 화면: 분류마다 상품을 큰 사진으로 늘어놓는다. 테마의 shop/index.php 에서 불러온다.

include_once(get_theme_path('shop/shop.head.php'));
?>

<header class="s_shop_top">
    <h2><?php echo get_site('shop_name') ? get_site('shop_name') : '쇼핑'; ?></h2>
    <?php if (get_site('shop_lead')) { ?><p><?php echo get_site('shop_lead'); ?></p><?php } ?>
</header>
<?php echo display_banner('메인', 'mainbanner.10.php'); // 메인배너 ?>

<?php foreach ($t_cates as $cate) {
    $list = new item_list();
    $list->set_category($cate['text']['ca_id'], 1);
    $list->set_list_skin(get_theme_path('shop/main.10.php'));
    $list->set_list_mod(9);
    $list->set_list_row(1);
    $list->set_img_size(640, 640);
    foreach (array('it_name' => true, 'it_cust_price' => true, 'it_price' => true, 'it_basic' => true, 'it_id' => false, 'it_icon' => false, 'sns' => false, 'star' => false, 'wish' => false) as $name => $is_view) $list->set_view($name, $is_view);
    $html = $list->run();
    if (strpos($html, '<li') === false) continue;
?>
<section class="s_shelf">
    <h2><a href="<?php echo $cate['text']['url']; ?>"><?php echo get_text($cate['text']['ca_name']); ?></a></h2>
    <?php echo $html; ?>
</section>
<?php } ?>

<?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
