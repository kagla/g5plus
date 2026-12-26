<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 첫 화면에서 한 장씩 넘기는 글. index.php 가 쓴다. print_ 는 바로 출력하고 get_ 은 값을 돌려준다.
include_once(get_theme_path('parts/functions.php'));
include_once(get_theme_path('biz/functions.php'));
include_once(G5_LIB_PATH.'/thumbnail.lib.php');

// 넘겨 볼 글을 새 글부터 가져온다. 사진, 영상, 댓글, 파는 상품까지 들어 있다.
// $option : ca 분류, after 이 글(wr_num) 다음부터, id 이 글만, not 이 글은 빼고, count 가져올 수
function get_bite_posts($board, $option=array())
{
    global $g5, $config, $member, $is_member;

    if (empty($board['bo_table']) || !g5_board_visible($board, true)) return array();

    $option += array('ca' => '', 'after' => null, 'id' => 0, 'not' => 0, 'count' => 8);
    $bo_table = $board['bo_table'];
    $table = $g5['write_prefix'].$bo_table;
    $where = " wr_is_comment = 0 and wr_reply = '' and wr_option not like '%secret%' ";
    if ($option['id']) $where .= " and wr_id = '".(int) $option['id']."' ";
    if ($option['not']) $where .= " and wr_id <> '".(int) $option['not']."' ";
    if ($option['after'] !== null) $where .= " and wr_num > '".(int) $option['after']."' ";
    if ($option['ca'] !== '') $where .= " and ca_name = '".sql_real_escape_string($option['ca'])."' ";

    $posts = array();
    $result = sql_query(" select wr_id, wr_num, wr_subject, wr_content, wr_comment, wr_good, wr_name, wr_datetime, ca_name, wr_1, wr_2 from {$table} where {$where} order by wr_num limit ".max(1, (int) $option['count']), false);
    while ($result && $row = sql_fetch_array($result)) {
        $thumb = get_list_thumbnail($bo_table, $row['wr_id'], 960, 0);
        $posts[$row['wr_id']] = array(
            'id' => $row['wr_id'], 'num' => $row['wr_num'], 'bo_table' => $bo_table,
            'title' => conv_subject($row['wr_subject'], 60, '…'),
            'text' => get_text(cut_str(trim(preg_replace('/\s+/u', ' ', str_replace('&nbsp;', ' ', strip_tags(str_replace('</p>', ' ', $row['wr_content']))))), 160)),
            'href' => get_pretty_url($bo_table, $row['wr_id']), 'name' => get_text(cut_str($row['wr_name'], $config['cf_cut_name'])),
            'ago' => get_theme_ago($row['wr_datetime']), 'good' => (int) $row['wr_good'], 'count' => (int) $row['wr_comment'],
            'where' => array_filter(array(get_text($row['wr_1']), get_text($row['wr_2'])), 'strlen'),
            'photo' => $thumb['src'], 'alt' => $thumb['alt'], 'video' => '', 'item' => null, 'comments' => array(),
            'is_good' => false, 'is_kept' => false,
        );
    }
    if (!$posts) return array();
    $ids = implode(',', array_keys($posts));

    // 글에 올린 영상. 소리 없이 되풀이한다
    $result = sql_query(" select wr_id, bf_file from {$g5['board_file_table']} where bo_table = '{$bo_table}' and wr_id in ({$ids}) order by bf_no ", false);
    while ($result && $row = sql_fetch_array($result))
        if (!$posts[$row['wr_id']]['video'] && preg_match('/\.(mp4|m4v|webm|mov)$/i', $row['bf_file'])) $posts[$row['wr_id']]['video'] = G5_DATA_URL.'/file/'.$bo_table.'/'.$row['bf_file'];

    // 댓글
    $result = sql_query(" select wr_id, wr_parent, wr_content, wr_name, wr_option, wr_comment_reply from {$table} where wr_parent in ({$ids}) and wr_is_comment = 1 order by wr_comment, wr_comment_reply ", false);
    while ($result && $row = sql_fetch_array($result)) {
        $is_secret = strpos($row['wr_option'], 'secret') !== false;
        $posts[$row['wr_parent']]['comments'][] = array('name' => get_text(cut_str($row['wr_name'], $config['cf_cut_name'])), 'text' => $is_secret ? '비밀 댓글입니다.' : nl2br(get_text($row['wr_content'])), 'depth' => strlen($row['wr_comment_reply']));
    }

    // 내가 추천하고 저장한 것
    if ($is_member) {
        $mb_id = sql_real_escape_string($member['mb_id']);
        $result = sql_query(" select wr_id from {$g5['board_good_table']} where bo_table = '{$bo_table}' and mb_id = '{$mb_id}' and bg_flag = 'good' and wr_id in ({$ids}) ", false);
        while ($result && $row = sql_fetch_array($result)) $posts[$row['wr_id']]['is_good'] = true;
        $result = sql_query(" select wr_id from {$g5['scrap_table']} where bo_table = '{$bo_table}' and mb_id = '{$mb_id}' and wr_id in ({$ids}) ", false);
        while ($result && $row = sql_fetch_array($result)) $posts[$row['wr_id']]['is_kept'] = true;
    }

    // 상품의 여분필드 1 에 적힌 글 번호로 파는 상품을 찾는다
    if (defined('G5_USE_SHOP') && G5_USE_SHOP) {
        $like = array();
        foreach (array_keys($posts) as $id) $like[] = " concat(',', replace(it_1, ' ', ''), ',') like '%,{$id},%' ";
        $result = sql_query(" select * from {$g5['g5_shop_item_table']} where it_use = '1' and it_1 <> '' and (".implode(' or ', $like).") order by it_order, it_id ", false);
        while ($result && $row = sql_fetch_array($result)) {
            $row['name'] = get_text(stripslashes($row['it_name']));
            $row['href'] = shop_item_url($row['it_id']);
            $row['price'] = display_price(get_price($row), $row['it_tel_inq']);
            $row['photo'] = get_it_image($row['it_id'], 160, 160, false, '', '', true);
            $row['is_soldout'] = is_soldout($row['it_id'], true);
            foreach (explode(',', str_replace(' ', '', $row['it_1'])) as $id) if (isset($posts[$id]) && !$posts[$id]['item']) $posts[$id]['item'] = $row;
        }
    }

    return array_values($posts);
}

// 댓글의 <li> 들
function print_bite_comments($post)
{
    foreach ($post['comments'] as $comment)
        echo '<li'.($comment['depth'] ? ' class="is_reply"' : '').'><b>'.$comment['name'].'</b><p>'.$comment['text'].'</p></li>';
    if (!$post['comments']) echo '<li class="is_empty">아직 댓글이 없습니다.</li>';
}

// 한 장. $is_first : 처음 보이는 장이라 사진을 먼저 불러온다
function print_bite_slide($board, $post, $is_first=false)
{
    global $member, $is_member;

    $can_write = $is_member && $member['mb_level'] >= $board['bo_comment_level'];
    $login = G5_BBS_URL.'/login.php?url='.urlencode(G5_URL.'/?b='.$post['id']);
    $peek = $post['comments'] ? $post['comments'][0] : null;
?>
<article class="bt" id="b<?php echo $post['id']; ?>" data-id="<?php echo $post['id']; ?>" data-num="<?php echo $post['num']; ?>" data-name="<?php echo $post['title']; ?>" data-login="<?php echo $login; ?>" aria-label="<?php echo $post['title']; ?>">
    <div class="fig<?php if (!$post['photo'] && !$post['video']) echo ' is_text'; ?>">
        <?php if ($post['video']) { ?>
        <video src="<?php echo $post['video']; ?>"<?php if ($post['photo']) echo ' poster="'.$post['photo'].'"'; ?> muted loop playsinline preload="none" aria-label="<?php echo $post['title']; ?> 영상"></video>
        <?php } else if ($post['photo']) { ?>
        <img src="<?php echo $post['photo']; ?>" alt="<?php echo $post['alt'] ? $post['alt'] : $post['title']; ?>"<?php echo $is_first ? ' fetchpriority="high"' : ' loading="lazy"'; ?> draggable="false">
        <?php } else { ?><p><?php echo $post['text']; ?></p><?php } ?>
    </div>
    <div class="txt">
        <h2><a href="<?php echo $post['href']; ?>"><?php echo $post['title']; ?></a></h2>
        <?php if ($post['where']) { ?><p class="at"><?php foreach ($post['where'] as $text) echo '<span>'.$text.'</span>'; ?></p><?php } ?>
        <?php if ($post['photo'] || $post['video']) { ?><p class="say"><?php echo $post['text']; ?></p><?php } ?>
        <p class="who"><span><?php echo $post['name']; ?></span> <?php echo $post['ago']; ?></p>
        <?php if ($post['item']) { ?>
        <div class="buy">
            <a href="<?php echo $post['item']['href']; ?>"><?php echo $post['item']['photo']; ?><span><?php echo $post['item']['name']; ?><em><?php echo $post['item']['price']; ?></em></span></a>
            <?php print_site_cart_button($post['item'], '담기', 'add'); ?>
        </div>
        <?php } ?>
        <div class="act">
            <?php if ($board['bo_use_good']) { ?><button type="button" class="good" aria-pressed="<?php echo $post['is_good'] ? 'true' : 'false'; ?>"><?php echo get_site_icon('thumbs-up'); ?>추천 <b><?php echo number_format($post['good']); ?></b></button><?php } ?>
            <button type="button" class="open" aria-expanded="false" aria-controls="t<?php echo $post['id']; ?>"><?php echo get_site_icon('message-circle'); ?>댓글 <b><?php echo number_format($post['count']); ?></b></button>
            <button type="button" class="keep" aria-pressed="<?php echo $post['is_kept'] ? 'true' : 'false'; ?>"><?php echo get_site_icon('bookmark'); ?>저장</button>
        </div>
        <?php if ($peek) { ?><button type="button" class="peek"><b><?php echo $peek['name']; ?></b> <?php echo strip_tags($peek['text']); ?></button><?php } ?>
        <section class="talk" id="t<?php echo $post['id']; ?>" aria-label="댓글">
            <header><h3>댓글 <b><?php echo number_format($post['count']); ?></b></h3><button type="button" class="shut"><i class="fa fa-times" aria-hidden="true"></i><span class="sound_only">댓글 닫기</span></button></header>
            <ul tabindex="0"><?php print_bite_comments($post); ?></ul>
            <?php if ($can_write) { ?>
            <form action="<?php echo G5_BBS_URL; ?>/write_comment_update.php" method="post">
                <input type="hidden" name="w" value="c"><input type="hidden" name="bo_table" value="<?php echo $post['bo_table']; ?>"><input type="hidden" name="wr_id" value="<?php echo $post['id']; ?>">
                <label class="sound_only" for="c<?php echo $post['id']; ?>">댓글</label>
                <input type="text" name="wr_content" id="c<?php echo $post['id']; ?>" maxlength="500" required autocomplete="off" placeholder="먹어 본 이야기를 남겨 주세요"><button type="submit">남기기</button>
            </form>
            <?php } else { ?><a href="<?php echo $is_member ? $post['href'] : $login; ?>" class="in"><?php echo $is_member ? '글에서 댓글 보기' : '로그인하고 댓글 남기기'; ?></a><?php } ?>
        </section>
    </div>
</article>
<?php
}
