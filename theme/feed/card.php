<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 글 카드. 첫 화면(index.php)과 게시판 목록(board/list.php)이 함께 쓴다.

// 얼굴 사진. 올린 사진이 없으면 이름의 첫 글자를 보여 준다.
function get_fd_avatar($mb_id, $name, $size=40)
{
    $img = get_member_profile_img($mb_id, $size, $size, '');
    if (strpos($img, 'no_profile') === false) return '<span class="fd_av">'.$img.'</span>';

    $name = trim(strip_tags($name));
    return '<span class="fd_av c'.(hexdec(substr(md5($name), -6)) % 6 + 1).'" aria-hidden="true">'.mb_substr($name, 0, 1, 'UTF-8').'</span>';
}

// 얼마 전에 쓴 글인지
function get_fd_time($datetime)
{
    $time = strtotime($datetime);
    $ago = G5_SERVER_TIME - $time;

    if ($ago < 60) $text = '방금';
    else if ($ago < 3600) $text = floor($ago / 60).'분 전';
    else if ($ago < 86400) $text = floor($ago / 3600).'시간 전';
    else if ($ago < 86400 * 7) $text = floor($ago / 86400).'일 전';
    else $text = date(date('Y', $time) === substr(G5_TIME_YMD, 0, 4) ? 'n월 j일' : 'Y년 n월 j일', $time);

    return '<time datetime="'.date('c', $time).'" title="'.substr($datetime, 0, 16).'">'.$text.'</time>';
}

/* 카드 하나를 출력한다.
   href, subject, name, mb_id, wr_datetime, wr_comment, wr_hit 는 꼭 넣고 나머지는 있으면 넣는다.
   bo_name, bo_href : 게시판이나 분류의 이름과 주소, excerpt : 본문 앞부분, thumb : 사진 주소,
   wr_good : 추천 수(쓰지 않으면 넣지 않는다), is_secret, is_new, depth : 답변글의 깊이, check : 관리자 선택칸 */
function print_fd_card($post)
{
    $post += array('bo_name' => '', 'bo_href' => '', 'excerpt' => '', 'thumb' => '', 'is_secret' => false, 'is_new' => false, 'depth' => 0, 'check' => '');
?>
<article class="fd_card<?php if ($post['depth']) echo ' is_reply'; ?>"<?php if ($post['depth']) echo ' style="--depth:'.(int) $post['depth'].'"'; ?>>
    <header>
        <?php echo get_fd_avatar($post['mb_id'], $post['name']); ?>
        <div class="who">
            <span class="name"><?php echo $post['name']; ?></span>
            <span class="sub"><?php echo get_fd_time($post['wr_datetime']); ?><?php if ($post['bo_name']) { ?><a href="<?php echo $post['bo_href']; ?>"><?php echo $post['bo_name']; ?></a><?php } ?></span>
        </div>
        <?php echo $post['check']; ?>
    </header>
    <h3><a href="<?php echo $post['href']; ?>"><?php if ($post['is_secret']) echo '<i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> '; ?><?php echo $post['subject']; ?></a><?php if ($post['is_new']) { ?> <span class="new_icon">NEW<span class="sound_only">새글</span></span><?php } ?></h3>
    <?php if ($post['excerpt']) { ?><p class="ex"><?php echo $post['excerpt']; ?></p><?php } ?>
    <?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" class="pic" width="640" height="320"<?php echo get_img_loading_attr(); ?>><?php } ?>
    <footer>
        <?php if (isset($post['wr_good'])) { ?><span><i class="fa fa-thumbs-o-up" aria-hidden="true"></i><span class="sound_only">추천</span> <?php echo number_format($post['wr_good']); ?></span><?php } ?>
        <a href="<?php echo $post['href']; ?>#bo_vc"><i class="fa fa-comment-o" aria-hidden="true"></i><span class="sound_only">댓글</span> <?php echo number_format($post['wr_comment']); ?></a>
        <span class="hit">조회 <?php echo number_format($post['wr_hit']); ?></span>
    </footer>
</article>
<?php
}
