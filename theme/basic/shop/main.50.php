<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
?>

<!-- 상품진열 50 시작 { : 옆 자리에 두는 순위 -->
<?php if ($list) { ?>
<ol class="bx_rank">
    <?php foreach (array_values((array) $list) as $i => $row) { ?>
    <li><a href="<?php echo shop_item_url($row['it_id']); ?>">
        <b><?php echo $i + 1; ?></b>
        <span class="t"><?php echo get_text(stripslashes($row['it_name'])); ?></span>
    </a></li>
    <?php } ?>
</ol>
<?php } else { ?>
<p class="bx_empty">등록된 상품이 없습니다.</p>
<?php } ?>
<!-- } 상품진열 50 끝 -->
