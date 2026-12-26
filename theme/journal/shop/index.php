<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));

// 상품유형별 진열. 출력 여부와 줄 수는 쇼핑몰설정에서 정하고, 모양은 이 테마의 것으로 통일한다.
$index_types = array(5=>'할인상품', 3=>'최신상품', 1=>'히트상품', 2=>'추천상품');
?>

<?php if ($default['de_type4_list_use']) { // 많이 팔린 순서
    $list = new item_list();
    $list->set_type(4);
    $list->set_order_by('it_sum_qty desc, it_order, it_id desc');
    $list->set_list_skin(get_theme_path('shop/main.lead.php'));
    $list->set_list_mod(1);
    $list->set_list_row(6);
?>
<section class="jn_sec">
    <h2>인기상품 <a href="<?php echo shop_type_url(4); ?>">더보기</a></h2>
    <?php echo $list->run(); ?>
</section>
<?php } ?>

<?php foreach ($index_types as $key => $val) {
    if (!$default['de_type'.$key.'_list_use']) continue;

    $list = new item_list();
    $list->set_type($key);
    $list->set_list_skin(get_theme_path('shop/main.10.php'));
    $list->set_list_mod(4); // 넓은 화면에서 한 줄에 네 칸
    $list->set_img_size(264, 330);
    $list->set_view('it_id', false);
    $list->set_view('it_name', true);
    $list->set_view('it_basic', false);
    $list->set_view('it_cust_price', true);
    $list->set_view('it_price', true);
    $list->set_view('it_icon', false);
    $list->set_view('sns', false);
    $list->set_view('star', false);
    $list->set_view('wish', false);
?>
<section id="idx_type<?php echo $key; ?>" class="jn_sec sct_wrap">
    <h2><?php echo $val; ?> <a href="<?php echo shop_type_url($key); ?>">더보기</a></h2>
    <?php echo $list->run(); ?>
</section>
<?php if ($key == 5) { // 배너와 이벤트는 첫 진열 다음에 ?>
<div class="jn_ad">
    <?php echo display_banner('메인', 'mainbanner.10.php'); // 메인배너 ?>
    <?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>
</div>
<?php }
} ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
