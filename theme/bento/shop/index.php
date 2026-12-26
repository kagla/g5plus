<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));

$best = get_theme_items(4, 5, 128, 'main.60.php'); // 많이 팔린 순서
?>

<div class="bt_shop_top">
    <?php echo display_banner('메인', 'mainbanner.10.php'); // 메인배너 ?>

    <?php if ($best) { ?>
    <section class="bt">
        <h2 class="bx_tit">인기상품 <a href="<?php echo shop_type_url(4); ?>">더보기</a></h2>
        <?php echo $best; ?>
    </section>
    <?php } ?>
</div>

<div class="bt_cates">
    <?php $i = 0; foreach ($t_cates as $cate) { // 상품 분류 ?>
    <a href="<?php echo $cate['text']['url']; ?>" class="bt bt_board b<?php echo $i++ % 4 + 1; ?>"><span class="n"><?php echo get_text($cate['text']['ca_name']); ?></span></a>
    <?php } ?>
</div>

<?php print_theme_item_sections(4, 290, array(4)); ?>

<?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
