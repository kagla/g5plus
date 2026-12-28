<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 주제(글) 표의 한 줄. $bo_name : 게시판이나 분류 이름, $last : 마지막으로 이야기가 오간 시각
function print_forum_topic($post, $bo_name, $last)
{
    // 댓글이 많은 글은 숫자를 진하게 보여 준다.
    $heat = $post['wr_comment'] >= 5 ? 'hot' : ($post['wr_comment'] ? 'warm' : '');
?>
<tr class="<?php if (!empty($post['is_now'])) echo 'is_now'; ?>">
    <td class="topic"<?php if (!empty($post['depth'])) echo ' style="--depth:'.$post['depth'].'"'; ?>>
        <div>
            <?php echo isset($post['check']) ? $post['check'] : ''; ?>
            <?php echo get_theme_avatar($post['mb_id'], $post['wr_name'], 38); ?>
            <div>
                <p class="tit"><?php if ($post['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php if (!empty($post['is_new'])) { ?> <span class="new_icon">NEW<span class="sound_only">새글</span></span><?php } ?></p>
                <p class="sub"><?php if ($bo_name) { ?><span class="dot t_av <?php echo get_theme_tone(strip_tags($bo_name)); ?>" aria-hidden="true"></span><?php echo $bo_name; ?> <?php } ?><span class="name"><?php echo $post['name']; ?></span><span class="ph"> · 댓글 <?php echo number_format($post['wr_comment']); ?> · <?php echo get_theme_ago($last); ?></span></p>
            </div>
        </div>
    </td>
    <td class="num <?php echo $heat; ?>"><?php echo number_format($post['wr_comment']); ?></td>
    <td class="num"><?php echo number_format($post['wr_hit']); ?></td>
    <td class="act"><?php echo get_theme_ago($last); ?></td>
</tr>
<?php
}

function print_forum_topics_head($title='주제')
{
?>
<thead><tr><th scope="col" class="topic"><?php echo $title; ?></th><th scope="col" class="num">댓글</th><th scope="col" class="num">조회</th><th scope="col" class="act">마지막 활동</th></tr></thead>
<?php
}
