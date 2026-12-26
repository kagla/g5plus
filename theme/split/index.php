<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$posts = get_recent_post_details(array_slice(get_recent_posts(), 0, 30), 160, 120, 70);
$popular = get_recent_post_details(get_theme_popular_posts(8), 640, 360, 170);
?>

<section class="sp_list">
    <div class="sp_top">
        <h2>새 글</h2>
        <a href="<?php echo $t_write_href; ?>" class="t_btn"><i class="fa fa-pencil" aria-hidden="true"></i> 글쓰기</a>
    </div>
    <ul class="sp_rows">
        <?php foreach ($posts as $post) print_split_row($post, $post['bo_subject']); ?>
    </ul>
    <?php if (!$posts) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>
    <a href="<?php echo G5_BBS_URL ?>/new.php" class="sp_more">새글 모두 보기</a>
</section>

<div class="sp_read">
    <?php if ($popular) { ?>
    <h2>많이 읽은 글</h2>
    <div class="sp_arts">
        <?php foreach ($popular as $post) print_split_article($post); ?>
    </div>
    <?php } ?>

    <?php if ($html = get_theme_items(4, 4)) { // 많이 팔린 상품 ?>
    <section class="sp_items">
        <h2 class="bx_tit">인기상품 <a href="<?php echo shop_type_url(4); ?>">더보기</a></h2>
        <?php echo $html; ?>
    </section>
    <?php } ?>

    <?php echo poll(); // 설문조사 ?>
</div>

<?php
print_split_script();

include_once(get_theme_path('tail.php'));
