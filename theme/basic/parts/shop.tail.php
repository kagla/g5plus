<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

// 테마의 shop/shop.tail.php 가 불러오는 공통 틀
?>
        </div>
        <!-- } .shop-content 끝 -->
    </div>
</div>
<!-- } 전체 콘텐츠 끝 -->

<?php include_once(get_theme_path('bottom.php')); ?>

<script src="<?php echo G5_JS_URL; ?>/sns.js"></script>

<?php
include_once(get_theme_path('tail.sub.php'));
