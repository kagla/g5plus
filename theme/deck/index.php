<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

// 첫 칸은 모든 게시판의 새 글, 다음부터는 게시판마다 한 칸
$recent = get_recent_posts();
$groups = array('new' => array_slice($recent, 0, 15));
$by_board = get_theme_posts_by_board(12);
$boards = get_theme_boards();
foreach ($boards as $bo => $row) {
    if (isset($by_board[$bo])) $groups[$bo] = $by_board[$bo];
}

$columns = array();
foreach ($groups as $bo => $posts) {
    ob_start();
    foreach (get_recent_post_details($posts, 480, 270, 90) as $post)
        print_deck_card($post, $bo === 'new' ? $post['bo_subject'] : '');
    if (!$posts) echo '<p class="bx_empty">게시물이 없습니다.</p>';
    $columns[] = array(
        'id'    => $bo,
        'name'  => $bo === 'new' ? '새 글' : $boards[$bo]['bo_subject'],
        'href'  => $bo === 'new' ? G5_BBS_URL.'/new.php' : $boards[$bo]['href'],
        'write' => $bo === 'new' ? '' : get_pretty_url($bo, 'write'),
        'html'  => ob_get_clean(),
    );
}

// 마지막 칸은 인기글과 상품, 설문
ob_start();
?>
<ol class="dk_rank">
    <?php foreach (get_theme_popular_posts(8) as $i => $post) { ?>
    <li><b><?php echo $i + 1; ?></b><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a></li>
    <?php } ?>
</ol>
<?php if ($html = get_theme_items(4, 6, 128, 'main.60.php')) { ?>
<h3 class="dk_sub"><a href="<?php echo shop_type_url(4); ?>">인기상품</a></h3>
<?php echo $html; ?>
<?php } ?>
<?php
echo poll();
$columns[] = array('id'=>'popular', 'name'=>'인기', 'href'=>'', 'html'=>ob_get_clean());

print_deck_columns($columns);

include_once(get_theme_path('tail.php'));
