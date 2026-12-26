<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$day = get_daybook_day();
$month = substr($day ? $day : G5_TIME_YMD, 0, 7);
$first = strtotime($month.'-01');
$last_day = (int) date('t', $first);

// 달력은 새글 자료로 그린다. 환경설정의 "최근게시물 삭제" 기간이 지난 글은 새글 자료에서 지워지므로, 자료가 남아 있는 달까지만 넘길 수 있다.
$days = array();
foreach (sort_recent_posts(get_recent_posts(1000, $month.'-01', $month.'-'.$last_day), 'wr_datetime') as $post)
    $days[substr($post['wr_datetime'], 0, 10)][] = $post;

if (strlen($day) < 10) $day = $days ? max(array_keys($days)) : ($month === substr(G5_TIME_YMD, 0, 7) ? G5_TIME_YMD : $month.'-01');

$oldest = sql_fetch(" select min(bn_datetime) as d from {$g5['board_new_table']} ");
$prev = $oldest['d'] && substr($oldest['d'], 0, 7) < $month ? date('Y-m', strtotime('-1 month', $first)) : '';
$next = $month < substr(G5_TIME_YMD, 0, 7) ? date('Y-m', strtotime('+1 month', $first)) : '';

$posts = isset($days[$day]) ? get_recent_post_details($days[$day], 240, 180, 80) : array();
$week = array('일', '월', '화', '수', '목', '금', '토');
?>

<div id="dy_home">
    <section id="dy_cal">
        <div class="head">
            <h2><?php echo date('Y년 n월', $first); ?></h2>
            <?php if ($prev) { ?><a href="<?php echo G5_URL ?>/?day=<?php echo $prev; ?>" title="이전 달"><i class="fa fa-angle-left" aria-hidden="true"></i><span class="sound_only">이전 달</span></a><?php } ?>
            <?php if ($next) { ?><a href="<?php echo G5_URL ?>/?day=<?php echo $next; ?>" title="다음 달"><i class="fa fa-angle-right" aria-hidden="true"></i><span class="sound_only">다음 달</span></a><?php } ?>
            <a href="<?php echo $t_write_href; ?>" class="t_btn"><i class="fa fa-pencil" aria-hidden="true"></i> 글쓰기</a>
        </div>
        <table>
            <caption class="sound_only">날마다 올라온 글</caption>
            <thead><tr><?php foreach ($week as $name) { ?><th scope="col"><?php echo $name; ?></th><?php } ?></tr></thead>
            <tbody>
                <?php
                // 첫 주의 빈칸은 0 이나 음수, 마지막 주의 빈칸은 말일보다 큰 수가 된다.
                for ($d = 1 - (int) date('w', $first); $d <= $last_day; ) {
                    echo '<tr>';
                    for ($i = 0; $i < 7; $i++, $d++) {
                        if ($d < 1 || $d > $last_day) { echo '<td class="out"></td>'; continue; }
                        $ymd = $month.'-'.sprintf('%02d', $d);
                        $list = isset($days[$ymd]) ? $days[$ymd] : array();
                ?>
                <td class="<?php if ($ymd === G5_TIME_YMD) echo 'is_today '; if ($ymd === $day) echo 'is_on'; ?>">
                    <?php if ($list) { ?>
                    <a href="<?php echo G5_URL ?>/?day=<?php echo $ymd; ?>" class="d"<?php if ($ymd === $day) echo ' aria-current="date"'; ?>><?php echo $d; ?><span class="sound_only">일, 글 <?php echo count($list); ?>개</span></a>
                    <ul>
                        <?php foreach (array_slice($list, 0, count($list) > 4 ? 3 : 4) as $post) { ?>
                        <li><a href="<?php echo $post['href']; ?>" class="t_av <?php echo get_theme_tone($post['bo_subject']); ?>"><?php echo $post['subject']; ?></a></li>
                        <?php } ?>
                    </ul>
                    <?php if (count($list) > 4) { ?><span class="more">그 밖에 <?php echo count($list) - 3; ?>개</span><?php } ?>
                    <?php } else { ?><span class="d"><?php echo $d; ?></span><?php } ?>
                </td>
                <?php
                    }
                    echo '</tr>';
                }
                ?>
            </tbody>
        </table>
        <p class="key"><?php foreach (get_theme_posts_by_board(1) as $bo => $list) { ?><a href="<?php echo get_pretty_url($bo); ?>"><span class="t_av <?php echo get_theme_tone($list[0]['bo_subject']); ?>" aria-hidden="true"></span><?php echo $list[0]['bo_subject']; ?></a><?php } ?></p>
    </section>

    <section id="dy_day">
        <div class="head"><?php echo get_daybook_leaf($day, 'h2'); ?><p><?php echo $posts ? '글 '.count($posts).'개' : '이날은 올라온 글이 없습니다.'; ?></p></div>
        <ul>
            <?php foreach ($posts as $post) { ?>
            <li>
                <time datetime="<?php echo date('c', strtotime($post['wr_datetime'])); ?>"><?php echo substr($post['wr_datetime'], 11, 5); ?></time>
                <div>
                    <h3><?php if ($post['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></h3>
                    <?php if ($post['excerpt']) { ?><p class="ex"><?php echo $post['excerpt']; ?></p><?php } ?>
                    <p class="who"><?php echo $post['bo_subject']; ?> · <?php echo $post['name']; ?></p>
                </div>
            </li>
            <?php } ?>
        </ul>
    </section>
</div>

<?php if ($html = get_theme_items(4, 5)) { // 많이 팔린 상품 ?>
<section class="dy_items">
    <h2 class="bx_tit">인기상품 <a href="<?php echo shop_type_url(4); ?>">더보기</a></h2>
    <?php echo $html; ?>
</section>
<?php } ?>

<?php echo poll(); // 설문조사 ?>

<?php
include_once(get_theme_path('tail.php'));
