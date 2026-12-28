<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 업종 테마들이 함께 쓰는 함수. print_ 로 시작하는 것은 바로 출력하고, get_ 으로 시작하는 것은 값을 돌려준다.

// 업체 정보. 테마의 site.php 에 적힌 값에 관리자화면 > 환경설정 > 테마설정 > 업체 정보에서 저장한 값을 덮어쓴다.
function get_site($key='')
{
    static $site = null;

    if ($site === null) {
        $site = include G5_THEME_PATH.'/site.php';
        $file = G5_DATA_PATH.'/site/'.basename(G5_THEME_PATH).'.json';
        $saved = is_file($file) ? json_decode(file_get_contents($file), true) : null;
        if (is_array($saved)) $site = array_merge($site, array_filter($saved, function($value) { return $value !== ''; }));
    }

    return $key === '' ? $site : (isset($site[$key]) ? $site[$key] : '');
}

// site.php 에 짧게 적은 주소를 실제 주소로 바꾼다.
// about : 테마의 화면, board:notice : 게시판, shop : 쇼핑몰, tel : 전화 걸기, http 나 / 로 시작하는 것은 그대로
function get_site_url($to)
{
    if (preg_match('#^(https?:|/|\#|mailto:)#', $to)) return $to;
    if ($to === '') return G5_URL.'/';
    if ($to === 'tel') return 'tel:'.preg_replace('/[^0-9+]/', '', get_site('tel'));
    if ($to === 'shop') return G5_SHOP_URL.'/';
    if (strpos($to, 'board:') === 0) return get_pretty_url(substr($to, 6));

    return get_pretty_url('content', $to);
}

// 선으로 그린 아이콘. biz/icons 폴더에 있는 파일 이름을 적는다. (Lucide, ISC 라이선스)
function get_site_icon($name, $class='')
{
    static $icons = array();

    if (!isset($icons[$name])) {
        $file = get_theme_path('biz/icons/'.$name.'.svg');
        $svg = is_file($file) ? file_get_contents($file) : '';
        $icons[$name] = trim(preg_replace(array('#<!--.*?-->#s', '#<svg[^>]*>#s', '#\s+#'), array('', '', ' '), str_replace('</svg>', '', $svg)));
    }

    return '<svg class="s_ico '.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>';
}

// 테마의 img 폴더에 있는 사진. 이름만 적는다. 첫 화면 맨 위의 사진은 $is_first 를 켜서 먼저 불러오게 한다.
function get_site_img($name, $alt='', $class='', $is_first=false)
{
    $file = 'img/'.$name.'.webp';
    $size = @getimagesize(G5_THEME_PATH.'/'.$file);
    if (!$size) return '';

    return '<img src="'.get_versioned_asset_url(G5_THEME_URL.'/'.$file).'" alt="'.$alt.'" '.$size[3].($class ? ' class="'.$class.'"' : '').get_img_loading_attr($is_first ? 'eager' : 'lazy').'>';
}

// 메뉴의 <li> 들. 하위메뉴는 마우스를 올리거나 키보드로 옮겨 가면 펼쳐진다.
// 로고의 양옆에 나눠 놓을 때는 $from 번째부터 $count 개만 출력한다.
function print_site_menus($from=0, $count=null)
{
    global $t_menus, $is_shop_page, $use_shop;

    foreach (array_slice($t_menus, $from, $count) as $menu) {
        echo '<li><a href="'.$menu['href'].'" target="_'.$menu['target'].'"'.($menu['is_here'] ? ' aria-current="page"' : '').'>'.$menu['name'].'</a>';
        if ($menu['sub']) {
            echo '<ul>';
            foreach ($menu['sub'] as $sub)
                echo '<li><a href="'.$sub['href'].'" target="_'.$sub['target'].'"'.($sub['is_here'] ? ' aria-current="page"' : '').'>'.$sub['name'].'</a></li>';
            echo '</ul>';
        }
        echo '</li>'.PHP_EOL;
    }
    if ($use_shop && $count === null) echo '<li><a href="'.G5_SHOP_URL.'/"'.($is_shop_page ? ' aria-current="page"' : '').'>'.(get_site('shop_name') ? get_site('shop_name') : '쇼핑').'</a></li>'.PHP_EOL;
}

// 첫 화면이 아닌 화면의 윗부분: 화면 이름과 같은 묶음의 메뉴. parts/head.php 에서 부른다.
function print_site_head()
{
    global $s_here, $s_page;

    if (defined('_INDEX_') || (!$s_here && !$s_page)) return;
?>
<div class="s_top<?php if (!$s_page) echo ' is_thin'; ?>">
    <div class="t_wide">
        <?php if ($s_page) { ?>
        <h2 id="container_title"><?php echo $s_page['title']; ?></h2>
        <?php if (!empty($s_page['lead'])) { ?><p class="lead"><?php echo $s_page['lead']; ?></p><?php } ?>
        <?php } ?>
        <?php if ($s_here && count($s_here['sub']) > 1) { ?>
        <nav class="s_tabs" aria-label="<?php echo $s_here['name']; ?>">
            <ul class="t_scroll">
                <?php foreach ($s_here['sub'] as $sub) { ?>
                <li><a href="<?php echo $sub['href']; ?>" target="_<?php echo $sub['target']; ?>"<?php if ($sub['is_here']) echo ' aria-current="page"'; ?>><?php echo $sub['name']; ?></a></li>
                <?php } ?>
            </ul>
        </nav>
        <?php } ?>
    </div>
</div>
<?php
}

// 지금 문을 열었는지. array(열었는지, 보여 줄 글)
function get_site_today()
{
    $word = get_site('open_word') ? get_site('open_word') : '영업';
    $is_verb = mb_substr($word, -1, 1, 'UTF-8') === '는'; // '여는', '답하는' 처럼 뒤에 시간이 붙어야 하는 말
    if ($is_verb) $word .= ' 시간';
    $code = unpack('N', mb_convert_encoding(mb_substr($word, -1, 1, 'UTF-8'), 'UTF-32BE', 'UTF-8'));
    $has_end = $code[1] >= 0xAC00 && $code[1] <= 0xD7A3 && ($code[1] - 0xAC00) % 28 > 0; // 받침이 있으면 을, 이
    $now = date('H:i', G5_SERVER_TIME);
    $week = (int) date('w', G5_SERVER_TIME);

    foreach ((array) get_site('hours') as $row) {
        list(, $days, $open, $close) = $row;
        if (!in_array($week, $days)) continue;
        if (!$open) return array(false, '오늘은 쉬는 날입니다');
        if ($now < $open) return array(false, $is_verb ? '오늘 '.$open.'부터 '.$word.'입니다' : '오늘 '.$open.'에 '.$word.($has_end ? '을' : '를').' 시작합니다');
        if ($now >= $close) return array(false, '오늘 '.$word.($has_end ? '이' : '가').' 끝났습니다');
        $lunch = (array) get_site('lunch');
        if (count($lunch) > 1 && $now >= $lunch[0] && $now < $lunch[1]) return array(false, '점심시간입니다 · '.$lunch[1].'부터');
        return array(true, '지금 '.$word.($is_verb ? '' : ' 중').' · '.$close.'까지');
    }

    return array(false, '');
}

// 영업시간 표의 줄. 오늘에 해당하는 줄에 is_today 가 붙는다.
function print_site_hours()
{
    $week = (int) date('w', G5_SERVER_TIME);

    echo '<dl class="s_hours">';
    foreach ((array) get_site('hours') as $row)
        echo '<div'.(in_array($week, $row[1]) ? ' class="is_today"' : '').'><dt>'.$row[0].'</dt><dd>'.($row[2] ? $row[2].' – '.$row[3] : '쉽니다').'</dd></div>';
    $lunch = (array) get_site('lunch');
    if (count($lunch) > 1) echo '<div><dt>점심시간</dt><dd>'.$lunch[0].' – '.$lunch[1].'</dd></div>';
    echo '</dl>';
    if (get_site('hours_note')) echo '<p class="s_note">'.get_site('hours_note').'</p>';
}

// 게시판 하나의 새 글. 읽을 수 없는 게시판이나 비밀글의 본문과 사진은 비어 있다. 게시판이 없으면 빈 배열
function get_site_posts($bo_table, $count=5, $thumb_width=0, $thumb_height=0, $length=0)
{
    global $g5, $config;

    $board = get_board_db($bo_table, true);
    if (empty($board['bo_table']) || !g5_board_visible($board)) return array();

    $list = array();
    $can_read = g5_board_visible($board, true);
    $result = sql_query(" select wr_id, wr_subject, wr_option, wr_comment, wr_hit, wr_good, wr_name, wr_datetime, ca_name, wr_1, wr_2, wr_3, wr_4, wr_5, wr_6
                            from {$g5['write_prefix']}{$bo_table} where wr_is_comment = 0 and wr_reply = '' order by wr_num limit ".(int) $count, false);
    while ($result && $row = sql_fetch_array($result)) {
        $row['bo_table'] = $bo_table;
        $row['bo_subject'] = get_text($board['bo_subject']);
        for ($i = 1; $i <= 6; $i++) $row['wr_'.$i] = $can_read && strpos($row['wr_option'], 'secret') === false ? get_text($row['wr_'.$i]) : '';
        $row['subject'] = conv_subject($row['wr_subject'], 100, '…');
        $row['name'] = get_text(cut_str($row['wr_name'], $config['cf_cut_name']));
        $row['href'] = get_pretty_url($bo_table, $row['wr_id']);
        $row['is_secret'] = strpos($row['wr_option'], 'secret') !== false;
        $row['is_new'] = G5_SERVER_TIME - strtotime($row['wr_datetime']) < 86400 * 3;
        $row['ca_name'] = get_text($row['ca_name']);
        $row['date'] = date('Y. n. j.', strtotime($row['wr_datetime']));
        $list[] = $row;
    }

    return $thumb_width || $length ? get_recent_post_details($list, $thumb_width, $thumb_height, $length) : $list;
}

// 글에 달린 첫 댓글. 질문과 답을 나란히 보일 때 쓴다. 읽을 수 없는 게시판과 비밀글은 빈 값을 준다.
function get_site_reply($bo_table, $wr_id, $length=120)
{
    global $g5;

    $board = get_board_db($bo_table, true);
    if (empty($board['bo_table']) || !g5_board_visible($board, true)) return array();

    $post = sql_fetch(" select wr_option from {$g5['write_prefix']}{$bo_table} where wr_id = '".(int) $wr_id."' and wr_is_comment = 0 ", false);
    if (!isset($post['wr_option']) || strpos($post['wr_option'], 'secret') !== false) return array();

    $row = sql_fetch(" select wr_content, wr_name, wr_option from {$g5['write_prefix']}{$bo_table}
                        where wr_parent = '".(int) $wr_id."' and wr_is_comment = 1 and wr_option not like '%secret%' order by wr_comment, wr_comment_reply limit 1 ", false);
    if (empty($row['wr_content'])) return array();

    return array('name' => get_text($row['wr_name']), 'text' => get_text(cut_str(trim(preg_replace('/\s+/u', ' ', strip_tags($row['wr_content']))), $length)));
}

// 테마에 적힌 분류 번호를 실제 번호로 바꾼다. 예시 자료를 넣을 때 이미 쓰던 번호면 다른 번호로 옮겨 넣는다. (lib/theme_site.lib.php)
function get_site_cate($ca_id)
{
    global $config;
    static $cates = null;

    if ($cates === null) {
        $sample = empty($config['cf_theme_sample']) || defined('_THEME_PREVIEW_') ? null : json_decode($config['cf_theme_sample'], true);
        $cates = is_array($sample) && $sample['theme'] === basename(G5_THEME_PATH) ? $sample['cates'] : array();
    }
    $top = substr($ca_id, 0, 2);

    return isset($cates[$top]) ? $cates[$top].substr($ca_id, 2) : $ca_id;
}

// 첫 화면을 채울 자기 자료(빵, 책, 씨앗 등)가 아직 없을 때 대신 보이는 화면. 사이트에 있는 상품과 글을 보여 준다.
function print_site_starter()
{
    global $t_menus, $is_admin;
?>
<section class="s_starter"><div class="s_in">
    <h2><?php echo get_site('slogan'); ?></h2>
    <?php if ($t_menus) { ?><p class="go"><?php foreach (array_slice($t_menus, 0, 4) as $i => $menu) { ?><a href="<?php echo $menu['href']; ?>" target="_<?php echo $menu['target']; ?>" class="t_btn<?php if ($i) echo ' line'; ?>"><?php echo $menu['name']; ?></a><?php } ?></p><?php } ?>
    <?php if ($is_admin === 'super') { ?><p class="s_note">이 테마의 첫 화면을 채울 자료가 아직 없습니다. <a href="<?php echo G5_ADMIN_URL; ?>/theme.php">테마설정에서 예시 자료 넣기</a> (최고관리자에게만 보이는 글입니다)</p><?php } ?>
</div></section>
<?php
    print_site_section('items', array('title' => get_site('shop_name') ? get_site('shop_name') : '쇼핑', 'count' => 8, 'more' => '모두 보기'));
    $count = 0;
    foreach (get_theme_boards() as $board) {
        if ($count > 2) break;
        if (!get_site_posts($board['bo_table'], 1)) continue;
        print_site_section('posts', array('title' => get_text($board['bo_subject']), 'board' => $board['bo_table'], 'class' => $count++ % 2 ? '' : 'is_soft'));
    }
}

// 파는 상품. 첫 화면의 움직이는 장면이나 구역에서 쓴다.
// $ca_id : 분류 번호(앞자리), $type : 상품유형 번호(1 히트, 2 추천, 3 최신, 4 인기, 5 할인), $size : 정사각형 사진의 크기
function get_site_items($count=4, $ca_id='', $type=0, $size=640)
{
    global $g5;

    if (!defined('G5_USE_SHOP') || !G5_USE_SHOP) return array();

    $where = " it_use = '1' ";
    if ($ca_id) $ca_id = get_site_cate($ca_id);
    if ($ca_id) $where .= " and ca_id like '".sql_real_escape_string(preg_replace('/[^a-z0-9]/i', '', $ca_id))."%' ";
    if ($type) $where .= " and it_type".max(1, min(5, (int) $type))." = '1' ";

    $list = array();
    $result = sql_query(" select * from {$g5['g5_shop_item_table']} where {$where} order by it_order, it_id desc limit ".(int) $count, false);
    while ($result && $row = sql_fetch_array($result)) {
        $row['name'] = get_text(stripslashes($row['it_name']));
        $row['basic'] = get_text(strip_tags($row['it_basic']));
        $row['href'] = shop_item_url($row['it_id']);
        $row['photo'] = get_it_image($row['it_id'], $size, $size, false, '', '', true);
        $row['price'] = display_price(get_price($row), $row['it_tel_inq']);
        $row['cust'] = $row['it_cust_price'] > get_price($row) ? display_price($row['it_cust_price']) : '';
        $row['rate'] = get_item_sale_rate($row);
        $row['is_soldout'] = is_soldout($row['it_id'], true);
        $list[] = $row;
    }

    return $list;
}

// 상품을 바로 장바구니에 담는 단추. 고를 옵션이 있거나 팔지 않는 상품이면 상품 화면으로 간다. 동작은 biz.js
function print_site_cart_button($item, $text='담기', $class='t_btn')
{
    if ($item['is_soldout']) echo '<span class="'.$class.' is_off">품절</span>';
    else if ($item['it_option_subject'] || $item['it_supply_subject'] || $item['it_tel_inq']) echo '<a href="'.$item['href'].'" class="'.$class.'">'.($item['it_tel_inq'] ? '문의하기' : '고르기').'</a>';
    else echo '<button type="button" class="'.$class.'" data-cart="'.$item['it_id'].'" data-qty="'.max(1, (int) $item['it_buy_min_qty']).'">'.$text.'<span class="sound_only"> '.$item['name'].'</span></button>';
}

// 게시판의 글쓰기 주소
function get_site_write_url($bo_table)
{
    return short_url_clean(G5_BBS_URL.'/write.php?bo_table='.$bo_table);
}

// 구역 하나. site.php 의 pages 나 테마의 index.php 에서 array('type' => '종류', 'title' => '제목', ...) 로 적는다.
// 종류마다 biz/sections/종류.php 파일이 있고, 테마 폴더에 같은 이름의 파일을 두면 그것을 쓴다.
function print_site_section($type, $s=array())
{
    $s += array('title' => '', 'lead' => '', 'class' => '', 'id' => '', 'items' => array());
    $file = get_theme_path('biz/sections/'.$type.'.php');
    if (!is_file($file)) return;

    ob_start();
    include $file;
    $html = trim(ob_get_clean());
    if ($html === '') return;

    echo '<section class="s_sec sec_'.$type.($s['class'] ? ' '.$s['class'] : '').'"'.($s['id'] ? ' id="'.$s['id'].'"' : '').'><div class="s_in">'.PHP_EOL;
    if ($s['title'] && $type !== 'text') echo '<header class="s_h"><h2>'.$s['title'].'</h2>'.($s['lead'] ? '<p>'.$s['lead'].'</p>' : '').'</header>'.PHP_EOL;
    echo $html.PHP_EOL.'</div></section>'.PHP_EOL;
}

// 게시판마다 더 받는 칸. site.php 의 boards 넷째 값에 이름들을 적으면 여분필드 wr_1 부터 차례로 쓴다.
function get_site_fields($bo_table)
{
    $boards = get_site('boards');

    return isset($boards[$bo_table][3]) ? $boards[$bo_table][3] : array();
}

// 글쓰기의 더 받는 칸
function print_site_write_fields()
{
    global $bo_table, $write;

    $fields = get_site_fields($bo_table);
    if (!$fields) return;

    echo '<div class="write_div s_wf">';
    foreach ($fields as $i => $label) {
        $name = 'wr_'.($i + 1);
        echo '<div><label for="'.$name.'" class="bo_w_lb">'.$label.'</label><input type="text" name="'.$name.'" id="'.$name.'" value="'.(isset($write[$name]) ? get_text($write[$name]) : '').'" class="frm_input full_input" maxlength="200"></div>';
    }
    echo '</div>'.PHP_EOL;
}

// 글보기의 더 받은 칸
function print_site_view_fields()
{
    global $bo_table, $view;

    $html = '';
    foreach (get_site_fields($bo_table) as $i => $label)
        if (!empty($view['wr_'.($i + 1)])) $html .= '<div><dt>'.$label.'</dt><dd>'.get_text($view['wr_'.($i + 1)]).'</dd></div>';
    if ($html) echo '<dl class="s_vf">'.$html.'</dl>'.PHP_EOL;
}

// 사진 목록에서 제목 아래에 보여 줄 한 줄. 앞의 세 칸만 쓴다.
function get_site_list_fields($row)
{
    global $bo_table;

    $values = array();
    foreach (array_slice(get_site_fields($bo_table), 0, 3) as $i => $label)
        if (!empty($row['wr_'.($i + 1)])) $values[] = get_text($row['wr_'.($i + 1)]);

    return implode(' · ', $values);
}
