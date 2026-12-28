<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 업종 테마(site.php 가 있는 테마)의 예시 자료: 게시판, 글, 상품, 메뉴를 넣고 빼고 미리보기에 보여 준다.
// 관리자화면 > 환경설정 > 테마설정에서 쓴다. 이미 있는 게시판, 글, 상품은 건드리지 않는다.
// 글은 테마의 demo.php, 상품은 items.php, 게시판과 메뉴는 site.php 에 있다.

// 업종 테마인지
function is_theme_site($theme)
{
    return is_file(G5_PATH.'/'.G5_THEME_DIR.'/'.basename($theme).'/site.php');
}

// 넣어 둔 예시 자료의 기록. 없으면 빈 배열
// theme 테마, boards 만든 게시판, posts 게시판 => (글 번호 => 표시), items (상품코드 => 표시), cates (테마의 분류 번호 => 실제 번호), new_cates 만든 분류, menus 바꾸기 전의 메뉴, menu_mark 바꾼 메뉴의 표시
function get_theme_sample()
{
    $extra = get_config_extra();
    $sample = $extra && !empty($extra['cf_theme_sample']) ? json_decode($extra['cf_theme_sample'], true) : null;

    return is_array($sample) && !empty($sample['theme']) ? $sample : array();
}

function set_theme_sample($sample)
{
    set_config_extra(array('cf_theme_sample' => $sample ? json_encode($sample, JSON_UNESCAPED_UNICODE) : ''));
}

// 예시 자료를 넣는다. $with_sample : 글과 상품, $with_menu : 지금 메뉴를 테마의 메뉴로 바꾼다. 게시판은 언제나 만든다.
// 한 일을 글로 적은 배열을 돌려준다. 앞서 넣어 둔 예시 자료는 remove_theme_sample() 로 먼저 빼야 한다.
function add_theme_sample($theme, $with_sample=true, $with_menu=true)
{
    if (!is_theme_site($theme)) return array('업종 테마가 아닙니다.');
    if (get_config_extra() === false) return array('예시 자료를 넣지 못했습니다. 환경설정 > DB업그레이드를 먼저 실행해 주세요.');

    $path = G5_PATH.'/'.G5_THEME_DIR.'/'.basename($theme);
    $site = include $path.'/site.php';
    $sample = array('theme' => basename($theme), 'boards' => array(), 'posts' => array(), 'items' => array(), 'cates' => array(), 'new_cates' => array(), 'menus' => null, 'menu_mark' => '');
    $done = array();

    // 중간에 멈춰도 뺄 수 있게 한 단계마다 기록한다.
    foreach ($site['boards'] as $bo_table => $row) {
        $error = add_theme_site_board($bo_table, $row);
        if ($error === null) continue;
        if ($error === '') $sample['boards'][] = $bo_table;
        else $done[] = $error;
    }
    set_theme_sample($sample);
    if ($sample['boards']) $done[] = '게시판 '.count($sample['boards']).'개를 만들었습니다.';

    if ($with_sample) {
        $count = 0;
        foreach (is_file($path.'/demo.php') ? include $path.'/demo.php' : array() as $bo_table => $posts) {
            $sample['posts'][$bo_table] = add_theme_site_posts($bo_table, $posts, $path);
            $count += count($sample['posts'][$bo_table]);
            set_theme_sample($sample);
        }
        if ($count) $done[] = '예시 글 '.$count.'개를 넣었습니다.';

        if (defined('G5_USE_SHOP') && G5_USE_SHOP && is_file($path.'/items.php')) {
            add_theme_site_items($path, $sample);
            set_theme_sample($sample);
            if ($sample['items']) $done[] = '예시 상품 '.count($sample['items']).'개를 넣었습니다.';
        }
    }

    if ($with_menu) {
        $sample['menus'] = get_theme_site_menu_rows();
        set_theme_sample($sample); // 지우기 전에 지금 메뉴를 적어 둔다
        $done[] = '메뉴 '.set_theme_site_menus($site['menus']).'개를 만들었습니다.';
        $sample['menu_mark'] = get_theme_site_mark(get_theme_site_menu_rows());
        set_theme_sample($sample);
    }

    return $done;
}

// 넣어 둔 예시 자료를 뺀다. 그사이에 고친 글과 상품, 댓글이나 주문이 달린 것은 남긴다. 한 일을 글로 적은 배열을 돌려준다.
function remove_theme_sample()
{
    global $g5;

    $sample = get_theme_sample();
    if (!$sample) return array();

    $done = array();
    $count = $left = 0;
    foreach ($sample['posts'] as $bo_table => $marks) {
        $table = $g5['write_prefix'].$bo_table;
        if (!get_theme_site_board($bo_table)) continue;
        foreach ($marks as $wr_id => $mark) {
            $wr_id = (int) $wr_id;
            $row = sql_fetch(" select wr_subject, wr_content, wr_comment, wr_file from {$table} where wr_id = '{$wr_id}' and wr_is_comment = 0 ", false);
            if (!$row) continue;
            $reply = sql_fetch(" select count(*) as cnt from {$table} a, {$table} b where a.wr_id = '{$wr_id}' and b.wr_num = a.wr_num and b.wr_is_comment = 0 ");
            if ($mark !== get_theme_site_mark($row) || $reply['cnt'] > 1) {
                $left++;
                continue;
            }
            $result = sql_query(" select bf_file from {$g5['board_file_table']} where bo_table = '{$bo_table}' and wr_id = '{$wr_id}' ");
            while ($file = sql_fetch_array($result)) {
                @unlink(G5_DATA_PATH.'/file/'.$bo_table.'/'.basename($file['bf_file']));
                delete_board_thumbnail($bo_table, basename($file['bf_file']));
            }
            sql_query(" delete from {$g5['board_file_table']} where bo_table = '{$bo_table}' and wr_id = '{$wr_id}' ");
            sql_query(" delete from {$g5['board_new_table']} where bo_table = '{$bo_table}' and wr_parent = '{$wr_id}' ");
            sql_query(" delete from {$g5['board_good_table']} where bo_table = '{$bo_table}' and wr_id = '{$wr_id}' ");
            sql_query(" delete from {$g5['scrap_table']} where bo_table = '{$bo_table}' and wr_id = '{$wr_id}' ");
            sql_query(" delete from {$table} where wr_parent = '{$wr_id}' ");
            $count++;
        }
        set_theme_site_board_count($bo_table);
        delete_cache_latest($bo_table);
    }
    if ($count) $done[] = '예시 글 '.$count.'개를 뺐습니다.';

    // 만든 게시판 가운데 글이 하나도 없는 것만 지운다.
    $boards = 0;
    foreach ($sample['boards'] as $bo_table) {
        if (!get_theme_site_board($bo_table)) continue;
        $row = sql_fetch(" select count(*) as cnt from {$g5['write_prefix']}{$bo_table} ", false);
        if (!$row || $row['cnt']) continue;
        sql_query(" delete from {$g5['board_table']} where bo_table = '{$bo_table}' ");
        sql_query(" drop table {$g5['write_prefix']}{$bo_table} ", false);
        @rmdir(G5_DATA_PATH.'/file/'.$bo_table);
        $boards++;
    }
    if ($boards) $done[] = '게시판 '.$boards.'개를 지웠습니다.';

    if (defined('G5_USE_SHOP') && G5_USE_SHOP) {
        $count = 0;
        foreach ($sample['items'] as $it_id => $mark) {
            $it_id = preg_replace('/[^0-9a-z_\-]/i', '', $it_id);
            $row = sql_fetch(" select * from {$g5['g5_shop_item_table']} where it_id = '{$it_id}' ");
            if (!$row) continue;
            $is_used = $mark !== get_theme_site_item_mark($row);
            foreach (array($g5['g5_shop_cart_table'] => " and ct_status <> '쇼핑' ", $g5['g5_shop_item_use_table'] => '', $g5['g5_shop_item_qa_table'] => '') as $table => $where) {
                if ($is_used) break;
                $used = sql_fetch(" select count(*) as cnt from {$table} where it_id = '{$it_id}' {$where} ");
                $is_used = $used['cnt'] > 0;
            }
            if ($is_used) {
                $left++;
                continue;
            }
            foreach (array($row['it_img1'], $row['it_img2']) as $img) {
                if (!$img || dirname($img) !== $it_id) continue;
                @unlink(G5_DATA_PATH.'/item/'.$img);
                delete_item_thumbnail(G5_DATA_PATH.'/item/'.$it_id, basename($img));
            }
            @rmdir(G5_DATA_PATH.'/item/'.$it_id);
            foreach (array('g5_shop_cart_table', 'g5_shop_wish_table', 'g5_shop_event_item_table') as $key) sql_query(" delete from {$g5[$key]} where it_id = '{$it_id}' ");
            sql_query(" delete from {$g5['g5_shop_item_relation_table']} where it_id = '{$it_id}' or it_id2 = '{$it_id}' ");
            sql_query(" delete from {$g5['g5_shop_item_table']} where it_id = '{$it_id}' ");
            $count++;
        }
        foreach ($sample['new_cates'] as $ca_id) {
            $ca_id = preg_replace('/[^0-9a-z]/i', '', $ca_id);
            if ($ca_id === '') continue;
            $row = sql_fetch(" select count(*) as cnt from {$g5['g5_shop_item_table']} where ca_id like '{$ca_id}%' or ca_id2 like '{$ca_id}%' or ca_id3 like '{$ca_id}%' ");
            $sub = sql_fetch(" select count(*) as cnt from {$g5['g5_shop_category_table']} where ca_id like '{$ca_id}%' ");
            if (!$row['cnt'] && $sub['cnt'] < 2) sql_query(" delete from {$g5['g5_shop_category_table']} where ca_id = '{$ca_id}' ");
        }
        if ($count) $done[] = '예시 상품 '.$count.'개를 뺐습니다.';
    }

    // 메뉴는 테마가 만든 그대로일 때만 되돌린다.
    if (is_array($sample['menus'])) {
        if (!$sample['menu_mark'] || $sample['menu_mark'] === get_theme_site_mark(get_theme_site_menu_rows())) {
            sql_query(" delete from {$g5['menu_table']} ");
            foreach ($sample['menus'] as $row) add_theme_site_row($g5['menu_table'], $row);
            $done[] = '메뉴를 전에 쓰던 것으로 되돌렸습니다.';
        } else $done[] = '메뉴는 그사이에 고치셔서 그대로 두었습니다.';
    }
    if ($left) $done[] = '고치셨거나 댓글, 주문이 달린 것 '.$left.'개는 남겨 두었습니다.';

    set_theme_sample(array());

    return $done;
}

// 테마 미리보기: 이 접속에서만 보이는 임시 테이블에 예시 자료를 담는다. 실제 게시판, 글, 상품, 메뉴는 바뀌지 않는다.
// 임시 테이블을 만들 권한이 없으면 false 를 돌려주고, 그때는 사이트에 있는 자료로 보여 준다.
function preview_theme_sample($theme)
{
    global $g5;

    if (!is_theme_site($theme)) return false;

    $path = G5_PATH.'/'.G5_THEME_DIR.'/'.basename($theme);
    $site = include $path.'/site.php';
    $has_items = defined('G5_USE_SHOP') && G5_USE_SHOP && is_file($path.'/items.php');
    $tables = array('board_table', 'board_new_table', 'board_file_table', 'menu_table');
    if ($has_items) array_push($tables, 'g5_shop_item_table', 'g5_shop_category_table');
    $made = array();
    foreach ($tables as $key) {
        $row = sql_fetch(" show create table {$g5[$key]} ", false);
        $sql = isset($row['Create Table']) ? preg_replace(array('/^CREATE TABLE/', '/ AUTO_INCREMENT=\d+/'), array('CREATE TEMPORARY TABLE', ''), $row['Create Table']) : '';
        if (!$sql || !sql_query($sql, false)) {
            foreach ($made as $table) sql_query(" drop temporary table {$table} ", false);
            return false;
        }
        $made[] = $g5[$key];
    }

    // 예시 자료가 최신글 캐시에 남거나, 캐시에 있던 실제 자료가 섞이지 않게 한다.
    add_replace('get_cachemanage_instance', function() {
        return new class {
            public function get($key, $time=0) { return false; }
            public function save($key, $data, $ttl=null) { return false; }
            public function delete($key) { return false; }
        };
    });

    foreach ($site['boards'] as $bo_table => $row) add_theme_site_board($bo_table, $row, true);
    foreach (is_file($path.'/demo.php') ? include $path.'/demo.php' : array() as $bo_table => $posts) add_theme_site_posts($bo_table, $posts, $path, true);
    $sample = array('items' => array(), 'cates' => array(), 'new_cates' => array());
    if ($has_items) add_theme_site_items($path, $sample, true);
    set_theme_site_menus($site['menus']);

    return true;
}

// 고쳤는지 알아보는 표시
function get_theme_site_mark($row)
{
    return md5(json_encode(array_map('strval', array_map(function($value) { return is_array($value) ? implode('|', $value) : $value; }, $row)), JSON_UNESCAPED_UNICODE));
}

function get_theme_site_item_mark($row)
{
    $values = array();
    foreach (array('it_name', 'it_basic', 'it_explan', 'it_price', 'it_cust_price', 'it_img1', 'ca_id', 'it_1', 'it_2', 'it_3', 'it_4', 'it_5') as $key) $values[$key] = $row[$key];

    return get_theme_site_mark($values);
}

function get_theme_site_menu_rows()
{
    global $g5;

    $rows = array();
    $result = sql_query(" select * from {$g5['menu_table']} order by me_code, me_id ");
    while ($row = sql_fetch_array($result)) {
        unset($row['me_id']);
        $rows[] = $row;
    }

    return $rows;
}

// 게시판이 있는지 DB 에서 바로 본다. (get_board_db 는 앞서 읽은 값을 기억한다)
function get_theme_site_board($bo_table)
{
    global $g5;

    if (!preg_match('/^[a-z0-9_]+$/i', $bo_table)) return false;

    return (bool) sql_fetch(" select bo_table from {$g5['board_table']} where bo_table = '{$bo_table}' ");
}

function set_theme_site_board_count($bo_table)
{
    global $g5;

    $row = sql_fetch(" select sum(wr_is_comment = 0) as posts, sum(wr_is_comment = 1) as comments from {$g5['write_prefix']}{$bo_table} ");
    sql_query(" update {$g5['board_table']} set bo_count_write = '".(int) $row['posts']."', bo_count_comment = '".(int) $row['comments']."' where bo_table = '{$bo_table}' ");
}

// 한 줄을 넣는다. 기본값이 없는 칸은 비운 값으로 채워, 빠진 칸이 있으면 거절하는 DB 설정에서도 들어가게 한다.
function add_theme_site_row($table, $values)
{
    static $blanks = array();

    if (!isset($blanks[$table])) {
        $blanks[$table] = array();
        $result = sql_query(" show columns from {$table} ");
        while ($row = sql_fetch_array($result))
            if ($row['Null'] === 'NO' && $row['Default'] === null && strpos($row['Extra'], 'auto_increment') === false) $blanks[$table][$row['Field']] = preg_match('/int|decimal|float|double/i', $row['Type']) ? 0 : '';
    }
    $set = array();
    foreach ($values + $blanks[$table] as $key => $value) $set[] = "`{$key}` = '".sql_real_escape_string($value)."'";

    return sql_query(" insert into {$table} set ".implode(', ', $set));
}

// 테마의 사진을 jpg 로 바꿔 저장한다. 상품 사진은 webp 를 쓰지 못한다.
function copy_theme_site_photo($source, $target)
{
    if (is_file($target)) return true;
    $size = @getimagesize($source);
    if (!$size || !function_exists('imagecreatefromwebp') || !($image = @imagecreatefromwebp($source))) return false;

    if (!is_dir(dirname($target))) {
        @mkdir(dirname($target), G5_DIR_PERMISSION, true);
        @chmod(dirname($target), G5_DIR_PERMISSION);
    }
    $photo = imagecreatetruecolor($size[0], $size[1]);
    imagefill($photo, 0, 0, imagecolorallocate($photo, 255, 255, 255)); // 투명한 곳은 희게
    imagecopy($photo, $image, 0, 0, 0, 0, $size[0], $size[1]);
    $is_done = @imagejpeg($photo, $target, 90);
    if ($is_done) @chmod($target, G5_FILE_PERMISSION);

    return $is_done;
}

// 미리보기에서 쓰는 사진을 두는 곳. data/cache 라서 지워도 다시 만든다.
function get_theme_site_cache($path)
{
    return 'cache/theme_preview/'.basename($path);
}

// 상품과 분류를 넣고 $sample 에 적는다. 분류 번호가 이미 쓰이고 있으면 비어 있는 번호로 옮긴다.
function add_theme_site_items($path, &$sample, $is_preview=false)
{
    global $g5, $item_info;

    $demo = include $path.'/items.php';
    $site = include $path.'/site.php';
    $order = 0;
    foreach ($demo['cates'] as $ca_id => $name) {
        $ca_id = (string) $ca_id;
        $new = $ca_id;
        for ($i = 1; $i < 36 && sql_fetch(" select ca_id from {$g5['g5_shop_category_table']} where ca_id = '{$new}' "); $i++) $new = base_convert($i, 10, 36).'0';
        if (!add_theme_site_row($g5['g5_shop_category_table'], array(
            'ca_id' => $new, 'ca_name' => $name, 'ca_order' => ++$order, 'ca_skin_dir' => 'theme/basic', 'ca_skin' => 'list.10.php', 'ca_img_width' => 230, 'ca_img_height' => 230, 'ca_list_mod' => 3, 'ca_list_row' => 5,
            'ca_mobile_skin' => 'list.10.skin.php', 'ca_mobile_img_width' => 230, 'ca_mobile_img_height' => 230, 'ca_mobile_list_mod' => 9, 'ca_mobile_list_row' => 5, 'ca_use' => 1, 'ca_stock_qty' => 99999, 'ca_explan_html' => 1,
        ))) continue;
        $sample['cates'][$ca_id] = $new;
        $sample['new_cates'][] = $new;
    }

    include_once(G5_LIB_PATH.'/iteminfo.lib.php'); // 상품상세 화면도 쓰는 $item_info 가 들어 있다
    $info = serialize(array_fill_keys(array_keys($item_info['wear']['article']), '상품페이지 참고'));

    foreach (array_values($demo['items']) as $i => $item) {
        list($it_id, $ca_id, $name, $basic, $explan, $price, $imgs, $more) = $item;
        if (!isset($sample['cates'][$ca_id]) || sql_fetch(" select it_id from {$g5['g5_shop_item_table']} where it_id = '{$it_id}' ")) continue;

        if ($explan === '') $explan = $basic;
        $values = array(
            'it_id' => $it_id, 'ca_id' => $sample['cates'][$ca_id], 'it_skin' => 'theme/basic', 'it_name' => $name, 'it_seo_title' => exist_seo_title_recursive('shop', generate_seo_title($name), $g5['g5_shop_item_table'], $it_id),
            'it_basic' => $basic, 'it_explan' => '<p>'.$explan.'</p>', 'it_explan2' => strip_tags($explan), 'it_price' => $price, 'it_use' => 1, 'it_stock_qty' => 99999, 'it_order' => $i - 1000, // 먼저 있던 상품보다 앞에 놓는다
            'it_time' => G5_TIME_YMDHIS, 'it_update_time' => G5_TIME_YMDHIS, 'it_ip' => '127.0.0.1', 'it_info_gubun' => 'wear', 'it_info_value' => $info,
        );
        foreach (array_values((array) $imgs) as $no => $img) {
            $file = $is_preview ? get_theme_site_cache($path).'/'.$img.'.jpg' : 'item/'.$it_id.'/'.$img.'.jpg';
            if ($img && copy_theme_site_photo($path.'/img/'.$img.'.webp', G5_DATA_PATH.'/'.$file)) $values['it_img'.($no + 1)] = $is_preview ? '../'.$file : $it_id.'/'.$img.'.jpg';
        }
        foreach ($more as $key => $value) $values[$key] = is_array($value) ? get_theme_site_post_ids($site['home']['board'], $value) : $value;
        if (add_theme_site_row($g5['g5_shop_item_table'], $values)) $sample['items'][$it_id] = get_theme_site_item_mark($values + array_fill_keys(array('it_cust_price'), 0) + array_fill_keys(array('it_img1', 'it_1', 'it_2', 'it_3', 'it_4', 'it_5'), ''));
    }
}

// 글 제목들을 글 번호로 바꾼다. 상품을 글에 잇는 테마(bite)에서 쓴다.
function get_theme_site_post_ids($bo_table, $subjects)
{
    global $g5;

    $ids = array();
    foreach ($subjects as $subject) {
        $row = get_theme_site_board($bo_table) ? sql_fetch(" select wr_id from {$g5['write_prefix']}{$bo_table} where wr_is_comment = 0 and wr_subject = '".sql_real_escape_string($subject)."' limit 1 ") : null;
        if ($row) $ids[] = $row['wr_id'];
    }

    return implode(',', $ids);
}

// 게시판을 만든다. $row : array(이름, 종류, 분류들, 더 받는 칸들) 종류는 list(목록), gallery(사진), inquiry(비밀글로만 받는 문의)와
// 회원이 글을 쓰는 talk(목록), photo(사진). list 와 gallery 는 관리자만 쓴다. 다섯째 값에는 게시판 설정을 더 적을 수 있다.
// 만들면 빈 글, 이미 있으면 null, 만들지 못하면 까닭을 돌려준다.
function add_theme_site_board($bo_table, $row, $is_preview=false)
{
    global $g5;

    if (get_theme_site_board($bo_table)) return null;

    $group = sql_fetch(" select gr_id from {$g5['group_table']} order by gr_order, gr_id limit 1 ");
    if (!$group) return $row[0].' 게시판을 만들지 못했습니다. 게시판그룹을 먼저 만들어 주세요.';

    list($name, $kind) = $row;
    $is_open = $kind === 'talk' || $kind === 'photo';
    if ($kind === 'photo') $kind = 'gallery';
    $values = array(
        'bo_table' => $bo_table, 'gr_id' => $group['gr_id'], 'bo_subject' => $name, 'bo_device' => 'both',
        'bo_list_level' => 1, 'bo_read_level' => 1, 'bo_write_level' => $kind === 'inquiry' ? 1 : ($is_open ? 2 : 10), 'bo_reply_level' => $kind === 'inquiry' ? 10 : 2, 'bo_comment_level' => $kind === 'inquiry' ? 1 : 2,
        'bo_html_level' => 1, 'bo_link_level' => 1, 'bo_upload_level' => $kind === 'inquiry' ? 10 : 1, 'bo_download_level' => 1, 'bo_count_modify' => 1, 'bo_count_delete' => 1,
        'bo_use_secret' => $kind === 'inquiry' ? 2 : 0, 'bo_use_dhtml_editor' => $kind === 'inquiry' ? 0 : 1, 'bo_use_search' => $kind === 'inquiry' ? 0 : 1,
        'bo_use_category' => empty($row[2]) ? 0 : 1, 'bo_category_list' => empty($row[2]) ? '' : $row[2],
        'bo_table_width' => 100, 'bo_subject_len' => 60, 'bo_mobile_subject_len' => 30, 'bo_page_rows' => $kind === 'gallery' ? 12 : 15, 'bo_mobile_page_rows' => 15, 'bo_new' => 24, 'bo_hot' => 100, 'bo_image_width' => 835,
        'bo_skin' => $kind === 'gallery' ? 'gallery' : 'basic', 'bo_mobile_skin' => $kind === 'gallery' ? 'gallery' : 'basic', 'bo_include_head' => '_head.php', 'bo_include_tail' => '_tail.php',
        'bo_gallery_cols' => 3, 'bo_gallery_width' => 480, 'bo_gallery_height' => 360, 'bo_mobile_gallery_width' => 480, 'bo_mobile_gallery_height' => 360,
        'bo_upload_count' => 2, 'bo_upload_size' => 5242880, 'bo_reply_order' => 1,
    );
    if (!empty($row[4])) $values = array_merge($values, $row[4]);

    $sql = implode("\n", get_db_create_replace(file(G5_ADMIN_PATH.'/sql_write.sql')));
    $sql = preg_replace(array('/__TABLE_NAME__/', '/;/'), array($g5['write_prefix'].$bo_table, ''), $sql);
    if ($is_preview) $sql = preg_replace('/create\s+table/i', 'create temporary table', $sql);
    if (!sql_query($sql, false)) return $name.' 게시판을 만들지 못했습니다. 같은 이름의 테이블이 남아 있는지 확인해 주세요.';
    add_theme_site_row($g5['board_table'], $values);
    if ($is_preview) return '';

    @mkdir(G5_DATA_PATH.'/file/'.$bo_table, G5_DIR_PERMISSION, true);
    @chmod(G5_DATA_PATH.'/file/'.$bo_table, G5_DIR_PERMISSION);

    return '';
}

// 지금 메뉴를 지우고 site.php 의 menus 로 바꾼다. menus : array(array(이름, 주소, array(array(이름, 주소), ...)), ...)
function set_theme_site_menus($menus)
{
    global $g5, $config;

    sql_query(" delete from {$g5['menu_table']} ");
    $add = function($code, $row, $order) use ($g5, $config) {
        // 방금 만든 게시판은 get_pretty_url 이 아직 모르므로 주소를 직접 만든다.
        if (strpos($row[1], 'board:') === 0) $link = $config['cf_bbs_rewrite'] ? G5_URL.'/'.(g5_board_url_dir() ? g5_board_url_dir().'/' : '').substr($row[1], 6) : G5_BBS_URL.'/board.php?bo_table='.substr($row[1], 6);
        else if ($row[1] === 'shop') $link = G5_URL.'/shop/';
        else $link = preg_match('#^(https?:|/)#', $row[1]) ? $row[1] : get_pretty_url('content', $row[1]);
        sql_query(" insert into {$g5['menu_table']} set me_code = '{$code}', me_name = '".sql_real_escape_string($row[0])."', me_link = '".sql_real_escape_string($link)."',
                        me_target = 'self', me_order = '{$order}', me_use = '1', me_mobile_use = '1' ");
    };
    foreach ($menus as $i => $menu) {
        $add(($i + 1) * 10, $menu, $i);
        foreach (isset($menu[2]) ? $menu[2] : array() as $j => $sub) $add(($i + 1).'0'.($j + 1).'0', $sub, $j);
    }

    return count($menus);
}

// 비어 있는 게시판에 예시 글을 넣고 글 번호 => 표시 를 돌려준다. $posts : array(제목, 본문, 며칠 전, 사진 이름, 분류, 글쓴이, 더 받는 칸들, 댓글들) 위에 적은 것이 새 글이다.
// 댓글들 : array(array(글쓴이, 내용), ...)
function add_theme_site_posts($bo_table, $posts, $path, $is_preview=false)
{
    global $g5;

    if (!get_theme_site_board($bo_table)) return array();
    $table = $g5['write_prefix'].$bo_table;
    $row = sql_fetch(" select count(*) as cnt from {$table} ");
    if ($row['cnt']) return array();
    $board = sql_fetch(" select bo_use_good from {$g5['board_table']} where bo_table = '{$bo_table}' ");
    $marks = array();

    foreach (array_reverse($posts) as $post) {
        list($subject, $content, $days, $img, $category, $name, $fields, $comments) = $post + array('', '', 0, '', '', '', array(), array());
        if (!$name) $name = '관리자';
        $datetime = date('Y-m-d H:i:s', G5_SERVER_TIME - 86400 * $days - 3600 * (2 + crc32($subject) % 7));
        $content = '<p>'.str_replace("\n\n", '</p><p>&nbsp;</p><p>', $content).'</p>';
        $hit = 20 + crc32($content) % 300;
        $source = $path.'/img/'.$img.'.webp';
        // 미리보기에서는 파일을 올리지 않고 본문에 사진을 넣는다.
        if ($is_preview && $img && copy_theme_site_photo($source, G5_DATA_PATH.'/'.get_theme_site_cache($path).'/'.$img.'.jpg')) $content .= '<p><img src="'.G5_DATA_URL.'/'.get_theme_site_cache($path).'/'.$img.'.jpg" alt=""></p>';
        $num = sql_fetch(" select min(wr_num) as num from {$table} ");
        $seo = exist_seo_title_recursive('bbs', generate_seo_title($subject), $table, 0);
        sql_query(" insert into {$table} set wr_num = '".((int) $num['num'] - 1)."', wr_reply = '', wr_comment = 0, wr_comment_reply = '', ca_name = '".sql_real_escape_string($category)."', wr_option = 'html1',
                        wr_subject = '".sql_real_escape_string($subject)."', wr_content = '".sql_real_escape_string($content)."', wr_seo_title = '".sql_real_escape_string($seo)."',
                        wr_link1 = '', wr_link2 = '', wr_hit = '{$hit}', wr_good = '".(empty($board['bo_use_good']) ? 0 : 1 + crc32($subject) % 24)."', mb_id = '', wr_password = '', wr_name = '".sql_real_escape_string($name)."', wr_email = '', wr_homepage = '',
                        wr_datetime = '{$datetime}', wr_last = '{$datetime}', wr_ip = '127.0.0.1', wr_file = 0 ");
        $wr_id = sql_insert_id();
        foreach (array_values($fields) as $i => $value) sql_query(" update {$table} set wr_".($i + 1)." = '".sql_real_escape_string($value)."' where wr_id = '{$wr_id}' ");
        sql_query(" update {$table} set wr_parent = '{$wr_id}' where wr_id = '{$wr_id}' ");
        sql_query(" insert into {$g5['board_new_table']} set bo_table = '{$bo_table}', wr_id = '{$wr_id}', wr_parent = '{$wr_id}', bn_datetime = '{$datetime}', mb_id = '' ");

        foreach (array_values($comments) as $i => $comment) {
            sql_query(" insert into {$table} set wr_num = '".((int) $num['num'] - 1)."', wr_reply = '', wr_parent = '{$wr_id}', wr_is_comment = 1, wr_comment = '".($i + 1)."', wr_comment_reply = '', ca_name = '', wr_option = '', wr_subject = '', wr_seo_title = '',
                            wr_content = '".sql_real_escape_string($comment[1])."', wr_link1 = '', wr_link2 = '', mb_id = '', wr_password = '', wr_name = '".sql_real_escape_string($comment[0])."', wr_email = '', wr_homepage = '',
                            wr_datetime = '{$datetime}', wr_last = '', wr_ip = '127.0.0.1' ");
            $comment_id = sql_insert_id();
            sql_query(" insert into {$g5['board_new_table']} set bo_table = '{$bo_table}', wr_id = '{$comment_id}', wr_parent = '{$wr_id}', bn_datetime = '{$datetime}', mb_id = '' ");
        }
        if ($comments) sql_query(" update {$table} set wr_comment = '".count($comments)."' where wr_id = '{$wr_id}' ");

        $marks[$wr_id] = get_theme_site_mark(array('wr_subject' => $subject, 'wr_content' => $content, 'wr_comment' => count($comments), 'wr_file' => 0));

        if ($is_preview || !$img || !is_file($source)) continue;
        $file = md5($path.$bo_table.$wr_id.G5_SERVER_TIME).'.webp';
        if (!@copy($source, G5_DATA_PATH.'/file/'.$bo_table.'/'.$file)) continue;
        $size = getimagesize($source);
        sql_query(" insert into {$g5['board_file_table']} set bo_table = '{$bo_table}', wr_id = '{$wr_id}', bf_no = 0, bf_source = '{$img}.webp', bf_file = '{$file}', bf_download = 0, bf_content = '',
                        bf_fileurl = '', bf_thumburl = '', bf_storage = '', bf_filesize = '".filesize($source)."', bf_width = '{$size[0]}', bf_height = '{$size[1]}', bf_type = '{$size[2]}', bf_datetime = '{$datetime}' ");
        sql_query(" update {$table} set wr_file = 1 where wr_id = '{$wr_id}' ");
        $marks[$wr_id] = get_theme_site_mark(array('wr_subject' => $subject, 'wr_content' => $content, 'wr_comment' => count($comments), 'wr_file' => 1));
    }
    set_theme_site_board_count($bo_table);
    if (!$is_preview) delete_cache_latest($bo_table);

    return $marks;
}
