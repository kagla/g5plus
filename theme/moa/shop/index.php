<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));

// 상품유형별 진열. 출력 여부와 줄 수는 쇼핑몰설정에서 정하고, 모양은 이 테마의 것으로 통일한다.
$index_types = array(5=>'할인상품', 4=>'인기상품', 3=>'최신상품', 1=>'히트상품', 2=>'추천상품');
$is_first = true;

// 커뮤니티의 최근 글 가운데 사진이 있는 글
$photo_posts = G5_COMMUNITY_USE ? array_slice(array_filter(get_recent_post_details(array_slice(get_recent_posts(), 0, 24), 400, 300, 160), function($post) { return $post['thumb'] !== ''; }), 0, 4) : array();

print_moa_cates($moa_cates);
?>

<?php foreach ($index_types as $key => $val) {
    if (!$default['de_type'.$key.'_list_use']) continue;

    $list = new item_list();
    $list->set_type($key);
    if ($key == 4) $list->set_order_by('it_sum_qty desc, it_order, it_id desc'); // 많이 팔린 순서
    $list->set_list_skin(get_theme_path('shop/main.10.php'));
    $list->set_list_mod(4); // 넓은 화면에서 한 줄에 네 칸
    $list->set_img_size(290, 290);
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
<section id="idx_type<?php echo $key; ?>" class="moa_sec sct_wrap">
    <h2><?php echo $val; ?> <a href="<?php echo shop_type_url($key); ?>">더보기</a></h2>
    <?php echo $list->run(); ?>
</section>
<?php if ($is_first) { // 배너는 첫 진열 다음에
    echo display_banner('메인', 'mainbanner.10.php');
    $is_first = false;
}
} ?>

<?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>

<?php if ($photo_posts) { ?>
<section class="moa_sec">
    <h2>커뮤니티 사진 <a href="<?php echo G5_URL ?>/">더보기</a></h2>
    <?php print_moa_posts($photo_posts); ?>
</section>
<?php } ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
