<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 글을 말풍선으로 보여 준다. 날짜가 바뀌는 곳에 날짜를 넣고, 내가 쓴 글은 오른쪽에 둔다. $field : 말풍선 위에 보일 게시판이나 분류 이름의 칸
function print_talk_messages($posts, $name_field, $href_field='')
{
    global $member;

    $day = '';
    foreach ($posts as $post) {
        $time = strtotime($post['wr_datetime']);
        if ($day !== date('Ymd', $time)) {
            $day = date('Ymd', $time);
            echo '<p class="tk_day"><span>'.date('Y년 n월 j일', $time).' '.get_yoil($post['wr_datetime']).'요일</span></p>'.PHP_EOL;
        }
        $is_mine = $post['mb_id'] && $post['mb_id'] === $member['mb_id'];
        $label = $post[$name_field];
?>
<article class="tk_msg<?php if ($is_mine) echo ' is_mine'; if (!empty($post['depth'])) echo ' is_reply'; ?>">
    <?php echo get_theme_avatar($post['mb_id'], $post['wr_name'], 44); ?>
    <p class="who"><?php echo isset($post['check']) ? $post['check'] : ''; ?><span class="name"><?php echo $post['name']; ?></span></p>
    <div class="bub">
        <?php if ($label) { ?><p class="lab"><?php echo $href_field ? '<a href="'.$post[$href_field].'">'.$label.'</a>' : $label; ?></p><?php } ?>
        <h3><?php if ($post['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a></h3>
        <?php if ($post['excerpt']) { ?><p class="ex"><?php echo $post['excerpt']; ?></p><?php } ?>
        <?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" width="480" height="300"<?php echo get_img_loading_attr('lazy'); ?>><?php } ?>
    </div>
    <p class="sub">
        <?php if ($post['wr_comment']) { ?><a href="<?php echo $post['href']; ?>#bo_vc" class="cmt"><i class="fa fa-comment" aria-hidden="true"></i><span class="sound_only">댓글</span> <?php echo number_format($post['wr_comment']); ?></a><?php } ?>
        <?php if (!empty($post['wr_good'])) { ?><span><i class="fa fa-thumbs-up" aria-hidden="true"></i><span class="sound_only">추천</span> <?php echo number_format($post['wr_good']); ?></span><?php } ?>
        <time datetime="<?php echo date('c', $time); ?>"><?php echo (date('G', $time) < 12 ? '오전 ' : '오후 ').date('g:i', $time); ?></time>
    </p>
</article>
<?php
    }
}
