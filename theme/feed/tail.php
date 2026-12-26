<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/shop.tail.php'));
    return;
}

// 인기글: 최근 글 가운데 조회수가 많은 글. 비밀글은 뺀다.
$popular_posts = array_slice(sort_recent_posts(array_filter(get_recent_posts(), function($post) { return !$post['is_secret']; }), 'wr_hit'), 0, 7);
?>
        </div>
    </div>

    <div id="fd_side">
        <?php echo $fd_user; ?>

        <section class="bx">
            <h2 class="bx_tit">인기글</h2>
            <?php if ($popular_posts) { ?>
            <ol class="fd_rank">
                <?php foreach ($popular_posts as $i => $post) { ?>
                <li><a href="<?php echo $post['href']; ?>"><b><?php echo $i + 1; ?></b><span class="t"><?php echo $post['subject']; ?></span></a></li>
                <?php } ?>
            </ol>
            <?php } else { ?>
            <p class="bx_empty">게시물이 없습니다.</p>
            <?php } ?>
        </section>

        <?php echo latest('basic', 'notice', 4, 40); // 사용방법 : latest(모양, 게시판아이디, 출력라인, 글자수) ?>

        <?php if ($use_shop && $default['de_type4_list_use']) { // 많이 팔린 순서
            $list = new item_list();
            $list->set_type(4);
            $list->set_order_by('it_sum_qty desc, it_order, it_id desc');
            $list->set_list_skin(get_theme_path('shop/main.60.php'));
            $list->set_list_mod(1);
            $list->set_list_row(3);
        ?>
        <section class="bx">
            <h2 class="bx_tit">인기상품 <a href="<?php echo shop_type_url(4); ?>">더보기</a></h2>
            <?php echo $list->run(); ?>
        </section>
        <?php } ?>

        <?php echo poll(); // 설문조사 ?>
    </div>
</div>
<!-- } 콘텐츠 끝 -->

<?php include_once(get_theme_path('bottom.php')); ?>

<script>
$(function() {
    // 폰트 리사이즈 쿠키있으면 실행
    font_resize("container", get_cookie("ck_font_resize_rmv_class"), get_cookie("ck_font_resize_add_class"));
});
</script>

<?php
include_once(get_theme_path('tail.sub.php'));
