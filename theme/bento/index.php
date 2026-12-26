<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$popular = get_theme_popular_posts(7);

// 큰 상자에는 많이 읽은 글 가운데 사진이 있는 것을 먼저 고른다.
$hot = get_recent_post_details($popular, 640, 400, 150);
foreach ($hot as $post) {
    if ($post['thumb']) {
        $hot = array($post);
        break;
    }
}
$hot = array_slice($hot, 0, 1);
$popular = array_filter($popular, function($post) use ($hot) { return $post['href'] !== $hot[0]['href']; });

$posts = array_slice(get_recent_posts(), 0, 9);
$boards = array_filter(get_theme_boards(), function($row) { return $row['bo_count_write'] > 0; });

// 사진이 있는 최근 글 네 개
$photos = array();
foreach (get_recent_post_details(array_slice(get_recent_posts(), 0, 30), 300, 300, 0) as $post) {
    if ($post['thumb'] && (!$hot || $post['href'] !== $hot[0]['href'])) $photos[] = $post;
}
$photos = array_slice($photos, 0, 4);
$poll = poll();
?>

<h2 class="sound_only">첫 화면</h2>

<div id="bt_grid">
    <?php foreach ($hot as $post) { // 가장 많이 읽은 글 ?>
    <article class="bt bt_hot">
        <p class="lab">많이 읽은 글 · <?php echo $post['bo_subject']; ?></p>
        <h3><a href="<?php echo $post['href']; ?>" class="all"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></h3>
        <?php if ($post['excerpt']) { ?><p class="ex"><?php echo $post['excerpt']; ?></p><?php } ?>
        <?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" width="640" height="400"><?php } ?>
        <p class="meta"><?php echo $post['name']; ?> · <?php echo get_theme_ago($post['wr_datetime']); ?> · 조회 <?php echo number_format($post['wr_hit']); ?></p>
    </article>
    <?php } ?>

    <section class="bt bt_new">
        <h3 class="bx_tit">새 글 <a href="<?php echo G5_BBS_URL ?>/new.php">더보기</a></h3>
        <ul>
            <?php foreach ($posts as $post) { ?>
            <li><span class="bo"><?php echo $post['bo_subject']; ?></span><a href="<?php echo $post['href']; ?>" class="t"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?><span class="d"><?php echo $post['date']; ?></span></li>
            <?php } ?>
        </ul>
        <?php if (!$posts) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>
    </section>

    <section class="bt bt_me">
        <?php if ($is_member) { ?>
        <p class="big"><?php echo get_text($member['mb_nick']); ?>님,<br>어서 오세요</p>
        <?php } else { ?>
        <p class="big">어서 오세요</p>
        <?php } ?>
        <?php echo $t_user; ?>
        <a href="<?php echo $t_write_href; ?>" class="t_btn"><i class="fa fa-pencil" aria-hidden="true"></i> 글쓰기</a>
    </section>

    <?php if ($popular) { ?>
    <section class="bt bt_rank">
        <h3 class="bx_tit">인기글</h3>
        <ol>
            <?php foreach (array_values($popular) as $i => $post) { ?>
            <li><b><?php echo $i + 1; ?></b><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a></li>
            <?php } ?>
        </ol>
    </section>
    <?php } ?>

    <?php if ($photos) { ?>
    <section class="bt bt_photo">
        <h3 class="sound_only">사진이 있는 글</h3>
        <?php foreach ($photos as $post) { ?>
        <a href="<?php echo $post['href']; ?>"><img src="<?php echo $post['thumb']; ?>" alt="" width="300" height="300"<?php echo get_img_loading_attr('lazy'); ?>><span><?php echo $post['subject']; ?></span></a>
        <?php } ?>
    </section>
    <?php } ?>

    <div class="bt_boards">
        <?php foreach (array_values($boards) as $i => $row) { // 게시판마다 하나씩 ?>
        <a href="<?php echo $row['href']; ?>" class="bt bt_board b<?php echo $i % 4 + 1; ?>">
            <span class="n"><?php echo $row['bo_subject']; ?></span>
            <span class="c"><b><?php echo number_format($row['bo_count_write']); ?></b>개의 글</span>
        </a>
        <?php } ?>
    </div>

    <?php if ($html = get_theme_items(4, $poll ? 3 : 4)) { // 많이 팔린 상품 ?>
    <section class="bt bt_shop<?php if (!$poll) echo ' is_wide'; ?>">
        <h3 class="bx_tit">인기상품 <a href="<?php echo shop_type_url(4); ?>">더보기</a></h3>
        <?php echo $html; ?>
    </section>
    <?php } ?>

    <?php if ($poll) { ?><div class="bt bt_poll"><?php echo $poll; ?></div><?php } ?>
</div>

<?php
include_once(get_theme_path('tail.php'));
