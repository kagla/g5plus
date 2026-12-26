<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));

$best = get_theme_items(4, 7, 128, 'main.60.php'); // 많이 팔린 순서
?>

<div class="fr_shop">
    <div>
        <?php echo display_banner('메인', 'mainbanner.10.php'); // 메인배너 ?>
        <?php print_theme_item_sections(4, 290, array(4)); ?>
        <?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>
    </div>

    <aside>
        <section class="fr_box">
            <h2>상품 분류</h2>
            <ul class="cates"><?php print_theme_cates(); ?></ul>
        </section>
        <?php if ($best) { ?>
        <section class="fr_box">
            <h2>인기상품 <a href="<?php echo shop_type_url(4); ?>">더보기</a></h2>
            <?php echo $best; ?>
        </section>
        <?php } ?>
    </aside>
</div>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
