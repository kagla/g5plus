<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

// 게시판을 그룹마다 묶는다.
$groups = array();
foreach (get_theme_boards() as $bo => $row) $groups[$row['gr_subject']][$bo] = $row;

$last_posts = get_theme_posts_by_board(1);
$posts = get_recent_post_details(array_slice(get_recent_posts(), 0, 15), 0, 0, 0);
?>

<h2 class="sound_only">게시판</h2>

<?php foreach ($groups as $gr_subject => $boards) { ?>
<table class="fr_tbl fr_boards">
    <caption class="sound_only"><?php echo $gr_subject; ?></caption>
    <thead><tr><th scope="col"><?php echo $gr_subject; ?></th><th scope="col" class="num">주제</th><th scope="col" class="num">댓글</th><th scope="col" class="last">마지막 글</th></tr></thead>
    <tbody>
        <?php foreach ($boards as $bo => $row) {
            $post = isset($last_posts[$bo]) ? $last_posts[$bo][0] : null;
        ?>
        <tr>
            <td class="bo">
                <span class="t_av <?php echo get_theme_tone($row['bo_subject']); ?>" aria-hidden="true"><?php echo mb_substr($row['bo_subject'], 0, 1, 'UTF-8'); ?></span>
                <a href="<?php echo $row['href']; ?>"><?php echo $row['bo_subject']; ?></a>
            </td>
            <td class="num"><?php echo number_format($row['bo_count_write']); ?></td>
            <td class="num"><?php echo number_format($row['bo_count_comment']); ?></td>
            <td class="last">
                <?php if ($post) { ?>
                <a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a>
                <span><?php echo $post['name']; ?> · <?php echo get_theme_ago($post['wr_datetime']); ?></span>
                <?php } else { ?><span>아직 글이 없습니다</span><?php } ?>
            </td>
        </tr>
        <?php } ?>
    </tbody>
</table>
<?php } ?>

<?php if ($posts) { ?>
<table class="fr_tbl fr_topics">
    <caption class="sound_only">새로 올라온 이야기</caption>
    <?php print_forum_topics_head('새로 올라온 이야기'); ?>
    <tbody>
        <?php foreach ($posts as $post) print_forum_topic($post, $post['bo_subject'], $post['wr_datetime']); ?>
    </tbody>
</table>
<?php } ?>

<?php if ($html = get_theme_items(4, 5)) { // 많이 팔린 상품 ?>
<section class="fr_box fr_items">
    <h2>장터 인기상품 <a href="<?php echo shop_type_url(4); ?>">더보기</a></h2>
    <?php echo $html; ?>
</section>
<?php } ?>

<?php
include_once(get_theme_path('tail.php'));
