<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 테마들이 함께 쓰는 함수. print_ 로 시작하는 것은 바로 출력하고, get_ 으로 시작하는 것은 값을 돌려준다.

// #hd 의 앞부분: 화면 제목, 본문 바로가기, 팝업레이어. 테마의 top.php 에서 #hd 바로 안에 부른다.
function print_theme_hd_start()
{
    global $g5;

    echo '<h1 id="hd_h1">'.$g5['title'].'</h1>'.PHP_EOL;
    echo '<div id="skip_to_container"><a href="#container">본문 바로가기</a></div>'.PHP_EOL;
    if (defined('_INDEX_')) include G5_BBS_PATH.'/newwin.inc.php'; // 팝업레이어
}

// 검색칸. 쇼핑몰 화면에서는 상품을, 나머지 화면에서는 글을 찾는다.
function print_theme_search($placeholder='')
{
    global $q;

    if (defined('_SHOP_')) {
        $form = array('name="frmsearch1" action="'.G5_SHOP_URL.'/search.php"', '', 'q', stripslashes(get_text(get_search_string($q))), '상품 검색');
    } else {
        $form = array('name="fsearchbox" method="get" action="'.G5_BBS_URL.'/search.php"', '<input type="hidden" name="sfl" value="wr_subject||wr_content"><input type="hidden" name="sop" value="and">', 'stx', '', '글 검색');
    }
?>
<form id="t_sch" role="search" <?php echo $form[0]; ?>>
    <?php echo $form[1]; ?>
    <label for="sch_stx" class="sound_only"><?php echo $form[4]; ?>어 필수</label>
    <input type="search" name="<?php echo $form[2]; ?>" value="<?php echo $form[3]; ?>" id="sch_stx" required minlength="2" maxlength="20" placeholder="<?php echo $placeholder ? $placeholder : $form[4]; ?>" autocomplete="off">
    <button type="submit"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">검색</span></button>
</form>
<?php
}

// 게시판 메뉴의 <li> 들. $is_sub : 하위메뉴도 넣는다.
function print_theme_menus($is_sub=true)
{
    global $t_menus;

    foreach ($t_menus as $menu) {
        echo '<li class="'.$menu['class'].'"><a href="'.$menu['href'].'" target="_'.$menu['target'].'"'.($menu['is_here'] ? ' aria-current="page"' : '').'>'.$menu['name'].'</a>';
        if ($is_sub && $menu['sub']) {
            echo '<ul>';
            foreach ($menu['sub'] as $sub)
                echo '<li class="'.$sub['class'].'"><a href="'.$sub['href'].'" target="_'.$sub['target'].'">'.$sub['name'].'</a></li>';
            echo '</ul>';
        }
        echo '</li>'.PHP_EOL;
    }
}

// 상품 분류의 <li> 들. $is_sub : 하위분류도 넣는다.
function print_theme_cates($is_sub=true)
{
    global $t_cates, $t_here_ca;

    foreach ($t_cates as $cate) {
        $is_here = $t_here_ca !== '' && strpos($t_here_ca, $cate['text']['ca_id']) === 0;
        echo '<li><a href="'.$cate['text']['url'].'"'.($is_here ? ' aria-current="page"' : '').'>'.get_text($cate['text']['ca_name']).'</a>';
        if ($is_sub && count($cate) > 1) {
            echo '<ul>';
            foreach ($cate as $key => $sub) {
                if ($key !== 'text' && !empty($sub['text'])) echo '<li><a href="'.$sub['text']['url'].'">'.get_text($sub['text']['ca_name']).'</a></li>';
            }
            echo '</ul>';
        }
        echo '</li>'.PHP_EOL;
    }
}

// 로그인(내 정보), 다크모드 단추, 장바구니
function print_theme_tools()
{
    global $is_member, $urlencode;

    $use_shop = defined('G5_USE_SHOP') && G5_USE_SHOP;
    $user = $is_member
        ? array($use_shop ? G5_SHOP_URL.'/mypage.php' : G5_BBS_URL.'/member_confirm.php?url='.G5_BBS_URL.'/register_form.php', '내 정보', 'fa-user')
        : array(G5_BBS_URL.'/login.php?url='.$urlencode, '로그인', 'fa-user-o');
    echo '<a href="'.$user[0].'" class="hd_icon hd_me" title="'.$user[1].'"><i class="fa '.$user[2].'" aria-hidden="true"></i><span class="sound_only">'.$user[1].'</span></a>'.PHP_EOL;
    echo '<button type="button" id="btn_color_mode" class="hd_icon" title="다크모드로 보기"><i class="fa fa-moon-o" aria-hidden="true"></i><i class="fa fa-sun-o" aria-hidden="true"></i></button>'.PHP_EOL;

    if (!$use_shop) return;
    $count = get_boxcart_datas_count();
    echo '<a href="'.G5_SHOP_URL.'/cart.php" class="hd_icon hd_cart" title="장바구니"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span class="sound_only">장바구니</span>'.($count ? '<span class="count">'.$count.'</span>' : '').'</a>'.PHP_EOL;
}

// 전체 메뉴(parts/allmenu.php)를 여는 단추
function print_theme_menu_button($text='전체 메뉴')
{
    echo '<button type="button" class="t_open hd_icon" aria-expanded="false" aria-controls="t_all" title="전체 메뉴"><i class="fa fa-bars" aria-hidden="true"></i><span>'.$text.'</span></button>'.PHP_EOL;
}

// 얼굴 사진. 올린 사진이 없으면 이름의 첫 글자를 보여 준다. 글자 바탕색은 이름마다 여섯 가지 가운데 하나로 정해진다.
function get_theme_avatar($mb_id, $name, $size=40)
{
    $img = get_member_profile_img($mb_id, $size, $size, '');
    if (strpos($img, 'no_profile') === false) return '<span class="t_av">'.$img.'</span>';

    $name = trim(strip_tags($name));
    return '<span class="t_av '.get_theme_tone($name).'" aria-hidden="true">'.mb_substr($name, 0, 1, 'UTF-8').'</span>';
}

// 글자마다 늘 같은 색을 고른다. 메뉴에 있는 이름은 메뉴 순서대로 색을 나눠서 이웃한 게시판끼리 겹치지 않게 한다. c1 ~ c6 은 css/parts.css 에 있다.
function get_theme_tone($text)
{
    global $t_menus;
    static $tones = null;

    if ($tones === null) {
        $tones = array();
        foreach (array_values((array) $t_menus) as $i => $menu)
            $tones += array(strip_tags($menu['name']) => 'c'.($i % 6 + 1));
    }
    if (isset($tones[$text])) return $tones[$text];

    return 'c'.(hexdec(substr(md5($text), -6)) % 6 + 1);
}

// 얼마 전에 쓴 글인지
function get_theme_ago($datetime)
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

// 글 제목 뒤에 붙는 댓글 수와 새글 표시
function get_theme_marks($post)
{
    $html = '';
    if ($post['wr_comment']) $html .= ' <a href="'.$post['href'].'#bo_vc" class="cnt_cmt"><span class="sound_only">댓글 </span>('.number_format($post['wr_comment']).')</a>';
    if (!empty($post['is_new'])) $html .= ($html ? '&nbsp;' : ' ').'<span class="new_icon">NEW<span class="sound_only">새글</span></span>';

    return $html;
}

// 최근 글을 많이 본 순서로. 비밀글은 뺀다.
function get_theme_popular_posts($count)
{
    $list = array_filter(get_recent_posts(), function($post) { return !$post['is_secret']; });

    return array_slice(sort_recent_posts($list, 'wr_hit'), 0, $count);
}

// 볼 수 있는 게시판들. 아이디를 키로, 그룹 이름과 글 수, 댓글 수를 담는다.
function get_theme_boards()
{
    global $g5;

    $boards = array();
    $sql = " select a.bo_table, a.bo_subject, a.bo_count_write, a.bo_count_comment, a.gr_id, b.gr_subject
                from {$g5['board_table']} a left join {$g5['group_table']} b on (a.gr_id = b.gr_id)
                where a.bo_table in (".g5_visible_board_ids().")
                order by b.gr_order, a.gr_id, a.bo_order, a.bo_table ";
    $result = sql_query($sql);
    while ($row = sql_fetch_array($result)) {
        $row['bo_subject'] = get_text($row['bo_subject']);
        $row['gr_subject'] = get_text($row['gr_subject']);
        $row['href'] = get_pretty_url($row['bo_table']);
        $boards[$row['bo_table']] = $row;
    }

    return $boards;
}

// 최근 글을 게시판마다 나눈다. 글이 없는 게시판은 빠진다.
function get_theme_posts_by_board($count)
{
    $boards = array();
    foreach (get_recent_posts() as $post) {
        if (!isset($boards[$post['bo_table']]) || count($boards[$post['bo_table']]) < $count) $boards[$post['bo_table']][] = $post;
    }

    return $boards;
}

/* 상품유형(1 히트, 2 추천, 3 최신, 4 인기, 5 할인)의 상품 목록 html. 쇼핑몰설정에서 껐거나 상품이 없으면 빈 값을 돌려준다.
   $size : 사진 크기, $file : 모양 파일(shop 폴더) */
function get_theme_items($type, $count, $size=290, $file='main.10.php')
{
    global $default;

    if (!defined('G5_USE_SHOP') || !G5_USE_SHOP || !$default['de_type'.$type.'_list_use']) return '';

    $list = new item_list();
    $list->set_type($type);
    if ($type == 4) $list->set_order_by('it_sum_qty desc, it_order, it_id desc'); // 많이 팔린 순서
    $list->set_list_skin(get_theme_path('shop/'.$file));
    $list->set_list_mod($count);
    $list->set_list_row(1);
    $list->set_img_size($size, $size);
    $list->set_view('it_name', true);
    $list->set_view('it_cust_price', true);
    $list->set_view('it_price', true);
    foreach (array('it_id', 'it_basic', 'it_icon', 'sns', 'star', 'wish') as $name) $list->set_view($name, false);
    $html = $list->run();

    return strpos($html, '<li') === false ? '' : $html;
}

// 상품유형의 이름. 첫 화면에 보여 줄 순서대로
function get_theme_item_types()
{
    return array(5=>'할인상품', 4=>'인기상품', 3=>'최신상품', 1=>'히트상품', 2=>'추천상품');
}

/* 게시판 목록($list)을 공지와 글로 나누고 화면에 쓸 값을 더한다. board/list.php 에서 쓴다.
   더하는 값 : check(관리자 선택칸), is_secret, is_new, is_now, depth(답변 깊이), date, bo_name, bo_href(분류), excerpt(본문 앞부분), thumb(사진)
   비밀글과 읽을 수 없는 게시판의 글은 본문과 사진을 비워 둔다. $thumb_width 가 0 이면 사진을 찾지 않는다. */
function get_theme_list_posts($list, $thumb_width=0, $thumb_height=0, $length=120)
{
    global $bo_table, $wr_id, $board, $member, $is_checkbox, $is_category, $is_good;

    $can_read = $member['mb_level'] >= $board['bo_read_level'];
    $photo_posts = $thumb_width ? get_photo_posts($bo_table, $list) : array();
    $notices = $posts = array();
    if ($thumb_width) include_once(G5_LIB_PATH.'/thumbnail.lib.php');

    foreach ($list as $i => $row) {
        $row['check'] = $is_checkbox ? '<span class="chk_box"><input type="checkbox" name="chk_wr_id[]" value="'.$row['wr_id'].'" id="chk_wr_id_'.$i.'" class="selec_chk"><label for="chk_wr_id_'.$i.'"><span></span><b class="sound_only">'.$row['subject'].'</b></label></span>' : '';

        if ($row['is_notice']) {
            $notices[] = $row;
            continue;
        }

        $row['is_secret'] = strpos($row['wr_option'], 'secret') !== false;
        $row['is_new'] = $row['icon_new'] ? true : false;
        $row['is_now'] = $wr_id && $wr_id == $row['wr_id'];
        $row['depth'] = strlen($row['wr_reply']);
        $row['date'] = $row['datetime2'];
        $row['bo_name'] = $is_category ? $row['ca_name'] : '';
        $row['bo_href'] = $is_category ? $row['ca_name_href'] : '';
        $row['excerpt'] = $row['thumb'] = '';
        if (!$is_good) unset($row['wr_good']);

        if (!$row['is_secret'] && $can_read) {
            if ($length) $row['excerpt'] = get_post_excerpt($row['wr_content'], $length);
            if (isset($photo_posts[$row['wr_id']])) {
                $thumb = get_list_thumbnail($bo_table, $row['wr_id'], $thumb_width, $thumb_height, false, true);
                $row['thumb'] = $thumb['src'];
            }
        }
        $posts[] = $row;
    }

    return array($notices, $posts);
}

// 쇼핑몰 첫 화면의 상품유형별 진열. 유형마다 제목과 상품 목록을 담은 <section> 을 출력한다.
function print_theme_item_sections($count, $size=290, $skip=array())
{
    foreach (get_theme_item_types() as $type => $name) {
        if (in_array($type, $skip) || !($html = get_theme_items($type, $count, $size))) continue;
        echo '<section id="idx_type'.$type.'" class="t_items">'.PHP_EOL;
        echo '<h2 class="bx_tit">'.$name.' <a href="'.shop_type_url($type).'">더보기</a></h2>'.PHP_EOL;
        echo $html;
        echo '</section>'.PHP_EOL;
    }
}

// 쇼핑몰 화면의 작은 링크. 오늘 본 상품과 위시리스트는 shop/quick.php 의 칸을 연다.
function print_theme_shop_links()
{
    echo '<li><a href="'.G5_SHOP_URL.'/orderinquiry.php">주문내역</a></li>'.PHP_EOL;
    echo '<li><button type="button" class="btn_quick" data-quick="2">오늘 본 상품</button></li>'.PHP_EOL;
    echo '<li><button type="button" class="btn_quick" data-quick="4">위시리스트</button></li>'.PHP_EOL;
}
