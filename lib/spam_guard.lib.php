<?php
if (!defined('_GNUBOARD_')) exit;

include_once(G5_LIB_PATH.'/abuse_rate.lib.php');
include_once(G5_LIB_PATH.'/login_guard.lib.php');

// 스팸 방지. 새 회원과 비회원의 링크를 막고, 글과 댓글을 이어서 올리는 것을 제한한다. 관리자에게는 적용하지 않는다.
//   새 회원   : 가입한 지 days 일이 지나지 않았거나, 쓴 글과 댓글이 count 개보다 적은 회원
//   일반 회원 : 새 회원이 아닌 회원
// 횟수는 세션이 아니라 요청 제한 저장소(서버)에 회원 아이디와 접속 주소로 기록하므로 다시 로그인해도 이어서 센다.
// burst는 바로 올릴 수 있는 개수, sec는 그 뒤 하나를 더 올릴 수 있을 때까지의 시간(초)이다.
function g5_spam_guard_defaults()
{
    return array(
        'use' => 1, 'days' => 3, 'count' => 3, 'link' => 1, 'captcha' => 1, 'repeat' => 1,
        'new_write_burst' => 2, 'new_write_sec' => 600, 'new_comment_burst' => 3, 'new_comment_sec' => 60, 'new_day' => 5,
        'write_burst' => 3, 'write_sec' => 60, 'comment_burst' => 5, 'comment_sec' => 10
    );
}

// 숫자로 적는 설정의 가장 작은 값과 큰 값. new_day는 0이면 하루 글 수를 제한하지 않는다.
function g5_spam_guard_ranges()
{
    $burst = array(1, 100);
    $sec = array(1, 86400);
    return array(
        'days' => array(0, 365), 'count' => array(0, 100), 'new_day' => array(0, 100),
        'new_write_burst' => $burst, 'new_write_sec' => $sec, 'new_comment_burst' => $burst, 'new_comment_sec' => $sec,
        'write_burst' => $burst, 'write_sec' => $sec, 'comment_burst' => $burst, 'comment_sec' => $sec
    );
}

// 관리자 화면에서 보낸 값을 저장할 값으로 바꾼다. 숫자가 아니거나 범위를 벗어나면 false 이다.
function g5_spam_guard_clean($values)
{
    if (!is_array($values)) return false;
    $clean = array();
    foreach (array('use', 'link', 'captcha', 'repeat') as $key) $clean[$key] = empty($values[$key]) ? 0 : 1;
    foreach (g5_spam_guard_ranges() as $key => $range) {
        if (!isset($values[$key]) || !is_scalar($values[$key]) || !preg_match('/\A[0-9]{1,5}\z/', (string)$values[$key])) return false;
        $clean[$key] = (int)$values[$key];
        if ($clean[$key] < $range[0] || $clean[$key] > $range[1]) return false;
    }
    return $clean;
}

// 지금 쓰는 설정. 저장한 적이 없거나 저장한 값이 잘못되었으면 기본값을 쓴다.
function g5_spam_guard_policy()
{
    global $config;
    $defaults = g5_spam_guard_defaults();
    $saved = isset($config['spam_guard']) ? json_decode($config['spam_guard'], true) : null;
    $policy = is_array($saved) ? g5_spam_guard_clean($saved + $defaults) : false;
    return run_replace('spam_guard_policy', $policy ? $policy : $defaults);
}

// 로그인한 회원이 지금까지 쓴 글과 댓글의 수. $need 개까지만 센다.
// 새글 목록은 오래된 것을 지우므로 모자라면 게시판을 모두 찾는다. 오래 걸릴 수 있어 로그인한 동안 한 번만 찾는다.
function g5_spam_guard_write_count($mb_id, $need)
{
    global $g5;
    $id = sql_real_escape_string($mb_id);
    $sql = " select count(*) as cnt from {$g5['board_new_table']} where mb_id = '{$id}' ";

    $row = sql_fetch($sql);
    if ($row && $row['cnt'] >= $need) return (int)$row['cnt'];

    $found = get_session('ss_spam_guard_count');
    if (!is_array($found) || $found['mb_id'] !== $mb_id || $found['need'] < $need) {
        $found = array('mb_id' => $mb_id, 'need' => $need, 'count' => 0, 'time' => G5_TIME_YMDHIS);
        $result = sql_query(" select bo_table from {$g5['board_table']} ");
        while ($found['count'] < $need && ($board = sql_fetch_array($result))) {
            $left = $need - $found['count'];
            $writes = sql_query(" select wr_id from `{$g5['write_prefix']}{$board['bo_table']}` where mb_id = '{$id}' and wr_datetime < '{$found['time']}' limit {$left} ", false);
            if ($writes) $found['count'] += sql_num_rows($writes);
        }
        set_session('ss_spam_guard_count', $found);
    }

    $row = sql_fetch($sql." and bn_datetime >= '{$found['time']}' ");
    return $found['count'] + ($row ? (int)$row['cnt'] : 0);
}

// 새 회원의 제한을 적용할 사람인지. 비회원에게도 새 회원과 같은 제한을 적용한다.
function g5_spam_guard_is_new()
{
    global $is_admin, $is_member, $member;
    static $is_new = null;

    if ($is_new !== null) return $is_new;
    $policy = g5_spam_guard_policy();
    if (!$policy['use'] || $is_admin) return $is_new = false;
    if (!$is_member) return $is_new = true;

    $is_new = strtotime($member['mb_datetime']) > G5_SERVER_TIME - $policy['days'] * 86400
        || ($policy['count'] > 0 && g5_spam_guard_write_count($member['mb_id'], $policy['count']) < $policy['count']);
    return $is_new = (bool)run_replace('spam_guard_is_new', $is_new, $member);
}

function g5_spam_guard_blocks_link()
{
    $policy = g5_spam_guard_policy();
    return $policy['link'] && g5_spam_guard_is_new();
}

// 새 회원이 캡챠를 해야 하는지. 비회원의 캡챠는 전부터 하던 대로 한다.
function g5_spam_guard_needs_captcha()
{
    global $is_member;
    $policy = g5_spam_guard_policy();
    return $policy['captcha'] && $is_member && g5_spam_guard_is_new();
}

// 언제부터 링크를 넣을 수 있는지 알려 주는 말
function g5_spam_guard_link_notice()
{
    global $is_member;
    if (!$is_member) return '비회원은 링크를 넣을 수 없습니다.';

    $policy = g5_spam_guard_policy();
    $terms = array();
    if ($policy['days'] > 0) $terms[] = '가입한 지 '.$policy['days'].'일이 지나'.($policy['count'] > 0 ? '고' : '면');
    if ($policy['count'] > 0) $terms[] = '글과 댓글을 '.$policy['count'].'개 이상 쓰면';
    return '새 회원은 링크를 넣을 수 없습니다. '.implode(' ', $terms).' 넣을 수 있습니다.';
}

// 이 사이트 안의 주소이거나 메일·전화이면 true
function g5_spam_guard_is_own_link($url)
{
    // 브라우저는 주소의 \ 를 / 로 읽고, 앞뒤와 사이의 제어 문자를 무시한다.
    $url = str_replace('\\', '/', preg_replace('/[\x00-\x20]+/', '', $url));
    if (stripos($url, 'www.') === 0) $url = 'http://'.$url;
    elseif (strpos($url, '//') === 0) $url = 'http:'.$url;

    if (!preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $match)) return true;
    if (in_array(strtolower($match[1]), array('mailto', 'tel', 'sms'), true)) return true;

    $host = preg_replace('/^www\./', '', strtolower((string)parse_url($url, PHP_URL_HOST)));
    return $host !== '' && $host === preg_replace('/^www\./', '', strtolower((string)parse_url(G5_URL, PHP_URL_HOST)));
}

// 글에 든 다른 사이트의 링크. 글에 넣은 사진의 주소는 링크로 보지 않는다.
function g5_spam_guard_links($text, $is_html = false)
{
    // &#104;ttp 처럼 코드로 적거나 보이지 않는 글자를 끼워 넣은 주소도 찾는다.
    $text = html_entity_decode((string)$text, ENT_QUOTES, 'UTF-8');
    $text = str_replace(array("\xC2\xAD", "\xE2\x80\x8B", "\xE2\x80\x8C", "\xE2\x80\x8D", "\xE2\x81\xA0", "\xEF\xBB\xBF"), '', $text);
    $links = array();

    if ($is_html) {
        if (preg_match_all('#<a(?:rea)?[\s/][^<]*?href\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+))#i', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) $links[] = end($match);
        }
        $plain = preg_replace('#</?[a-z](?:[^>"\']|"[^"]*"|\'[^\']*\')*+>#i', ' ', $text);
        if (is_string($plain)) $text = $plain;
    }
    if (preg_match_all('#(?:(?:https?|ftp|telnet|news|mms)://|(?<![a-z0-9])www\.)[^\s<>"\']+#i', $text, $matches)) {
        $links = array_merge($links, $matches[0]);
    }

    $outside = array();
    foreach ($links as $link) if (!g5_spam_guard_is_own_link($link)) $outside[] = $link;
    return array_values(array_unique($outside));
}

// 저장하기 전에 부른다. 새 회원이 링크를 넣었으면 안내할 말을, 아니면 빈 값을 돌려준다.
// 값은 addslashes 하지 않은 것이어야 한다. 고칠 때는 전부터 있던 링크($old)를 그대로 둘 수 있다.
function g5_spam_guard_link_error($subject, $content, $is_html = false, $old = null)
{
    if (!g5_spam_guard_blocks_link()) return '';

    $links = array_merge(g5_spam_guard_links($subject), g5_spam_guard_links($content, $is_html));
    if ($old) {
        $old_html = strpos($old['wr_option'], 'html') !== false;
        $links = array_diff($links, g5_spam_guard_links($old['wr_subject']), g5_spam_guard_links($old['wr_content'], $old_html));
    }
    return $links ? '링크를 지우고 다시 등록해 주십시오.\\n'.g5_spam_guard_link_notice() : '';
}

// 같은 글인지 비교할 글자. 띄어쓰기, 기호, 대소문자와 답글 앞의 @닉네임이 달라도 같게 본다.
function g5_spam_guard_text($subject, $content)
{
    $content = preg_replace('/\A@\S+\s+/', '', (string)$content);
    $images = preg_match_all('#<img\b[^>]*?\bsrc\s*=\s*["\']?([^"\'\s>]+)#i', $content, $match) ? implode(' ', $match[1]) : '';
    $text = html_entity_decode($subject.' '.strip_tags($content), ENT_QUOTES, 'UTF-8').' '.$images;
    $plain = preg_replace('/[^\p{L}\p{N}]+/u', '', $text);
    return mb_strtolower(is_string($plain) && $plain !== '' ? $plain : $text, 'UTF-8');
}

// 하루 안에 이 사람이 쓴 글($kind 가 write)이나 댓글(comment). 비회원은 접속 주소로 찾는다. 새것이 먼저 나온다.
function g5_spam_guard_recent($kind)
{
    global $g5, $member, $is_member;
    $id = $is_member ? sql_real_escape_string($member['mb_id']) : '';
    $since = date('Y-m-d H:i:s', G5_SERVER_TIME - 86400);
    $tables = $times = $recent = array();

    $result = sql_query(" select bo_table, wr_id, bn_datetime from {$g5['board_new_table']}
                           where mb_id = '{$id}' and bn_datetime > '{$since}' and wr_id ".($kind === 'write' ? '=' : '<>')." wr_parent
                           order by bn_id desc limit ".($is_member ? 100 : 300));
    while ($row = sql_fetch_array($result)) {
        $tables[$row['bo_table']][] = (int)$row['wr_id'];
        $times[$row['bo_table'].'/'.$row['wr_id']] = strtotime($row['bn_datetime']);
    }
    foreach ($tables as $bo_table => $ids) {
        $result = sql_query(" select wr_id, wr_subject, wr_content, wr_ip from `{$g5['write_prefix']}{$bo_table}` where wr_id in (".implode(',', $ids).") ", false);
        while ($result && $row = sql_fetch_array($result)) {
            if (!$is_member && $row['wr_ip'] !== $_SERVER['REMOTE_ADDR']) continue;
            $recent[] = array('time' => $times[$bo_table.'/'.$row['wr_id']], 'text' => g5_spam_guard_text($kind === 'write' ? $row['wr_subject'] : '', $row['wr_content']));
        }
    }
    usort($recent, function ($a, $b) { return $b['time'] - $a['time']; });
    return $recent;
}

// 기다릴 시간을 읽기 쉽게 적는다.
function g5_spam_guard_wait_text($seconds)
{
    $seconds = max(1, (int)$seconds);
    if ($seconds < 60) return $seconds.'초';
    return $seconds < 3600 ? ceil($seconds / 60).'분' : ceil($seconds / 3600).'시간';
}

// 이번 글에 적용할 횟수 제한. 한 접속 주소는 회사나 통신사에서 여럿이 함께 쓰므로 넉넉하게 둔다.
function g5_spam_guard_limits($kind, $policy, $is_new)
{
    global $member, $is_member;
    $name = ($is_new ? 'new_' : '').$kind;
    $address = g5_login_guard_address();
    $ip = run_replace('spam_guard_ip_policy', array('write' => array('interval' => 30, 'burst' => 20), 'comment' => array('interval' => 3, 'burst' => 60)));
    return array(
        array('scope' => 'spam_'.$name, 'identity' => $is_member ? 'member|'.strtolower($member['mb_id']) : 'guest|'.$address,
            'interval' => $policy[$name.'_sec'], 'burst' => $policy[$name.'_burst']),
        array('scope' => 'spam_ip_'.$kind, 'identity' => $address) + $ip[$kind]
    );
}

// 스팸 방지를 쓰지 않거나 횟수를 기록하지 못할 때 쓰는 글쓰기 간격
function g5_spam_guard_delay_error()
{
    global $config;
    $last = get_session('ss_datetime');
    return $last && $last >= G5_SERVER_TIME - $config['cf_delay_sec'] ? '너무 빠른 시간내에 게시물을 연속해서 올릴 수 없습니다.' : '';
}

// 새 글($kind 가 write)이나 댓글(comment)을 저장하기 바로 전에 부른다. 값은 addslashes 하지 않은 것이어야 한다.
// 올릴 수 있으면 횟수를 하나 쓰고 빈 값을, 아니면 안내할 말을 돌려준다. 저장한 뒤에는 g5_spam_guard_end() 를 부른다.
function g5_spam_guard_begin($kind, $subject, $content)
{
    global $is_admin;
    $policy = g5_spam_guard_policy();
    $error = '';

    if (!$is_admin) {
        $error = $policy['use'] ? g5_spam_guard_error($kind, $subject, $content, $policy) : g5_spam_guard_delay_error();
    }
    if ($error !== '') g5_spam_guard_end();
    else set_session('ss_datetime', G5_SERVER_TIME);
    return $error;
}

function g5_spam_guard_error($kind, $subject, $content, $policy)
{
    global $member, $is_member;
    $label = $kind === 'write' ? '글' : '댓글';
    $is_new = g5_spam_guard_is_new();

    // 한 사람이 동시에 보낸 글은 차례로 확인한다. 저장한 뒤 g5_spam_guard_end() 에서 푼다.
    $lock = 'g5_spam_'.md5(G5_MYSQL_DB.'|'.($is_member ? 'member|'.$member['mb_id'] : 'guest|'.$_SERVER['REMOTE_ADDR']));
    if (!g5_get_named_lock($lock)) return '잠시 후 다시 등록해 주십시오.';
    g5_spam_guard_end($lock);

    $day = $is_new && $kind === 'write' ? $policy['new_day'] : 0;
    $recent = $policy['repeat'] || $day ? g5_spam_guard_recent($kind) : array();

    if ($policy['repeat']) {
        $text = g5_spam_guard_text($subject, $content);
        // "감사합니다"처럼 짧은 글은 다시 쓸 수 있다. 단추를 두 번 누른 것만 막는다.
        $keep = mb_strlen($text, 'UTF-8') < 20 ? 60 : 86400;
        foreach ($recent as $row) {
            if ($row['time'] > G5_SERVER_TIME - $keep && $row['text'] === $text) return '방금 쓴 '.$label.'과 내용이 같습니다.\\n내용을 바꾸거나 '.g5_spam_guard_wait_text($row['time'] + $keep - G5_SERVER_TIME).' 뒤에 다시 등록해 주십시오.';
        }
    }

    if ($day && count($recent) >= $day) {
        return ($is_member ? '새 회원' : '비회원').'은 하루에 글을 '.$day.'개까지 쓸 수 있습니다.\\n'.g5_spam_guard_wait_text($recent[$day - 1]['time'] + 86400 - G5_SERVER_TIME).' 뒤에 다시 등록해 주십시오.';
    }

    $limits = g5_spam_guard_limits($kind, $policy, $is_new);
    $allowed = g5_abuse_rate_allow_many($limits);
    if ($allowed === null) return g5_spam_guard_delay_error();
    return $allowed ? '' : $label.'을 이어서 많이 올려 잠시 기다려야 합니다.\\n'.g5_spam_guard_wait_text(g5_abuse_rate_wait($limits)).' 뒤에 다시 등록해 주십시오.';
}

// g5_spam_guard_begin() 이 잡은 잠금을 푼다. 이름을 주면 나중에 풀 잠금으로 기억한다.
function g5_spam_guard_end($lock = '')
{
    static $held = '';
    if ($held !== '') g5_release_named_lock($held);
    $held = $lock;
}
