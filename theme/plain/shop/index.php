<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));
?>

<?php foreach (get_theme_item_types() as $type => $name) {
    if (!($html = get_theme_items($type, 8, 220, 'main.text.php'))) continue;
?>
<section class="pl_sec">
    <h2><?php echo $name; ?></h2>
    <?php echo $html; ?>
    <p class="pl_more"><a href="<?php echo shop_type_url($type); ?>"><?php echo $name; ?> 사진으로 보기</a></p>
</section>
<?php } ?>

<?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
