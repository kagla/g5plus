<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 첫 화면의 벽. 쇼핑몰 상품(물건)과 게시판 글(쪽지)을 섞어 붙인다. index.php 가 쓴다. print_ 는 바로 출력하고 get_ 은 값을 돌려준다.
// 물건의 열쇠는 i상품코드, 쪽지의 열쇠는 s글번호. 쪽지의 여분필드 1 에 적힌 상품 이름으로 둘을 잇는다.
include_once(get_theme_path('parts/functions.php'));
include_once(get_theme_path('biz/functions.php'));
include_once(G5_LIB_PATH.'/thumbnail.lib.php');

// 물건. $where 는 이 파일에서만 만든 조건
function get_wall_items($where, $limit)
{
    global $g5;

    $items = array();
    if (!defined('G5_USE_SHOP') || !G5_USE_SHOP) return $items;
    $result = sql_query(" select * from {$g5['g5_shop_item_table']} where it_use = '1' and {$where} order by it_order, it_id desc limit {$limit} ", false);
    while ($result && $row = sql_fetch_array($result)) {
        $row['name'] = get_text(stripslashes($row['it_name']));
        $row['href'] = shop_item_url($row['it_id']);
        $row['price'] = display_price(get_price($row), $row['it_tel_inq']);
        $row['is_soldout'] = is_soldout($row['it_id'], true);
        $items['i'.$row['it_id']] = $row;
    }
    return $items;
}

// 쪽지. 비밀글은 붙이지 않는다
function get_wall_posts($board, $where, $limit)
{
    global $g5, $config;

    $posts = $names = array();
    if (empty($board['bo_table']) || !g5_board_visible($board, true)) return $posts;
    $table = $g5['write_prefix'].$board['bo_table'];
    $cates = array_map('trim', explode('|', $board['bo_category_list']));
    $result = sql_query(" select * from {$table} where wr_is_comment = 0 and wr_reply = '' and wr_option not like '%secret%' and {$where} order by wr_num limit {$limit} ", false);
    while ($result && $row = sql_fetch_array($result)) {
        $thumb = get_list_thumbnail($board['bo_table'], $row['wr_id'], 600, 0);
        $size = $thumb['src'] ? @getimagesize(str_replace(G5_DATA_URL, G5_DATA_PATH, $thumb['src'])) : false;
        $text = $row['wr_content']; // 편집기로 쓴 글만 태그를 걷어 낸다. 그냥 쓴 글의 < > 는 적은 그대로 보인다
        if (strpos($row['wr_option'], 'html') !== false) $text = html_entity_decode(strip_tags(str_replace(array('</p>', '<br>', '<br />'), "\n", $text)), ENT_QUOTES, 'UTF-8');
        $text = trim(preg_replace(array('/[ \t\r\x{00A0}]+/u', '/\s*\n\s*/u'), array(' ', "\n"), $text));
        if ($text === '') $text = $row['wr_subject'];
        $color = array_search($row['ca_name'], $cates, true);
        $posts['s'.$row['wr_id']] = array(
            'id' => $row['wr_id'], 'num' => $row['wr_num'], 'color' => $color === false ? count($cates) : $color, 'cate' => get_text($row['ca_name']),
            'title' => conv_subject($row['wr_subject'], 60, '…'), 'text' => get_text($text), 'short' => get_text(cut_str(str_replace("\n", ' ', $text), 84)),
            'href' => get_pretty_url($board['bo_table'], $row['wr_id']), 'name' => get_text(cut_str($row['wr_name'], $config['cf_cut_name'])),
            'ago' => get_theme_ago($row['wr_datetime']), 'good' => (int) $row['wr_good'], 'count' => (int) $row['wr_comment'],
            'photo' => $size ? array($thumb['src'], $size[0], $size[1]) : null, 'thing' => trim($row['wr_1']), 'item' => null,
        );
        if (trim($row['wr_1']) !== '') $names[trim($row['wr_1'])] = "'".sql_real_escape_string(trim($row['wr_1']))."'";
    }
    if ($names) {
        $items = array();
        foreach (get_wall_items(' it_name in ('.implode(',', $names).') ', 200) as $key => $item) $items[stripslashes($item['it_name'])] = $key;
        foreach ($posts as $key => $post) if (isset($items[$post['thing']])) $posts[$key]['item'] = $items[$post['thing']];
    }
    return $posts;
}

// 벽에 붙이는 차례. 새 쪽지, 그 쪽지의 물건, 다른 물건을 번갈아 놓는다. 앞에 있을수록 벽 가운데에 붙는다
function get_wall_order($posts, $items)
{
    $order = array();
    foreach ($posts as $key => $post) {
        $order[$key] = 1;
        if ($post['item'] && isset($items[$post['item']])) $order[$post['item']] = 1;
        $left = array_diff_key($items, $order);
        $wait = count(array_diff_key($posts, $order)) + 1;
        foreach (array_slice(array_keys($left), 0, (int) round(count($left) / $wait / 2)) as $one) $order[$one] = 1;
    }
    return array_keys($order + array_fill_keys(array_keys($items), 1));
}

function print_wall_tile($key, $posts, $items)
{
    if (isset($posts[$key])) {
        $post = $posts[$key];
        echo '<a href="'.$post['href'].'" class="t is_say c'.$post['color'].'" data-key="'.$key.'"'.($post['item'] ? ' data-of="'.$post['item'].'"' : '').' data-num="'.$post['num'].'" draggable="false">';
        if ($post['photo']) echo '<img src="'.$post['photo'][0].'" width="'.$post['photo'][1].'" height="'.$post['photo'][2].'" alt="" draggable="false">';
        echo '<span class="p">'.$post['short'].'</span><i>'.$post['name'].'</i></a>';
        return;
    }
    $item = $items[$key];
    echo '<a href="'.$item['href'].'" class="t is_item'.($item['is_soldout'] ? ' is_out' : '').'" data-key="'.$key.'" draggable="false">';
    echo str_replace('<img ', '<img draggable="false" ', get_it_image($item['it_id'], 640, 0, false, '', '', false));
    echo '<b>'.$item['name'].'</b><i>'.($item['is_soldout'] ? '품절' : $item['price']).'</i></a>';
}

// 물건 한 줄. 쪽지를 열었을 때 그 물건을 보여 준다
function print_wall_thing($key, $item)
{
    echo '<div class="thing"><a href="'.$item['href'].'" data-open="'.$key.'">'.get_it_image($item['it_id'], 160, 160, false, '', '', true).'<span>'.$item['name'].'<em>'.$item['price'].'</em></span></a>';
    print_site_cart_button($item, '담기', 'add');
    echo '</div>';
}

// 누르면 열리는 칸의 내용
function print_wall_open($board, $key)
{
    global $member, $is_member, $g5;

    $home = get_site('home');
    $id = substr($key, 1);
    $close = '<button type="button" class="shut">'.get_site_icon('x').'<span class="sound_only">닫기</span></button>';

    if ($key[0] === 'i') {
        $items = get_wall_items(" it_id = '".sql_real_escape_string($id)."' ", 1);
        if (!$items) return;
        $item = $items[$key];
        $posts = get_wall_posts($board, " wr_1 = '".sql_real_escape_string(stripslashes($item['it_name']))."' ", 30);
        ?>
        <header><h2 tabindex="-1"><?php echo $item['name']; ?></h2><?php echo $close; ?></header>
        <a href="<?php echo $item['href']; ?>" class="pic"><?php echo get_it_image($item['it_id'], 900, 0, false, '', $item['name'], false); ?></a>
        <p class="price"><?php echo $item['price']; ?></p>
        <p class="basic"><?php echo get_text($item['it_basic']); ?></p>
        <div class="buy"><?php print_site_cart_button($item, '장바구니에 담기', 'add'); ?><a href="<?php echo $item['href']; ?>" class="more">자세히 보기</a></div>
        <h3><?php echo $home['said']; ?> <b><?php echo count($posts); ?></b></h3>
        <ul class="said">
            <?php foreach ($posts as $one => $post) { ?><li class="c<?php echo $post['color']; ?>"><a href="<?php echo $post['href']; ?>" data-open="<?php echo $one; ?>"><?php echo $post['short']; ?><i><?php echo $post['name']; ?></i></a></li><?php } ?>
            <li class="is_new"><button type="button" class="stick" data-thing="<?php echo $item['name']; ?>"><?php echo get_site_icon('plus'); ?>나도 써 봤어요</button></li>
        </ul>
        <?php
        return;
    }

    $posts = get_wall_posts($board, " wr_id = '".(int) $id."' ", 1);
    if (!$posts) return;
    $post = $posts[$key];
    $table = $g5['write_prefix'].$board['bo_table'];
    $is_good = $is_member && sql_fetch(" select bg_id from {$g5['board_good_table']} where bo_table = '{$board['bo_table']}' and wr_id = '{$post['id']}' and mb_id = '".sql_real_escape_string($member['mb_id'])."' and bg_flag = 'good' ");
    $login = G5_BBS_URL.'/login.php?url='.urlencode(G5_URL.'/?o='.$key);
    ?>
    <header class="c<?php echo $post['color']; ?>"><h2 tabindex="-1"><?php echo $post['cate'] !== '' ? $post['cate'] : $post['title']; ?></h2><?php echo $close; ?></header>
    <?php if ($post['photo']) { ?><a href="<?php echo $post['href']; ?>" class="pic"><img src="<?php echo $post['photo'][0]; ?>" width="<?php echo $post['photo'][1]; ?>" height="<?php echo $post['photo'][2]; ?>" alt="<?php echo $post['title']; ?>"></a><?php } ?>
    <p class="full"><?php echo $post['text']; ?></p>
    <p class="who"><span><?php echo $post['name']; ?></span> <?php echo $post['ago']; ?></p>
    <?php if ($post['item']) { $items = get_wall_items(" it_id = '".sql_real_escape_string(substr($post['item'], 1))."' ", 1); if ($items) print_wall_thing($post['item'], $items[$post['item']]); } ?>
    <div class="act">
        <?php if ($board['bo_use_good']) { ?><button type="button" class="good" data-href="<?php echo $post['href']; ?>" data-login="<?php echo $login; ?>" aria-pressed="<?php echo $is_good ? 'true' : 'false'; ?>"><?php echo get_site_icon('thumbs-up'); ?>추천 <b><?php echo number_format($post['good']); ?></b></button><?php } ?>
        <a href="<?php echo $post['href']; ?>">글로 보기</a>
    </div>
    <h3>댓글 <b><?php echo number_format($post['count']); ?></b></h3>
    <ul class="talk">
        <?php
        $result = sql_query(" select wr_content, wr_name, wr_option, wr_comment_reply from {$table} where wr_parent = '{$post['id']}' and wr_is_comment = 1 order by wr_comment, wr_comment_reply ", false);
        while ($result && $row = sql_fetch_array($result)) echo '<li'.($row['wr_comment_reply'] !== '' ? ' class="is_reply"' : '').'><b>'.get_text($row['wr_name']).'</b><p>'.(strpos($row['wr_option'], 'secret') !== false ? '비밀 댓글입니다.' : nl2br(get_text($row['wr_content']))).'</p></li>';
        ?>
    </ul>
    <?php if ($is_member && $member['mb_level'] >= $board['bo_comment_level']) { ?>
    <form class="say" action="<?php echo G5_BBS_URL; ?>/write_comment_update.php" method="post">
        <input type="hidden" name="w" value="c"><input type="hidden" name="bo_table" value="<?php echo $board['bo_table']; ?>"><input type="hidden" name="wr_id" value="<?php echo $post['id']; ?>">
        <label class="sound_only" for="wall_say">댓글</label><input type="text" name="wr_content" id="wall_say" maxlength="500" required autocomplete="off" placeholder="한마디 보태기"><button type="submit">남기기</button>
    </form>
    <?php } else if (!$is_member) { ?><a href="<?php echo $login; ?>" class="in">로그인하고 댓글 남기기</a><?php } ?>
    <?php
}
