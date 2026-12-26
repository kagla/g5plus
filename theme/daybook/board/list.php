<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 글 아래에 이어지는 목록은 짧게 볼 수 있는 베이직 테마의 표를 쓴다.
if ($wr_id) {
    include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/list.php');
    return;
}

list($notices, $posts) = get_theme_list_posts($list, 240, 180, 90);
include(get_theme_path('parts/board_open.php'));

// 같은 날 올라온 글끼리 묶어 왼쪽에 날짜를 한 번만 둔다.
$days = array();
foreach ($posts as $row) {
    $ymd = substr($row['wr_datetime'], 0, 10);
    if (!$days || $days[count($days) - 1][0] !== $ymd) $days[] = array($ymd, array());
    $days[count($days) - 1][1][] = $row;
}
?>

    <?php foreach ($days as $day) { ?>
    <section class="dy_sec">
        <?php echo get_daybook_leaf($day[0], 'h3'); ?>
        <ul>
            <?php foreach ($day[1] as $row) { ?>
            <li<?php if ($row['depth']) echo ' style="--depth:'.$row['depth'].'"'; ?>>
                <?php echo $row['check']; ?>
                <div>
                    <p class="tit"><?php if ($row['bo_name']) { ?><a href="<?php echo $row['bo_href']; ?>" class="ca"><?php echo $row['bo_name']; ?></a> <?php } ?><?php if ($row['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $row['href']; ?>"><?php echo $row['subject']; ?></a><?php echo get_theme_marks($row); ?></p>
                    <?php if ($row['excerpt']) { ?><p class="ex"><?php echo $row['excerpt']; ?></p><?php } ?>
                    <p class="who"><?php echo $row['name']; ?> <span><?php echo substr($row['wr_datetime'], 11, 5); ?></span> <span>조회 <?php echo number_format($row['wr_hit']); ?></span></p>
                </div>
                <?php if ($row['thumb']) { ?><img src="<?php echo $row['thumb']; ?>" alt="" width="240" height="180"<?php echo get_img_loading_attr('lazy'); ?>><?php } ?>
            </li>
            <?php } ?>
        </ul>
    </section>
    <?php } ?>

<?php
include(get_theme_path('parts/board_close.php'));
