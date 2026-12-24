<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
?>

<!-- 상품진열 60 시작 { : 옆 자리에 두는 작은 사진과 이름, 가격 -->
<?php if ($list) { ?>
<ul class="bx_pic">
    <?php foreach ((array) $list as $row) { ?>
    <li><a href="<?php echo shop_item_url($row['it_id']); ?>">
        <?php echo get_it_image($row['it_id'], 128, 128, '', '', ''); ?>
        <span>
            <span class="t"><?php echo get_text(stripslashes($row['it_name'])); ?></span>
            <span class="p"><?php echo get_item_sale_rate($row); ?><?php echo display_price(get_price($row), $row['it_tel_inq']); ?></span>
        </span>
    </a></li>
    <?php } ?>
</ul>
<?php } else { ?>
<p class="bx_empty">등록된 상품이 없습니다.</p>
<?php } ?>
<!-- } 상품진열 60 끝 -->
