<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));

// 첫 구역 다음에 배너를 두어 상품이 먼저 보이게 한다.
$i = 0;
foreach (get_theme_item_types() as $type => $name) {
    if (!($html = get_theme_items($type, $i % 2 ? 8 : 7, 480))) continue;
?>
<section class="lk_sec <?php echo $i % 2 ? '' : 'lk_big'; ?>">
    <h2><?php echo $name; ?> <a href="<?php echo shop_type_url($type); ?>">모두 보기</a></h2>
    <?php echo $html; ?>
</section>
<?php
    if (!$i++) echo display_banner('메인', 'mainbanner.10.php'); // 메인배너
}
?>

<?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
