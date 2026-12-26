<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

list($notices, $posts) = get_theme_list_posts($list, 0, 0, 0);
include(get_theme_path('parts/board_open.php'));
?>

    <ul class="lk_rows">
        <?php foreach ($posts as $row) { ?>
        <li class="<?php if ($row['is_now']) echo 'is_now'; ?>">
            <p class="l"><?php echo $row['check']; ?><span class="d"><?php echo $row['date']; ?></span> <?php if ($row['bo_name']) { ?><a href="<?php echo $row['bo_href']; ?>"><?php echo $row['bo_name']; ?></a><?php } ?></p>
            <p class="tit"><?php if ($row['depth']) { ?><span class="re">답글</span> <?php } ?><?php if ($row['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $row['href']; ?>"><?php echo $row['subject']; ?></a><?php echo get_theme_marks($row); ?></p>
            <p class="r"><?php echo $row['name']; ?> <span>조회 <?php echo number_format($row['wr_hit']); ?></span></p>
        </li>
        <?php } ?>
    </ul>

<?php
include(get_theme_path('parts/board_close.php'));
