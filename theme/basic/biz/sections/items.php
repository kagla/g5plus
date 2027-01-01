<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 쇼핑몰의 상품. count : 개수, cate : 분류 번호, kind : 상품유형 번호, cols : 한 줄에 놓는 수
$s += array('count' => 4, 'cate' => '', 'kind' => 0, 'cols' => 4, 'more' => '');
$items = get_site_items($s['count'], $s['cate'], $s['kind']);
if (!$items) return;
?>
<ul class="s_items" style="--cols:<?php echo $s['cols']; ?>">
    <?php foreach ($items as $item) { ?>
    <li>
        <a href="<?php echo $item['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><?php echo $item['photo']; ?></a>
        <h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a></h3>
        <p class="cost"><span><?php echo $item['rate'].$item['price']; ?><?php if ($item['cust']) echo '<del>'.$item['cust'].'</del>'; ?></span><?php print_site_cart_button($item, '담기', 'add'); ?></p>
    </li>
    <?php } ?>
</ul>
<?php if ($s['more']) { ?><p class="s_more"><a href="<?php echo G5_SHOP_URL; ?>/"><?php echo $s['more']; ?><?php echo get_site_icon('arrow-right'); ?></a></p><?php } ?>
