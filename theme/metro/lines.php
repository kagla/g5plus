<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 노선 번호: 메뉴에 있는 게시판은 메뉴 순서, 없는 게시판은 이름의 첫 글자. 색도 같은 순서로 정해진다(get_theme_tone).
function get_metro_badge($name)
{
    global $t_menus;

    $names = array_map('strip_tags', array_column(array_values((array) $t_menus), 'name'));
    $i = array_search($name, $names, true);

    return '<span class="mt_no" aria-hidden="true">'.($i === false ? mb_substr($name, 0, 1, 'UTF-8') : $i + 1).'</span>';
}

// 읽는 글의 바로 앞이나 뒤 글. 글 아래에 목록을 함께 보여 주는 게시판에서는 bbs/view.php 가 앞뒤 글을 구하지 않으므로 여기서 찾는다.
function get_metro_neighbor($is_next)
{
    global $write_table, $write, $bo_table, $qstr;

    $sign = $is_next ? '>' : '<';
    $desc = $is_next ? '' : 'desc';
    $num = (int) $write['wr_num'];
    $row = sql_fetch(" select wr_id, wr_subject from {$write_table}
                        where wr_is_comment = 0 and (wr_num {$sign} {$num} or (wr_num = {$num} and wr_reply {$sign} '".sql_real_escape_string($write['wr_reply'])."'))
                        order by wr_num {$desc}, wr_reply {$desc} limit 1 ");

    return empty($row['wr_id']) ? array('', '') : array(get_pretty_url($bo_table, $row['wr_id'], $qstr), get_text(cut_str($row['wr_subject'], 255)));
}

// 가로 노선의 역 하나. 댓글이 넷 이상인 글은 갈아타는 역처럼 크게 표시한다.
function print_metro_station($post)
{
?>
<li class="<?php if ($post['wr_comment'] >= 4) echo 'is_hub'; ?>">
    <h3><?php if ($post['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></h3>
    <p class="who"><?php echo $post['name']; ?> · <?php echo get_theme_ago($post['wr_datetime']); ?></p>
    <?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" width="360" height="240"<?php echo get_img_loading_attr('lazy'); ?>><?php } ?>
</li>
<?php
}
