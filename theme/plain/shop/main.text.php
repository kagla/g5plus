<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
?>

<!-- 상품진열 : 차림표처럼 이름과 가격만 적는다. 넓은 화면에서 마우스를 올리면 옆에 사진이 나온다 { -->
<ul class="pl_dots">
    <?php foreach ((array) $list as $row) { ?>
    <li><a href="<?php echo shop_item_url($row['it_id']); ?>">
        <span class="t"><?php echo get_text(stripslashes($row['it_name'])); ?></span><span class="p"><?php echo is_soldout($row['it_id'], true) ? '품절' : display_price(get_price($row), $row['it_tel_inq']); ?></span>
        <span class="pic" aria-hidden="true"><?php echo get_it_image($row['it_id'], 220, 220, '', '', ''); ?></span>
    </a></li>
    <?php } ?>
</ul>
<!-- } 상품진열 끝 -->
