<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 게시판의 새 글. board : 게시판 아이디, count : 개수, photo : 1 이면 사진으로 보여 준다
$s += array('board' => 'notice', 'count' => 5, 'photo' => 0, 'more' => '모두 보기');
$posts = get_site_posts($s['board'], $s['count'], $s['photo'] ? 480 : 0, 360, $s['photo'] ? 60 : 0);
if (!$posts) return;
?>
<ul class="<?php echo $s['photo'] ? 's_photos' : 's_list'; ?>">
    <?php foreach ($posts as $post) { ?>
    <li><a href="<?php echo $post['href']; ?>">
        <?php if ($s['photo']) echo $post['thumb'] ? '<img src="'.$post['thumb'].'" alt="" width="480" height="360"'.get_img_loading_attr('lazy').'>' : '<span class="no_img">'.get_site_icon('image').'</span>'; ?>
        <span class="t"><?php if ($post['is_secret']) echo get_site_icon('lock').' '; ?><?php echo $post['subject']; ?><?php if ($post['is_new'] && !$s['photo']) echo ' <span class="new_icon">NEW</span>'; ?></span>
        <span class="d"><?php echo $s['photo'] && $post['ca_name'] ? $post['ca_name'] : $post['date']; ?></span>
    </a></li>
    <?php } ?>
</ul>
<p class="s_more"><a href="<?php echo get_pretty_url($s['board']); ?>"><?php echo $s['more']; ?><?php echo get_site_icon('arrow-right'); ?></a></p>
