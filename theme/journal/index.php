<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$posts = array_values(array_filter(get_recent_posts(), function($post) { return !$post['is_secret']; }));

// 앞에 내세울 글: 새 글 16개 가운데 사진이 있고 조회수가 가장 많은 글. 그 아래에는 새 글 순서로 네 개를 둔다.
$news = get_recent_post_details(array_slice($posts, 0, 16), 640, 427, 200);
$lead = null;
foreach (sort_recent_posts($news, 'wr_hit') as $post) {
    if (!$lead || (!$lead['thumb'] && $post['thumb'])) $lead = $post;
}

$used = $lead ? array($lead['href']) : array();
$subs = array();
foreach (array(true, false) as $need_photo) { // 사진이 있는 글을 먼저 고른다
    foreach ($news as $post) {
        if (count($subs) >= 4 || in_array($post['href'], $used)) continue;
        if ($need_photo && !$post['thumb']) continue;
        $subs[] = $post;
        $used[] = $post['href'];
    }
}

$popular_posts = array_slice(sort_recent_posts($posts, 'wr_hit'), 0, 6);

// 게시판별 새 글: 갤러리는 아래에 사진으로 따로 보여 준다.
$boards = array();
foreach ($posts as $post) {
    if ($post['bo_table'] === 'gallery' || in_array($post['href'], $used)) continue;
    if (!isset($boards[$post['bo_table']])) {
        if (count($boards) >= 3) continue;
        $boards[$post['bo_table']] = array();
    }
    if (count($boards[$post['bo_table']]) < 6) $boards[$post['bo_table']][] = $post;
}

// 글 한 개의 아래 줄: 글쓴이와 날짜
function get_jn_byline($post)
{
    return '<p class="jn_by"><span>'.$post['name'].'</span> <span>'.$post['date'].'</span></p>';
}

function get_jn_comment($post)
{
    return $post['wr_comment'] ? '&nbsp;<span class="cnt"><span class="sound_only">댓글 </span>('.number_format($post['wr_comment']).')</span>' : '';
}
?>

<h2 class="sound_only">최근 글</h2>

<?php if ($lead) { ?>
<div class="jn_top">
    <article class="jn_lead<?php if (!$lead['thumb']) echo ' no_photo'; ?>">
        <div class="txt">
            <a href="<?php echo get_pretty_url($lead['bo_table']); ?>" class="jn_bo"><?php echo $lead['bo_subject']; ?></a>
            <h3><a href="<?php echo $lead['href']; ?>"><?php echo $lead['subject']; ?></a><?php echo get_jn_comment($lead); ?></h3>
            <p class="jn_ex"><?php echo $lead['excerpt']; ?></p>
            <?php echo get_jn_byline($lead); ?>
        </div>
        <?php if ($lead['thumb']) { ?><a href="<?php echo $lead['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><img src="<?php echo $lead['thumb']; ?>" alt="" width="640" height="427"></a><?php } ?>
    </article>

    <section class="jn_hot">
        <h2>많이 본 글</h2>
        <ol>
            <?php foreach ($popular_posts as $i => $post) { ?>
            <li><b><?php echo $i + 1; ?></b><span><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_jn_comment($post); ?></span></li>
            <?php } ?>
        </ol>
    </section>
</div>
<?php } else { ?>
<p class="bx_empty">게시물이 없습니다.</p>
<?php } ?>

<?php if ($subs) { ?>
<div class="jn_subs">
    <?php foreach ($subs as $post) { ?>
    <article>
        <?php if ($post['thumb']) { ?><a href="<?php echo $post['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><img src="<?php echo $post['thumb']; ?>" alt="" width="640" height="427"<?php echo get_img_loading_attr(); ?>></a><?php } ?>
        <a href="<?php echo get_pretty_url($post['bo_table']); ?>" class="jn_bo"><?php echo $post['bo_subject']; ?></a>
        <h3><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_jn_comment($post); ?></h3>
        <p class="jn_ex"><?php echo $post['excerpt']; ?></p>
        <?php echo get_jn_byline($post); ?>
    </article>
    <?php } ?>
</div>
<?php } ?>

<div class="jn_boards">
    <?php foreach ($boards as $table => $list) { ?>
    <section>
        <h2><a href="<?php echo get_pretty_url($table); ?>"><?php echo $list[0]['bo_subject']; ?></a></h2>
        <ul>
            <?php foreach ($list as $post) { ?>
            <li><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_jn_comment($post); ?><?php echo get_jn_byline($post); ?></li>
            <?php } ?>
        </ul>
    </section>
    <?php } ?>
</div>

<div class="jn_photo"><?php echo latest('pic_block', 'gallery', 5, 40); // 사용방법 : latest(모양, 게시판아이디, 출력라인, 글자수) ?></div>

<div class="jn_poll"><?php echo poll(); // 설문조사 ?></div>

<?php
include_once(get_theme_path('tail.php'));
