<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$posts = get_recent_post_details(array_slice(get_recent_posts(), 0, 22), 480, 320, 130);
$goods = get_theme_items(4, 4, 220); // 많이 팔린 상품
$poll = poll();
?>

<h2 class="sound_only">새 글</h2>
<div class="mm_wall">
    <a href="<?php echo $t_write_href; ?>" class="mm_new"><i class="fa fa-plus" aria-hidden="true"></i> 새 쪽지 쓰기</a>
    <?php foreach ($posts as $i => $post) {
        print_memo_note($post, $post['bo_subject']);
        if ($i === 4 && $goods) echo '<section class="mm_note mm_goods"><h2>요즘 인기 있는 상품 <a href="'.shop_type_url(4).'">더보기</a></h2>'.$goods.'</section>'.PHP_EOL;
        if ($i === 8 && $poll) echo '<div class="mm_note mm_poll">'.$poll.'</div>'.PHP_EOL;
    } ?>
</div>
<p class="mm_more"><a href="<?php echo G5_BBS_URL ?>/new.php" class="t_btn line">지난 쪽지 더 보기</a></p>

<?php
print_memo_script();

include_once(get_theme_path('tail.php'));
