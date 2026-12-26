<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));
?>

<?php echo display_banner('메인', 'mainbanner.10.php'); // 메인배너 ?>

<?php $i = 0; foreach (get_theme_item_types() as $type => $name) {
    if (!($html = get_theme_items($type, 8))) continue;
?>
<section class="mt_line mt_goods c<?php echo ++$i; ?>">
    <h2><a href="<?php echo shop_type_url($type); ?>"><span class="mt_no" aria-hidden="true"><?php echo mb_substr($name, 0, 1, 'UTF-8'); ?></span><span class="n"><?php echo $name; ?></span></a> <small><a href="<?php echo shop_type_url($type); ?>">모두 보기</a></small></h2>
    <?php echo $html; ?>
</section>
<?php } ?>

<?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
