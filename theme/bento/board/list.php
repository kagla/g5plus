<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 글 아래에 이어지는 목록은 짧게 볼 수 있는 베이직 테마의 표를 쓴다.
if ($wr_id) {
    include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/list.php');
    return;
}

list($notices, $posts) = get_theme_list_posts($list, 480, 300, 130);
include(get_theme_path('parts/board_open.php'));
?>

    <div class="bt_posts">
        <?php foreach ($posts as $row) { ?>
        <article class="bt<?php if ($row['thumb']) echo ' has_pic'; if ($row['depth']) echo ' is_reply'; ?>">
            <p class="lab">
                <?php echo $row['check']; ?>
                <?php if ($row['bo_name']) { ?><a href="<?php echo $row['bo_href']; ?>"><?php echo $row['bo_name']; ?></a><?php } ?>
                <?php if ($row['depth']) { ?><span>답변</span><?php } ?>
                <span class="d"><?php echo $row['date']; ?></span>
            </p>
            <h3><?php if ($row['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $row['href']; ?>" class="all"><?php echo $row['subject']; ?></a><?php echo get_theme_marks($row); ?></h3>
            <?php if ($row['thumb']) { ?><img src="<?php echo $row['thumb']; ?>" alt="" width="480" height="300"<?php echo get_img_loading_attr('lazy'); ?>><?php } ?>
            <?php if ($row['excerpt']) { ?><p class="ex"><?php echo $row['excerpt']; ?></p><?php } ?>
            <p class="meta"><?php echo $row['name']; ?><span>조회 <?php echo number_format($row['wr_hit']); ?></span><?php if (!empty($row['wr_good'])) { ?><span>추천 <?php echo number_format($row['wr_good']); ?></span><?php } ?></p>
        </article>
        <?php } ?>
    </div>

<?php
include(get_theme_path('parts/board_close.php'));
