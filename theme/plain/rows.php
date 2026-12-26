<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 오늘, 어제, 그 전은 날짜
function get_plain_day($datetime)
{
    $ymd = substr($datetime, 0, 10);
    if ($ymd === G5_TIME_YMD) return '오늘';
    if ($ymd === date('Y-m-d', G5_SERVER_TIME - 86400)) return '어제';

    return date(substr($ymd, 0, 4) === date('Y', G5_SERVER_TIME) ? 'n월 j일' : 'Y년 n월 j일', strtotime($datetime));
}

// 글 제목 목록. 댓글이 많은 글일수록 제목이 크다. $name_field : 제목 아래에 보일 게시판이나 분류 이름의 칸, $href_field : 그 주소의 칸
function print_plain_posts($posts, $name_field, $href_field='')
{
    $day = '';
    echo '<ul class="pl_posts">'.PHP_EOL;
    foreach ($posts as $post) {
        $name = get_plain_day($post['wr_datetime']);
        $size = $post['wr_comment'] >= 4 ? 'big' : ($post['wr_comment'] >= 2 ? 'mid' : '');
        $label = $post[$name_field];
?>
<li class="<?php echo $size; ?>"<?php if (!empty($post['depth'])) echo ' style="--depth:'.$post['depth'].'"'; ?>>
    <?php if ($name !== $day) { $day = $name; ?><p class="day"><?php echo $day; ?></p><?php } ?>
    <p class="tit"><?php echo isset($post['check']) ? $post['check'] : ''; ?><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></p>
    <p class="sub"><?php
        if ($label) echo ($href_field ? '<a href="'.$post[$href_field].'">'.$label.'</a>' : $label).', ';
        echo $post['name'];
        if ($post['is_secret']) echo ', 비밀글';
        echo ', '.substr($post['wr_datetime'], 11, 5);
    ?></p>
</li>
<?php
    }
    echo '</ul>'.PHP_EOL;
}
