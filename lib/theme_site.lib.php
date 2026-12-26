<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 업종 테마(site.php 가 있는 테마)의 기본 자료 넣기: 게시판, 메뉴, 예문 글을 만든다.
// 관리자화면 > 환경설정 > 테마설정에서 부른다. 이미 있는 게시판과 글은 건드리지 않는다.

// $theme : 테마 폴더 이름, $replace_menu : 지금 메뉴를 지우고 테마의 메뉴로 바꾼다, $with_posts : 빈 게시판에 예문 글을 넣는다
// 한 일을 글로 적은 배열을 돌려준다.
function setup_theme_site($theme, $replace_menu, $with_posts)
{
    $path = G5_PATH.'/'.G5_THEME_DIR.'/'.basename($theme);
    if (!is_file($path.'/site.php')) return array('업종 테마가 아닙니다.');

    $site = include $path.'/site.php';
    $done = array();

    foreach ($site['boards'] as $bo_table => $row) {
        $message = add_theme_site_board($bo_table, $row);
        if ($message) $done[] = $message;
    }

    if ($replace_menu) $done[] = '메뉴 '.set_theme_site_menus($site['menus']).'개를 만들었습니다.';

    $demo = $with_posts && is_file($path.'/demo.php') ? include $path.'/demo.php' : array();
    foreach ($demo as $bo_table => $posts) {
        $count = add_theme_site_posts($bo_table, $posts, $path);
        if ($count) $done[] = $site['boards'][$bo_table][0].' 게시판에 예문 글 '.$count.'개를 넣었습니다.';
    }

    return $done;
}

// 게시판을 만든다. $row : array(이름, 종류, 분류들, 더 받는 칸들) 종류는 list(목록), gallery(사진), inquiry(비밀글로만 받는 문의)와
// 회원이 글을 쓰는 talk(목록), photo(사진). list 와 gallery 는 관리자만 쓴다.
function add_theme_site_board($bo_table, $row)
{
    global $g5;

    if (sql_fetch(" select bo_table from {$g5['board_table']} where bo_table = '{$bo_table}' ")) return '';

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
    $set = array();
    foreach ($values as $key => $value) $set[] = "{$key} = '".sql_real_escape_string($value)."'";
    foreach (array('bo_content_head', 'bo_content_tail', 'bo_mobile_content_head', 'bo_mobile_content_tail', 'bo_insert_content') as $key) $set[] = "{$key} = ''";
    sql_query(" insert into {$g5['board_table']} set ".implode(', ', $set));

    $sql = implode("\n", get_db_create_replace(file(G5_ADMIN_PATH.'/sql_write.sql')));
    sql_query(preg_replace(array('/__TABLE_NAME__/', '/;/'), array($g5['write_prefix'].$bo_table, ''), $sql));

    @mkdir(G5_DATA_PATH.'/file/'.$bo_table, G5_DIR_PERMISSION, true);
    @chmod(G5_DATA_PATH.'/file/'.$bo_table, G5_DIR_PERMISSION);

    return $name.' 게시판을 만들었습니다.';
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

// 비어 있는 게시판에 예문 글을 넣는다. $posts : array(제목, 본문, 며칠 전, 사진 이름, 분류, 글쓴이, 더 받는 칸들, 댓글들) 위에 적은 것이 새 글이다.
// 댓글들 : array(array(글쓴이, 내용), ...)
function add_theme_site_posts($bo_table, $posts, $path)
{
    global $g5;

    $table = $g5['write_prefix'].$bo_table;
    $row = sql_fetch(" select count(*) as cnt from {$table} ");
    if ($row['cnt']) return 0;

    foreach (array_reverse($posts) as $post) {
        list($subject, $content, $days, $img, $category, $name, $fields, $comments) = $post + array('', '', 0, '', '', '', array(), array());
        if (!$name) $name = '관리자';
        $datetime = date('Y-m-d H:i:s', G5_SERVER_TIME - 86400 * $days - 3600 * (2 + crc32($subject) % 7));
        $num = sql_fetch(" select min(wr_num) as num from {$table} ");
        $seo = exist_seo_title_recursive('bbs', generate_seo_title($subject), $table, 0);
        sql_query(" insert into {$table} set wr_num = '".((int) $num['num'] - 1)."', wr_reply = '', wr_comment = 0, wr_comment_reply = '', ca_name = '".sql_real_escape_string($category)."', wr_option = 'html1',
                        wr_subject = '".sql_real_escape_string($subject)."', wr_content = '".sql_real_escape_string('<p>'.str_replace("\n\n", '</p><p>&nbsp;</p><p>', $content).'</p>')."', wr_seo_title = '".sql_real_escape_string($seo)."',
                        wr_link1 = '', wr_link2 = '', wr_hit = '".(20 + crc32($content) % 300)."', mb_id = '', wr_password = '', wr_name = '".sql_real_escape_string($name)."', wr_email = '', wr_homepage = '',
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

        $source = $path.'/img/'.$img.'.webp';
        if (!$img || !is_file($source)) continue;
        $file = md5($path.$bo_table.$wr_id.G5_SERVER_TIME).'.webp';
        if (!@copy($source, G5_DATA_PATH.'/file/'.$bo_table.'/'.$file)) continue;
        $size = getimagesize($source);
        sql_query(" insert into {$g5['board_file_table']} set bo_table = '{$bo_table}', wr_id = '{$wr_id}', bf_no = 0, bf_source = '{$img}.webp', bf_file = '{$file}', bf_download = 0, bf_content = '',
                        bf_fileurl = '', bf_thumburl = '', bf_storage = '', bf_filesize = '".filesize($source)."', bf_width = '{$size[0]}', bf_height = '{$size[1]}', bf_type = '{$size[2]}', bf_datetime = '{$datetime}' ");
        sql_query(" update {$table} set wr_file = 1 where wr_id = '{$wr_id}' ");
    }
    $count = sql_fetch(" select count(*) as cnt from {$table} where wr_is_comment = 1 ");
    sql_query(" update {$g5['board_table']} set bo_count_write = '".count($posts)."', bo_count_comment = '{$count['cnt']}' where bo_table = '{$bo_table}' ");

    return count($posts);
}
