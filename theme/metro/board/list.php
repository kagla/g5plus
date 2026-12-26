<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

list($notices, $posts) = get_theme_list_posts($list, 240, 160, $wr_id ? 0 : 100);
include(get_theme_path('parts/board_open.php'));
?>

    <ul class="mt_rail <?php echo get_theme_tone(get_text($board['bo_subject'])); ?>">
        <?php foreach ($posts as $row) { ?>
        <li class="<?php if ($row['is_now']) echo 'is_now '; if ($row['wr_comment'] >= 4) echo 'is_hub'; ?>"<?php if ($row['depth']) echo ' style="--depth:'.$row['depth'].'"'; ?>>
            <?php echo $row['check']; ?>
            <div>
                <p class="tit"><?php if ($row['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $row['href']; ?>"<?php if ($row['is_now']) echo ' aria-current="page"'; ?>><?php echo $row['subject']; ?></a><?php echo get_theme_marks($row); ?></p>
                <?php if (!$wr_id && $row['excerpt']) { ?><p class="ex"><?php echo $row['excerpt']; ?></p><?php } ?>
                <p class="who"><?php if ($row['bo_name']) { ?><a href="<?php echo $row['bo_href']; ?>"><?php echo $row['bo_name']; ?></a> <?php } ?><?php echo $row['name']; ?> <span><?php echo $row['date']; ?></span> <span>조회 <?php echo number_format($row['wr_hit']); ?></span></p>
            </div>
            <?php if (!$wr_id && $row['thumb']) { ?><img src="<?php echo $row['thumb']; ?>" alt="" width="240" height="160"<?php echo get_img_loading_attr('lazy'); ?>><?php } ?>
        </li>
        <?php } ?>
    </ul>

<?php
include(get_theme_path('parts/board_close.php'));
