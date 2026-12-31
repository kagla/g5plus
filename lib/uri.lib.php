<?php
if (!defined('_GNUBOARD_')) exit;

// 확장자 없는 주소를 쓸 수 있는지 검사한다.
// .htaccess 규칙이 실제로 동작하면 Apache가 G5_CLEAN_URL 값을 넘겨 준다.
// 규칙이 없는 서버(Nginx 등)에는 이 값이 없으므로 설정을 바꾸지 않아도 .php 주소로 그대로 동작한다.
function g5_use_clean_url()
{
    static $use = null;

    if ($use === null) {
        $use = !empty($_SERVER['G5_CLEAN_URL']) || !empty($_SERVER['REDIRECT_G5_CLEAN_URL']);
    }

    return (bool) run_replace('use_clean_url', $use);
}

// .htaccess 규칙이 어디까지 아는지 나타내는 값. 1은 확장자 없는 주소, 2는 /board/free, 3은 /shop/orderform/번호
function g5_clean_url_level()
{
    static $level = null;

    if ($level === null) {
        $level = 0;
        foreach (array('G5_CLEAN_URL', 'REDIRECT_G5_CLEAN_URL') as $key) {
            if (!empty($_SERVER[$key])) {
                $level = max($level, (int) $_SERVER[$key]);
            }
        }
    }

    return $level;
}

// 게시판의 짧은 주소 앞에 붙는 이름. /board/free 에서 board 이다.
// .htaccess 규칙이 이 주소를 알 때(G5_CLEAN_URL 값이 2 이상)만 붙인다.
// 규칙이 예전 것이거나 없는 서버(Nginx 등)에서는 예전처럼 /free 를 쓰므로 설정을 바꾸지 않아도 동작한다.
function g5_board_url_dir()
{
    static $dir = null;

    if ($dir === null) {
        $dir = g5_clean_url_level() > 1 ? G5_BOARD_DIR : '';
    }

    return run_replace('board_url_dir', $dir);
}

// 최상위 폴더에서 페이지가 아니어서 확장자 없는 주소를 만들지 않는 파일. 같은 이름의 게시판 주소를 가리지 않게 한다.
function g5_clean_url_except_names()
{
    return array('_common', '_head', '_tail', 'cloudflare\.check', 'common', 'config', 'head', 'head\.sub', 'shop\.config', 'tail', 'tail\.sub', 'version');
}

// 주소가 가리키는 페이지 이름. /bbs/write.php?w=u 와 /bbs/write?w=u 는 모두 write 이다.
function g5_url_page_name($url)
{
    $path = preg_replace('/[?#].*$/s', '', (string) $url);
    // 주문서는 /shop/orderform/번호 로도 연다.
    $path = preg_replace('#(/orderform)/[0-9]+$#', '$1', $path);

    return basename($path, '.php');
}

// 그누보드 폴더를 기준으로 한 경로(예: bbs/login.php)를 확장자 없는 주소로 바꿀 수 있는지 검사한다.
function g5_is_clean_url_path($path)
{
    static $cache = array();

    if (isset($cache[$path])) {
        return $cache[$path];
    }

    $name = substr($path, 0, -4);
    $is_clean = true;

    if (strpos($path, '/') === false) {
        $is_clean = !preg_match('/^(?:'.implode('|', g5_clean_url_except_names()).')$/i', $name);
    } else if (preg_match('#^(?:data|extend|install|js|lib|plugin|skin|theme|tools)/|^(?:mobile/)?shop/(?:[^/]+/|settle_)#i', $path)) {
        // 결제사나 외부 서비스가 부르는 주소가 들어 있으므로 바꾸지 않는다.
        $is_clean = false;
    }

    return $cache[$path] = $is_clean && is_file(G5_PATH.'/'.$path) && !is_dir(G5_PATH.'/'.$name);
}

// 같은 사이트의 페이지 주소에서 .php 를 뺀다. 다른 주소는 그대로 돌려준다.
// $base_dir 는 상대 주소의 기준이 되는 폴더(예: bbs/)이며, 넘기지 않으면 지금 페이지의 폴더이다.
function g5_clean_url($url, $base_dir = null)
{
    static $site = null;

    if (!is_string($url) || stripos($url, '.php') === false || !g5_use_clean_url()) {
        return $url;
    }

    if ($site === null) {
        $parts = parse_url(G5_URL);
        $site = array();
        $site['host'] = (isset($parts['host']) ? $parts['host'] : '').(isset($parts['port']) ? ':'.$parts['port'] : '');
        $site['base'] = (isset($parts['path']) ? rtrim($parts['path'], '/') : '').'/';

        // 상대 주소의 기준이 되는 폴더 (예: bbs/)
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])).'/';
        $site['dir'] = strpos($dir, $site['base']) === 0 ? ltrim(substr($dir, strlen($site['base'])), '/') : null;
    }

    if (!preg_match('~^((?:https?:)?//[^/?#]+)?([^?#]*)(.*)$~is', $url, $m)) {
        return $url;
    }

    list(, $host, $path, $rest) = $m;
    $dir = $base_dir === null ? $site['dir'] : $base_dir;

    if ($host && strcasecmp(preg_replace('~^(?:https?:)?//~i', '', $host), $site['host']) !== 0) {
        return $url;
    }

    $file = null;

    if ($path !== '' && $path[0] === '/') {
        if (strpos($path, $site['base']) === 0) {
            $file = substr($path, strlen($site['base']));
        }
    } else if (!$host && $dir !== null) {
        $file = $dir.$path;
    }

    if ($file !== null) {
        // ./ 와 ../ 를 정리한다.
        $segments = array();
        foreach (explode('/', $file) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } else if ($segment !== '.' && $segment !== '') {
                $segments[] = $segment;
            }
        }

        if (preg_match('/^(.*?)([^\/]+)\.php$/i', $path, $m) && g5_is_clean_url_path(implode('/', $segments))) {
            $path = $m[2] === 'index' ? ($m[1] === '' ? './' : $m[1]) : $m[1].$m[2];
        }

        // 주소 안에 담은 상대 주소는 그 주소를 여는 페이지의 폴더가 기준이다.
        if ($path !== '') {
            if (substr($file, -1) !== '/') {
                array_pop($segments);
            }
            $dir = $segments ? implode('/', $segments).'/' : '';
        }
    }

    // 로그인 후 돌아갈 주소처럼 주소 안에 담은 주소
    if (stripos($rest, '.php') !== false) {
        $parts = preg_split('/([?&;](?:url|return_url)=)([^&#]*)/i', $rest, -1, PREG_SPLIT_DELIM_CAPTURE);
        for ($i = 2, $count = count($parts); $i < $count; $i += 3) {
            $parts[$i] = g5_clean_url_query($parts[$i], $dir);
        }
        $rest = implode('', $parts);
    }

    return $host.$path.$rest;
}

function g5_clean_url_query($value, $dir)
{
    $url = urldecode($value);
    $clean = g5_clean_url($url, $dir);

    if ($clean === $url) {
        return $value;
    }

    return strpos($value, '%') === false ? $clean : urlencode($clean);
}

// 출력할 HTML에서 링크, 폼, 스크립트에 있는 주소의 .php 를 뺀다. 본문 글자와 입력값은 바꾸지 않는다.
function g5_clean_url_html($html)
{
    if (stripos($html, '.php') === false || !g5_use_clean_url()) {
        return $html;
    }

    $pattern = '#<textarea\b.*?</textarea>|<!--.*?-->|(<script\b[^>]*>)(.*?)(</script>)|<[a-z](?:[^>"\']++|"[^"]*"|\'[^\']*\')*+>#is';
    $clean = preg_replace_callback($pattern, 'g5_clean_url_html_part', $html);

    return $clean === null ? $html : $clean;
}

function g5_clean_url_html_part($m)
{
    if (stripos($m[0], '.php') === false || preg_match('/^<(?:!--|textarea)/i', $m[0])) {
        return $m[0];
    }

    if (!empty($m[1])) {
        return $m[1].g5_clean_url_script($m[2]).$m[3];
    }

    $tag = preg_replace_callback('/(\s(?:href|action|formaction|src|data-url|data-href)\s*=\s*)(["\'])(.*?)\2/is', 'g5_clean_url_attribute', $m[0]);

    return preg_replace_callback('/(\son[a-z]+\s*=\s*)(["\'])(.*?)\2/is', 'g5_clean_url_event', $tag);
}

function g5_clean_url_attribute($m)
{
    $value = stripos(ltrim($m[3]), 'javascript:') === 0 ? g5_clean_url_script($m[3]) : g5_clean_url($m[3]);

    return $m[1].$m[2].$value.$m[2];
}

function g5_clean_url_event($m)
{
    return $m[1].$m[2].g5_clean_url_script($m[3]).$m[2];
}

// 스크립트에 문자열로 적은 주소의 .php 를 뺀다. (예: "./list.php?w=u", g5_bbs_url+"/move.php")
function g5_clean_url_script($script)
{
    if (stripos($script, '.php') === false) {
        return $script;
    }

    $clean = preg_replace_callback('~(?:\b(\w+)\s*\+\s*)?(["\'])((?:[^"\'\s<>\\\\]|\\\\/)*?\.php(?:\?(?:[\w\-]+=[\w\-]*&(?:amp;)?)*(?:url|return_url)=[\w\-./:%]*\.php)?)(?=["\'?&\#])~i', 'g5_clean_url_script_part', $script);

    return $clean === null ? $script : $clean;
}

function g5_clean_url_script_part($m)
{
    $prefix = '';

    if ($m[1] !== '') {
        // 앞에 붙는 변수가 어느 주소인지 알 때만 바꾼다.
        $urls = array(
            'g5_url' => G5_URL,
            'g5_bbs_url' => G5_BBS_URL,
            'g5_admin_url' => G5_ADMIN_URL,
            'g5_shop_url' => defined('G5_SHOP_URL') ? G5_SHOP_URL : ''
        );

        if (empty($urls[$m[1]])) {
            return $m[0];
        }

        $prefix = $urls[$m[1]];
    }

    $url = str_replace('\\/', '/', $m[3]);
    $clean = g5_clean_url($prefix.$url);

    if ($clean === $prefix.$url) {
        return $m[0];
    }

    $clean = substr($clean, strlen($prefix));

    if ($url !== $m[3]) {
        $clean = str_replace('/', '\\/', $clean);
    }

    return substr($m[0], 0, -strlen($m[3])).$clean;
}

// 예전 게시판 주소(/free/1)로 들어왔을 때 옮겨 갈 새 주소(/board/free/1). 옮길 필요가 없으면 빈 값
function g5_old_board_url($uri)
{
    global $config, $board;

    $dir = g5_board_url_dir();

    if (!$dir || empty($config['cf_bbs_rewrite']) || empty($board['bo_table']) || empty($_GET['rewrite'])) {
        return '';
    }

    if (!in_array(basename($_SERVER['SCRIPT_NAME']), array('board.php', 'write.php'), true)) {
        return '';
    }

    $base = rtrim((string) parse_url(G5_URL, PHP_URL_PATH), '/').'/';
    $old = $base.$board['bo_table'];

    // 이미 새 주소이거나 /bbs/board.php 처럼 짧은 주소가 아니면 그대로 둔다.
    if (strpos($uri, $base.$dir.'/') === 0 || !preg_match('#^'.preg_quote($old, '#').'(?=[/?]|$)#', $uri)) {
        return '';
    }

    return $base.$dir.'/'.substr($uri, strlen($base));
}

// 예전 주소로 들어오면 지금 쓰는 주소로 보낸다. 폼 전송(POST)과 스크립트 요청은 그대로 처리한다.
function g5_redirect_clean_url()
{
    if (!g5_use_clean_url() || headers_sent() || !isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'GET') {
        return;
    }

    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) || empty($_SERVER['HTTP_HOST'])) {
        return;
    }

    $uri = $_SERVER['REQUEST_URI'];

    if (preg_match('/^\/\//', $uri) || preg_match('/[\x00-\x1F\x7F]/', $uri)) {
        return;
    }

    if ($url = g5_old_board_url($uri)) {
        if (run_replace('use_redirect_clean_url', true, $url)) {
            header('Cache-Control: no-cache');
            header('Location: '.$url, true, 301);
            exit;
        }
        return;
    }

    if (!preg_match('/^\/[^?]*\.php(?:\?|$)/i', $uri)) {
        return;
    }

    $parts = parse_url(G5_URL);
    $site = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

    // 게시판과 내용관리는 짧은 주소로 보낸다.
    $url = str_replace('&amp;', '&', short_url_clean($site.$uri));
    $url = g5_clean_url($url);

    if ($url === $site.$uri || !run_replace('use_redirect_clean_url', true, $url)) {
        return;
    }

    header('Cache-Control: no-cache');
    header('Location: '.$url, true, 301);
    exit;
}

// 짧은 주소 형식으로 만들어서 가져온다.
function get_pretty_url($folder, $no='', $query_string='', $action='')
{
    global $g5, $config;

    $boards = get_board_names();
    $segments = array();
    $url = $add_query = '';

    if( $url = run_replace('get_pretty_url', $url, $folder, $no, $query_string, $action) ){
        return $url;
    }

    // use shortten url
    if($config['cf_bbs_rewrite']) {

        $segments[0] = G5_URL;

        if( $folder === 'content' && $no ){     // 내용관리

            $segments[1] = $folder;

            if( $config['cf_bbs_rewrite'] > 1 ){

                $get_content = get_content_db( $no , true);
                $segments[2] = (isset($get_content['co_seo_title']) && $get_content['co_seo_title']) ? urlencode($get_content['co_seo_title']).'/' : urlencode($no);

            } else {
                $segments[2] = urlencode($no);
            }

        } else if(in_array($folder, $boards)) {     // 게시판

            $segments[1] = g5_board_url_dir() ? g5_board_url_dir().'/'.$folder : $folder;

            if($no) {

                if( $config['cf_bbs_rewrite'] > 1 ){

                $get_write = get_write( $g5['write_prefix'].$folder, $no , true);

                $segments[2] = (isset($get_write['wr_seo_title']) && $get_write['wr_seo_title']) ? urlencode($get_write['wr_seo_title']).'/' : urlencode($no);

                } else {
                    $segments[2] = urlencode($no);
                }

            } else if($action) {
                $segments[2] = urlencode($action);
            }

        } else {
            $segments[1] = $folder;
            if($no) {
                $no_array = explode("=", $no);
                $no_value = end($no_array);
                $segments[2] = urlencode($no_value);
            }
        }

        if($query_string) {
            // If the first character of the query string is '&', replace it with '?'.
            if(substr($query_string, 0, 1) == '&') {
                $add_query = preg_replace("/\&amp;/", "?", $query_string, 1);
            } else {
                $add_query = '?'. $query_string;
            }
        }

    } else { // don't use shortten url
        if(in_array($folder, $boards)) {
            $url = G5_BBS_URL. '/board.php?bo_table='. $folder;
            if($no) {
                $url .= '&amp;wr_id='. $no;
            }
            if($query_string) {
                if(substr($query_string, 0, 1) !== '&') {
                    $url .= '&amp;';
                }

                $url .= $query_string;
            }
        } else {
            $url = G5_BBS_URL. '/'.$folder.'.php';
            if($no) {
                $url .= ($folder === 'content') ? '?co_id='. $no : '?'. $no;
            }
            if($query_string) {
                $url .= (!$no ? '?' : '&amp;'). $query_string;
            }
        }

        $segments[0] = $url;
    }

    return implode('/', $segments).$add_query;
}

function short_url_clean($string_url, $add_qry=''){

    global $config, $g5;

    if( isset($config['cf_bbs_rewrite']) && $config['cf_bbs_rewrite'] ){

        $string_url = str_replace('&amp;', '&', $string_url);
        $url=parse_url($string_url);
        $page_name = isset($url['path']) ? basename($url['path'],".php") : '';

        $array_page_names = run_replace('url_clean_page_names', array('board', 'write', 'content'));

        if( stripos(preg_replace('/^https?:/i', '', $string_url), preg_replace('/^https?:/i', '', G5_BBS_URL)) === false || ! in_array($page_name, $array_page_names) ){   //게시판이 아니면 리턴
            return run_replace('false_short_url_clean', $string_url, $url, $page_name, $array_page_names);
        }

        $return_url = '';
        $vars = array();
        parse_str(isset($url['query']) ? $url['query'] : '', $vars);

        /*
        // 예) Array ( [scheme] => http [host] => sir.kr [path] => /bbs/board.php [query] => wr_id=1110870&bo_table=cm_free&cpage=1 [fragment] => c_1110946 )
        foreach($vars as $k => $v) { $page_name .= "/".$v; }
        */

        if( $page_name === 'write' ){
            $vars['action'] = 'write';
            $allow_param_keys = array('bo_table'=>'', 'action'=>'');
        } else if( $page_name === 'content' ){
            $vars['action'] = 'content';
            $allow_param_keys = array('action'=>'', 'co_id'=>'');
        } else {
            $allow_param_keys = array('bo_table'=>'', 'wr_id'=>'');
        }

        $s = array();

        foreach( $allow_param_keys as $key=>$v ){
            if( !isset($vars[$key]) || empty($vars[$key]) ) continue;

            $s[$key] = $vars[$key];
        }

        if( $config['cf_bbs_rewrite'] > 1 && $page_name === 'board' && (isset($s['wr_id']) && $s['wr_id']) && (isset($s['bo_table']) && $s['bo_table']) ){
            $get_write = get_write( get_write_table_name($s['bo_table']), $s['wr_id'], true);

            if( $get_write['wr_seo_title'] ){
                unset($s['wr_id']);
                $s['wr_seo_title'] = urlencode($get_write['wr_seo_title']).'/';
            }
        }

        $fragment = isset($url['fragment']) ? '#'.$url['fragment'] : '';

        $host = G5_URL;

        if( isset($url['host']) ){

            $array_file_paths = run_replace('url_clean_page_paths', array('/'.G5_BBS_DIR.'/board.php', '/'.G5_BBS_DIR.'/write.php', '/'.G5_BBS_DIR.'/content.php', '/'.G5_BBS_DIR.'/board', '/'.G5_BBS_DIR.'/write', '/'.G5_BBS_DIR.'/content'));

            $str_path = isset($url['path']) ? $url['path'] : '';
            $http = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']=='on') ? 'https://' : 'http://';
            $port = (isset($url['port']) && ($url['port']!==80 || $url['port']!==443)) ? ':'.$url['port'] : '';
            $host = $http.$url['host'].$port.str_replace($array_file_paths, '', $str_path);
        }

        $add_param = '';

        if( $result = array_diff_key($vars, $allow_param_keys ) ){
            $add_param = '?'.http_build_query($result,'','&amp;');
        }

        if( $add_qry ){
            $add_param .= $add_param ? '&amp;'.$add_qry : '?'.$add_qry;
        }

        if( !empty($s['bo_table']) && g5_board_url_dir() ){
            $return_url .= '/'.g5_board_url_dir();
        }

        foreach($s as $k => $v) { $return_url .= '/'.$v; }

        return $host.$return_url.$add_param.$fragment;
    }

    return $string_url;
}

function correct_goto_url($url){

    if( substr($url, -1) !== '/' ){
		return $url.'/';
	}

	return $url;
}

function generate_seo_title($string, $wordLimit=G5_SEO_TITLE_WORD_CUT){
    $separator = '-';
    
    if($wordLimit != 0){
        $wordArr = explode(' ', $string);
        $string = implode(' ', array_slice($wordArr, 0, $wordLimit));
    }

    $quoteSeparator = preg_quote($separator, '#');

    $trans = array(
        '&.+?;'                    => '',
        '[^\w\d _-]'            => '',
        '\s+'                    => $separator,
        '('.$quoteSeparator.')+'=> $separator
    );

    $string = strip_tags($string);

    if( function_exists('mb_convert_encoding') ){
        $string = mb_convert_encoding($string, 'UTF-8', 'UTF-8');
    }

    foreach ($trans as $key => $val){
        $string = preg_replace('#'.$key.'#iu', $val, $string);
    }

    $string = strtolower($string);

    return trim(trim($string, $separator));
}

function exist_seo_url($type, $seo_title, $write_table, $sql_id=0){
    global $g5;

    $exists_title = '';
    $sql_id = preg_replace('/[^a-z0-9_\-]/i', '', $sql_id);
	// 영카트 상품코드의 경우 - 하이픈이 들어가야 함

    if( $type === 'bbs' ){
        $sql = "select wr_seo_title FROM {$write_table} WHERE wr_seo_title = '".sql_real_escape_string($seo_title)."' AND wr_id <> '$sql_id' limit 1";
        $row = sql_fetch($sql);

        $exists_title = isset($row['wr_seo_title']) ? $row['wr_seo_title'] : '';

    } else if ( $type === 'content' ){

        $sql = "select co_seo_title FROM {$write_table} WHERE co_seo_title = '".sql_real_escape_string($seo_title)."' AND co_id <> '$sql_id' limit 1";
        $row = sql_fetch($sql);

        $exists_title = isset($row['co_seo_title']) ? $row['co_seo_title'] : '';

    } else {
        return run_replace('exist_check_seo_title', $seo_title, $type, $write_table, $sql_id);
    }

    if ($exists_title)
        return 'is_exists';
    else
        return '';
}

function check_case_exist_title($data, $case=G5_BBS_DIR, $is_redirect=false) {
    global $config, $g5, $board;

    if ((int) $config['cf_bbs_rewrite'] !== 2) {
        return;
    }

    $seo_title = '';
    $redirect_url = '';

    if ($case == G5_BBS_DIR && isset($data['wr_seo_title'])) {
        $db_table = $g5['write_prefix'].$board['bo_table'];

        if (exist_seo_url($case, $data['wr_seo_title'], $db_table, $data['wr_id'])) {
            $seo_title = $data['wr_seo_title'].'-'.$data['wr_id'];
            $sql = " update `{$db_table}` set wr_seo_title = '".sql_real_escape_string($seo_title)."' where wr_id = '{$data['wr_id']}' ";
            sql_query($sql, false);

            get_write($db_table, $data['wr_id'], false);
            $redirect_url = get_pretty_url($board['bo_table'], $data['wr_id']);
        }
    } else if ($case == G5_CONTENT_DIR && isset($data['co_seo_title'])) {
        $db_table = $g5['content_table'];

        if (exist_seo_url($case, $data['co_seo_title'], $db_table, $data['co_id'])) {
            $seo_title = $data['co_seo_title'].'-'.substr(get_random_token_string(4), 4);
            $sql = " update `{$db_table}` set co_seo_title = '".sql_real_escape_string($seo_title)."' where co_id = '{$data['co_id']}' ";
            sql_query($sql, false);
            
            get_content_db($data['co_id'], false);
            g5_delete_cache_by_prefix('content-' . $data['co_id'] . '-');
            $redirect_url = get_pretty_url($case, $data['co_id']);
        }
    } else if (defined('G5_SHOP_DIR') && $case == G5_SHOP_DIR && isset($data['it_seo_title'])) {
        $db_table = $g5['g5_shop_item_table'];

        if (shop_exist_check_seo_title($data['it_seo_title'], $case, $db_table, $data['it_id'])) {
            $seo_title = $data['it_seo_title'].'-'.substr(get_random_token_string(4), 4);
            $sql = " update `{$db_table}` set it_seo_title = '".sql_real_escape_string($seo_title)."' where it_id = '{$data['it_id']}' ";
            sql_query($sql, false);

            get_shop_item($data['it_id'], false);
            $redirect_url = get_pretty_url($case, $data['it_id']);
        }
    }

    if ($is_redirect && $seo_title && $redirect_url) {
        goto_url($redirect_url);
    }
}

function exist_seo_title_recursive($type, $seo_title, $write_table, $sql_id=0){
    static $count = 0;

    $seo_title_add = ($count > 0) ? utf8_strcut($seo_title, 100000 - ($count+1), '')."-$count" : $seo_title;

    if( ! exist_seo_url($type, $seo_title_add, $write_table, $sql_id) ){
        return $seo_title_add;
    }
    
    $count++;

    if( $count > 99998 ){
        return $seo_title_add;
    }

    return exist_seo_title_recursive($type, $seo_title, $write_table, $sql_id);
}

function seo_title_update($db_table, $pk_id, $type='bbs'){
    
    global $g5;

    $pk_id = (int) $pk_id;

    if( $type === 'bbs' ){

        $write = get_write($db_table, $pk_id, true);
        if( ! (isset($write['wr_seo_title']) && $write['wr_seo_title']) && (isset($write['wr_subject']) && $write['wr_subject']) ){
            $wr_seo_title = exist_seo_title_recursive('bbs', generate_seo_title($write['wr_subject']), $db_table, $pk_id);

            $sql = " update `{$db_table}` set wr_seo_title = '{$wr_seo_title}' where wr_id = '{$pk_id}' ";
            sql_query($sql);
        }
    } else if ( $type === 'content' ){

        $co = get_content_db($pk_id, true);
        if( ! (isset($co['co_seo_title']) && $co['co_seo_title']) && (isset($co['co_subject']) && $co['co_subject']) ){
            $co_seo_title = exist_seo_title_recursive('content', generate_seo_title($co['co_subject']), $db_table, $pk_id);

            $sql = " update `{$db_table}` set co_seo_title = '{$co_seo_title}' where co_id = '{$pk_id}' ";
            sql_query($sql);
        }
    }
}

function get_nginx_conf_rules($return_string = false)
{
    $get_path_url = parse_url(G5_URL);
    $base_path = isset($get_path_url['path']) ? $get_path_url['path'] . '/' : '/';

    $rules = array();
    $rules[] = '#### ' . G5_VERSION . ' nginx rules BEGIN #####';

    if ($add_rules = run_replace('add_nginx_conf_pre_rules', '', $get_path_url, $base_path, $return_string)) {
        $rules[] = $add_rules;
    }

    $rules[] = 'if (!-e $request_filename) {';

    if ($add_rules = run_replace('add_nginx_conf_rules', '', $get_path_url, $base_path, $return_string)) {
        $rules[] = $add_rules;
    }

    $rules[] = "rewrite ^{$base_path}content/([0-9a-zA-Z_]+)$ {$base_path}" . G5_BBS_DIR . "/content.php?co_id=$1&rewrite=1 break;";
    $rules[] = "rewrite ^{$base_path}content/([^/]+)/$ {$base_path}" . G5_BBS_DIR . "/content.php?co_seo_title=$1&rewrite=1 break;";
    $rules[] = "rewrite ^{$base_path}rss/([0-9a-zA-Z_]+)$ {$base_path}" . G5_BBS_DIR . "/rss.php?bo_table=$1 break;";
    $board_path = $base_path . G5_BOARD_DIR . '/';
    $rules[] = "rewrite ^{$board_path}([0-9a-zA-Z_]+)/?$ {$base_path}" . G5_BBS_DIR . "/board.php?bo_table=$1&rewrite=1 break;";
    $rules[] = "rewrite ^{$board_path}([0-9a-zA-Z_]+)/write$ {$base_path}" . G5_BBS_DIR . "/write.php?bo_table=$1&rewrite=1 break;";
    $rules[] = "rewrite ^{$board_path}([0-9a-zA-Z_]+)/([^/]+)/$ {$base_path}" . G5_BBS_DIR . "/board.php?bo_table=$1&wr_seo_title=$2&rewrite=1 break;";
    $rules[] = "rewrite ^{$board_path}([0-9a-zA-Z_]+)/([0-9]+)$ {$base_path}" . G5_BBS_DIR . "/board.php?bo_table=$1&wr_id=$2&rewrite=1 break;";
    // 예전 게시판 주소
    $rules[] = "rewrite ^{$base_path}([0-9a-zA-Z_]+)$ {$base_path}" . G5_BBS_DIR . "/board.php?bo_table=$1&rewrite=1 break;";
    $rules[] = "rewrite ^{$base_path}([0-9a-zA-Z_]+)/write$ {$base_path}" . G5_BBS_DIR . "/write.php?bo_table=$1&rewrite=1 break;";
    $rules[] = "rewrite ^{$base_path}([0-9a-zA-Z_]+)/([^/]+)/$ {$base_path}" . G5_BBS_DIR . "/board.php?bo_table=$1&wr_seo_title=$2&rewrite=1 break;";
    $rules[] = "rewrite ^{$base_path}([0-9a-zA-Z_]+)/([0-9]+)$ {$base_path}" . G5_BBS_DIR . "/board.php?bo_table=$1&wr_id=$2&rewrite=1 break;";
    $rules[] = '}';
    $rules[] = '#### ' . G5_VERSION . ' nginx rules END #####';

    return $return_string ? implode("\n", $rules) : $rules;
}

function get_mod_rewrite_rules($return_string = false, $site_url = G5_URL)
{
    $get_path_url = parse_url($site_url);
    $base_path = isset($get_path_url['path']) ? $get_path_url['path'] . '/' : '/';

    $rules = array();
    $rules[] = '#### ' . G5_VERSION . ' rewrite BEGIN #####';
    $rules[] = '<IfModule mod_rewrite.c>';
    $rules[] = 'RewriteEngine On';
    $rules[] = 'RewriteBase ' . $base_path;

    if ($add_rules = run_replace('add_mod_rewrite_pre_rules', '', $get_path_url, $base_path, $return_string)) {
        $rules[] = $add_rules;
    }

    // 규칙이 동작한다는 것을 PHP에 알린다. 3은 /shop/orderform/번호 주소까지 안다는 뜻이다. (g5_use_clean_url, g5_clean_url_level 함수 참고)
    $rules[] = 'RewriteRule ^ - [E=G5_CLEAN_URL:3]';
    $rules[] = 'RewriteCond %{REQUEST_FILENAME} -f [OR]';
    $rules[] = 'RewriteCond %{REQUEST_FILENAME} -d';
    $rules[] = 'RewriteRule ^ - [L]';

    // 확장자 없는 주소 : bbs/login 을 bbs/login.php 로 실행한다.
    $rules[] = 'RewriteCond %{PATH_INFO} ^$';
    $rules[] = 'RewriteCond %{REQUEST_FILENAME}.php -f';
    $rules[] = 'RewriteCond $1 !^(' . implode('|', g5_clean_url_except_names()) . ')$ [NC]';
    $rules[] = 'RewriteRule ^(.+)$ $1.php [L]';

    if ($add_rules = run_replace('add_mod_rewrite_rules', '', $get_path_url, $base_path, $return_string)) {
        $rules[] = $add_rules;
    }

    $rules[] = 'RewriteRule ^content/([0-9a-zA-Z_]+)$ ' . G5_BBS_DIR . '/content.php?co_id=$1&rewrite=1 [QSA,L]';
    $rules[] = 'RewriteRule ^content/([^/]+)/$ ' . G5_BBS_DIR . '/content.php?co_seo_title=$1&rewrite=1 [QSA,L]';
    $rules[] = 'RewriteRule ^rss/([0-9a-zA-Z_]+)$ ' . G5_BBS_DIR . '/rss.php?bo_table=$1 [QSA,L]';
    $rules[] = 'RewriteRule ^' . G5_BOARD_DIR . '/([0-9a-zA-Z_]+)/?$ ' . G5_BBS_DIR . '/board.php?bo_table=$1&rewrite=1 [QSA,L]';
    $rules[] = 'RewriteRule ^' . G5_BOARD_DIR . '/([0-9a-zA-Z_]+)/([^/]+)/$ ' . G5_BBS_DIR . '/board.php?bo_table=$1&wr_seo_title=$2&rewrite=1 [QSA,L]';
    $rules[] = 'RewriteRule ^' . G5_BOARD_DIR . '/([0-9a-zA-Z_]+)/write$ ' . G5_BBS_DIR . '/write.php?bo_table=$1&rewrite=1 [QSA,L]';
    $rules[] = 'RewriteRule ^' . G5_BOARD_DIR . '/([0-9a-zA-Z_]+)/([0-9]+)$ ' . G5_BBS_DIR . '/board.php?bo_table=$1&wr_id=$2&rewrite=1 [QSA,L]';
    // 예전 게시판 주소. 새 주소로 보낸다. (g5_redirect_clean_url 함수 참고)
    $rules[] = 'RewriteRule ^([0-9a-zA-Z_]+)$ ' . G5_BBS_DIR . '/board.php?bo_table=$1&rewrite=1 [QSA,L]';
    $rules[] = 'RewriteRule ^([0-9a-zA-Z_]+)/([^/]+)/$ ' . G5_BBS_DIR . '/board.php?bo_table=$1&wr_seo_title=$2&rewrite=1 [QSA,L]';
    $rules[] = 'RewriteRule ^([0-9a-zA-Z_]+)/write$ ' . G5_BBS_DIR . '/write.php?bo_table=$1&rewrite=1 [QSA,L]';
    $rules[] = 'RewriteRule ^([0-9a-zA-Z_]+)/([0-9]+)$ ' . G5_BBS_DIR . '/board.php?bo_table=$1&wr_id=$2&rewrite=1 [QSA,L]';
    $rules[] = '</IfModule>';
    $rules[] = '#### ' . G5_VERSION . ' rewrite END #####';

    return $return_string ? implode("\n", $rules) : $rules;
}

// .htaccess 내용에 지금 쓰는 규칙이 모두 있는지 검사한다. 예전 버전의 규칙이거나 쇼핑몰 규칙이 빠졌으면 false
function g5_has_rewrite_rules($code)
{
    if (strpos($code, 'G5_CLEAN_URL:3') === false) {
        return false;
    }

    return !(defined('G5_USE_SHOP') && G5_USE_SHOP) || strpos($code, G5_SHOP_DIR.'/item.php') !== false;
}

function check_need_rewrite_rules(){
    $is_apache = (stripos($_SERVER['SERVER_SOFTWARE'], 'apache') !== false);
    
    if($is_apache){
        $save_path = G5_PATH.'/.htaccess';

        if( !file_exists($save_path) ){
            return true;
        }

        return !g5_has_rewrite_rules(file_get_contents($save_path));
    }

    return false;
}

function update_rewrite_rules($site_url = G5_URL){

    $is_apache = (stripos($_SERVER['SERVER_SOFTWARE'], 'apache') !== false);

    if($is_apache){
        $save_path = G5_PATH.'/.htaccess';

        if( (!file_exists($save_path) && is_writable(G5_PATH)) || is_writable($save_path) ){

            $code = file_exists($save_path) ? file_get_contents($save_path) : '';

            if( $code === false ){
                return false;
            }

            if( g5_has_rewrite_rules($code) ){
                return true;
            }

            $rewrite_str = get_mod_rewrite_rules(true, $site_url);

            // 예전 버전의 규칙은 지우고 새 규칙을 넣는다. 다른 설정은 그대로 둔다.
            $code = preg_replace('/^#### [^\n]* rewrite BEGIN #####.*?^#### [^\n]* rewrite END #####[^\n]*\n?/ms', '', $code);

            if( $code === null ){
                return false;
            }

            if( file_put_contents($save_path, ltrim(rtrim($code)."\n\n").$rewrite_str."\n", LOCK_EX) === false ){
                return false;
            }

            return true;
        }
    }

    return false;

}