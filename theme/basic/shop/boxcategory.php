<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('shop/style.css').'">', 0);

$mshop_categories = get_shop_category_array(true);
?>

<!-- 쇼핑몰 카테고리 시작 { -->
<nav id="side_cate">
    <h2 class="bx_tit">카테고리</h2>
    <ul>
        <?php
        // 1단계 분류 판매 가능한 것만
        foreach($mshop_categories as $cate1) {
            if( empty($cate1) ) continue;

            $row = $cate1['text'];
            // 2단계 분류 판매 가능한 것만
            $count = ((int) count($cate1)) - 1;
        ?>
        <li class="side_cate_1">
            <a href="<?php echo $row['url']; ?>"><?php echo $row['ca_name']; ?><?php if ($count) echo '<i class="fa fa-angle-right" aria-hidden="true"></i>'; ?></a>
            <?php
            $j=0;
            foreach($cate1 as $key=>$cate2) {
            if( empty($cate2) || $key === 'text' ) continue;

            $row2 = $cate2['text'];
            if ($j==0) echo '<ul class="side_cate_2">';
            ?>
                <li><a href="<?php echo $row2['url']; ?>"><?php echo $row2['ca_name']; ?></a></li>
            <?php $j++; }   //end for
            if ($j>0) echo '</ul>';
            ?>
        </li>
        <?php }   //end for ?>
    </ul>
</nav>
<!-- } 쇼핑몰 카테고리 끝 -->
