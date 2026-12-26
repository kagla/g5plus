<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$boards = get_theme_boards();
$lines = get_theme_posts_by_board(10);
?>

<div id="mt_title">
    <p>왼쪽이 새 글입니다. <span><i aria-hidden="true"></i> 댓글이 많은 글</span></p>
    <a href="<?php echo $t_write_href; ?>" class="t_btn"><i class="fa fa-pencil" aria-hidden="true"></i> 글쓰기</a>
</div>

<?php foreach ($lines as $bo => $posts) { $name = $posts[0]['bo_subject']; ?>
<section class="mt_line <?php echo get_theme_tone($name); ?>">
    <h2><a href="<?php echo get_pretty_url($bo); ?>"><?php echo get_metro_badge($name); ?><span class="n"><?php echo $name; ?></span></a> <small>글 <?php echo number_format($boards[$bo]['bo_count_write']); ?></small></h2>
    <ol class="t_scroll">
        <?php foreach (get_recent_post_details($posts, 360, 240, 0) as $post) print_metro_station($post); ?>
    </ol>
</section>
<?php } ?>
<?php if (!$lines) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>

<?php if ($html = get_theme_items(4, 8)) { // 많이 팔린 상품 ?>
<section class="mt_line mt_goods">
    <h2><a href="<?php echo shop_type_url(4); ?>"><span class="mt_no" aria-hidden="true"><i class="fa fa-shopping-bag"></i></span><span class="n">인기상품</span></a> <small>쇼핑</small></h2>
    <?php echo $html; ?>
</section>
<?php } ?>

<?php echo poll(); // 설문조사 ?>

<?php
include_once(get_theme_path('tail.php'));
