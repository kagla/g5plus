<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

// 최근 글 가운데 많이 본 글 네 개를 위에, 나머지는 새 글로 보여 준다. 비밀글은 뺀다.
$recent_posts = array_filter(get_recent_posts(), function($post) { return !$post['is_secret']; });
$popular_posts = array_slice(sort_recent_posts($recent_posts, 'wr_hit'), 0, 4);
$is_popular = array();
foreach ($popular_posts as $post) $is_popular[$post['bo_table'].'-'.$post['wr_id']] = true;
$new_posts = array_slice(array_filter($recent_posts, function($post) use ($is_popular) { return !isset($is_popular[$post['bo_table'].'-'.$post['wr_id']]); }), 0, 12);
?>

<?php print_moa_cates($moa_cates); ?>

<?php if ($popular_posts) { ?>
<section class="moa_sec">
    <h2>많이 본 글</h2>
    <?php print_moa_posts(get_recent_post_details($popular_posts, 400, 300, 160)); ?>
</section>
<?php } ?>

<?php if ($use_shop) { // 할인상품이 없으면 인기상품을 보여 준다
    foreach (array(5=>'할인상품', 4=>'인기상품') as $key => $val) {
        if (!$default['de_type'.$key.'_list_use']) continue;
        $list = new item_list();
        $list->set_type($key);
        $list->set_list_skin(get_theme_path('shop/main.10.php'));
        $list->set_list_mod(4);
        $list->set_list_row(1);
        $list->set_img_size(290, 290);
        $list->set_view('it_id', false);
        $list->set_view('it_name', true);
        $list->set_view('it_basic', false);
        $list->set_view('it_cust_price', true);
        $list->set_view('it_price', true);
        $list->set_view('it_icon', false);
        $list->set_view('sns', false);
        $list->set_view('star', false);
        $list->set_view('wish', false);
        $html = $list->run();
        if (strpos($html, 'sct_li') === false) continue;
?>
<section class="moa_sec sct_wrap">
    <h2><?php echo $val; ?> <a href="<?php echo shop_type_url($key); ?>">더보기</a></h2>
    <?php echo $html; ?>
</section>
<?php break; }
} ?>

<section class="moa_sec">
    <h2>새 글 <a href="<?php echo G5_BBS_URL ?>/new.php">더보기</a></h2>
    <?php if ($new_posts) print_moa_posts(get_recent_post_details($new_posts, 400, 300, 160));
    else { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>
</section>

<div class="moa_row">
    <?php echo latest('basic', 'notice', 5, 60); // 사용방법 : latest(모양, 게시판아이디, 출력라인, 글자수) ?>
    <?php echo poll(); // 설문조사 ?>
</div>

<?php
include_once(get_theme_path('tail.php'));
