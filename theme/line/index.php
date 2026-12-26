<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$posts = get_recent_posts();

// 인기글: 최근 글 가운데 조회수가 많은 글. 비밀글은 뺀다.
$popular_posts = array_slice(sort_recent_posts(array_filter($posts, function($post) { return !$post['is_secret']; }), 'wr_hit'), 0, 8);

// 최근 글 40개를 날짜별로 묶는다. 위쪽의 게시판 단추로 골라 볼 수 있다.
$days = $boards = array();
foreach (array_slice($posts, 0, 40) as $post) {
    $days[substr($post['wr_datetime'], 0, 10)][] = $post;
    $boards[$post['bo_table']] = $post['bo_subject'];
}
krsort($days);

function get_ln_day_name($day)
{
    $time = strtotime($day);
    $ago = (int) round((strtotime(G5_TIME_YMD) - $time) / 86400);
    $names = array(0 => '오늘', 1 => '어제', 2 => '그저께');
    $date = (date('Y', $time) === substr(G5_TIME_YMD, 0, 4) ? '' : date('Y년 ', $time)).date('n월 j일', $time).' '.get_yoil($day).'요일';

    return isset($names[$ago]) ? '<b>'.$names[$ago].'</b> '.$date : '<b>'.$date.'</b>';
}
?>

<div class="ln_main">
    <h2 class="sound_only">최근 글</h2>
    <?php if ($boards) { ?>
    <div id="ln_filter" role="group" aria-label="게시판 골라 보기">
        <button type="button" data-board="" aria-pressed="true">전체</button>
        <?php foreach ($boards as $table => $name) { ?>
        <button type="button" data-board="<?php echo $table; ?>" aria-pressed="false"><?php echo $name; ?></button>
        <?php } ?>
    </div>
    <?php } ?>

    <?php foreach ($days as $day => $list) { ?>
    <section class="ln_day">
        <h3><?php echo get_ln_day_name($day); ?></h3>
        <ul>
            <?php foreach ($list as $post) { ?>
            <li data-board="<?php echo $post['bo_table']; ?>">
                <span class="bo"><?php echo $post['bo_subject']; ?></span>
                <span class="tit">
                    <a href="<?php echo $post['href']; ?>"><?php if ($post['is_secret']) echo '<i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> '; ?><?php echo $post['subject']; ?></a><?php if ($post['wr_comment']) { ?><span class="cnt"><span class="sound_only">댓글 </span>(<?php echo number_format($post['wr_comment']); ?>)</span><?php } ?>
                </span>
                <span class="who"><?php echo $post['name']; ?></span>
                <span class="when"><?php echo substr($post['wr_datetime'], 11, 5); ?></span>
            </li>
            <?php } ?>
        </ul>
    </section>
    <?php } ?>
    <?php if (!$days) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>

    <a href="<?php echo G5_BBS_URL ?>/new.php" class="idx_more">새글 모두 보기</a>
</div>

<div class="ln_rail">
    <?php echo latest('basic', 'notice', 4, 40); // 사용방법 : latest(모양, 게시판아이디, 출력라인, 글자수) ?>

    <section class="bx">
        <h2 class="bx_tit">인기글</h2>
        <?php if ($popular_posts) { ?>
        <ol class="bx_rank">
            <?php foreach ($popular_posts as $i => $post) { ?>
            <li><a href="<?php echo $post['href']; ?>"><b><?php echo $i + 1; ?></b><span class="t"><?php echo $post['subject']; ?></span></a></li>
            <?php } ?>
        </ol>
        <?php } else { ?>
        <p class="bx_empty">게시물이 없습니다.</p>
        <?php } ?>
    </section>

    <?php echo latest('pic_block', 'gallery', 6, 23); ?>

    <?php echo poll(); // 설문조사 ?>
</div>

<script>
jQuery(function($){
    var $buttons = $("#ln_filter button"), $rows = $(".ln_day li");

    $buttons.on("click", function() {
        var board = $(this).data("board");

        $buttons.attr("aria-pressed", "false");
        $(this).attr("aria-pressed", "true");
        $rows.each(function() {
            this.hidden = board !== "" && this.getAttribute("data-board") !== board;
        });
        // 남은 글이 없는 날은 감춘다.
        $(".ln_day").each(function() {
            this.hidden = !$(this).find("li:not([hidden])").length;
        });
    });
});
</script>

<?php
include_once(get_theme_path('tail.php'));
