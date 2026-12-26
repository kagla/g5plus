<?php
if (!defined('_GNUBOARD_')) exit;

function empty_mb_id($reg_mb_id)
{
    if (trim($reg_mb_id)=='')
        return "회원아이디를 입력해 주십시오.";
    else
        return "";
}

function valid_mb_id($reg_mb_id)
{
    if (preg_match("/[^0-9a-z_]+/i", $reg_mb_id))
        return "회원아이디는 영문자, 숫자, _ 만 입력하세요.";
    else
        return "";
}

// 새로 정하는 비밀번호를 확인한다. 이미 쓰고 있는 짧은 비밀번호로 로그인하는 것은 막지 않는다.
// common.php 를 거친 $_POST 값을 받는다.
function valid_mb_password($password, $mb_id = '')
{
    $password = strtolower(stripslashes($password));
    $mb_id = strtolower($mb_id);

    if (mb_strlen($password, 'UTF-8') < 8)
        return "비밀번호는 8글자 이상 입력해 주십시오.";

    if ($mb_id !== '' && strpos($password, $mb_id) !== false && strlen($password) - strlen($mb_id) <= 4)
        return "아이디가 들어간 비밀번호는 쉽게 알아낼 수 있습니다. 다른 비밀번호를 입력해 주십시오.";

    // 같은 글자 되풀이(11111111, abcabcabc), 이어진 글자(12345678, qwertyui), 많이 쓰는 낱말에 숫자만 붙인 것
    $is_easy = preg_match('/\A(.{1,4})\1+\z/u', $password)
        || preg_match('/\A(?:password|passwd|passw0rd|qwerty|qwer|asdf|zxcv|abcd?|a{1,3}|admin|test|welcome|iloveyou|letmein|gnuboard)[0-9]*[!@#$.]?\z/', $password)
        || preg_match('/\A[0-9]{1,6}(?:qwer|asdf|zxcv|abcd?|a{1,3})[!@#$.]?\z/', $password);
    foreach (array('01234567890', '09876543210', 'abcdefghijklmnopqrstuvwxyz', 'zyxwvutsrqponmlkjihgfedcba', 'qwertyuiop', 'asdfghjkl', '1q2w3e4r5t6y7u8i9o0p', 'q1w2e3r4t5y6u7i8o9p0') as $line) {
        if (strpos($line, $password) !== false) $is_easy = true;
    }
    if ($is_easy)
        return "너무 쉬운 비밀번호입니다. 다른 비밀번호를 입력해 주십시오.";

    return "";
}

function count_mb_id($reg_mb_id)
{
    if (strlen($reg_mb_id) < 3)
        return "회원아이디는 최소 3글자 이상 입력하세요.";
    else
        return "";
}

function exist_mb_id($reg_mb_id)
{
    global $g5;

    $reg_mb_id = trim($reg_mb_id);
    if ($reg_mb_id == "") return "";

    $sql = " select count(*) as cnt from `{$g5['member_table']}` where mb_id = '$reg_mb_id' ";
    $row = sql_fetch($sql);
    if ($row['cnt'])
        return "이미 사용중인 회원아이디 입니다.";
    else
        return "";
}

function reserve_mb_id($reg_mb_id)
{
    global $config;
    if (preg_match("/[\,]?{$reg_mb_id}/i", $config['cf_prohibit_id']))
        return "이미 예약된 단어로 사용할 수 없는 회원아이디 입니다.";
    else
        return "";
}

function empty_mb_nick($reg_mb_nick)
{
    if (!trim($reg_mb_nick))
        return "닉네임을 입력해 주십시오.";
    else
        return "";
}

function valid_mb_nick($reg_mb_nick)
{
    if (!check_string($reg_mb_nick, G5_HANGUL + G5_ALPHABETIC + G5_NUMERIC))
        return "닉네임은 공백없이 한글, 영문, 숫자만 입력 가능합니다.";
    else
        return "";
}

function count_mb_nick($reg_mb_nick)
{
    if (strlen($reg_mb_nick) < 4)
        return "닉네임은 한글 2글자, 영문 4글자 이상 입력 가능합니다.";
    else
        return "";
}

function exist_mb_nick($reg_mb_nick, $reg_mb_id)
{
    global $g5;
    $row = sql_fetch(" select count(*) as cnt from {$g5['member_table']} where mb_nick = '$reg_mb_nick' and mb_id <> '$reg_mb_id' ");
    if ($row['cnt'])
        return "이미 존재하는 닉네임입니다.";
    else
        return "";
}

function reserve_mb_nick($reg_mb_nick)
{
    global $config;
    if (preg_match("/[\,]?".preg_quote($reg_mb_nick)."/i", $config['cf_prohibit_id']))
        return "이미 예약된 단어로 사용할 수 없는 닉네임 입니다.";
    else
        return "";
}

// 가입 화면에서 닉네임을 받지 않을 때 쓸 닉네임을 짓는다. (예: 푸른고래4821)
// 아이디로 지으면 로그인할 때 쓰는 아이디가 글마다 드러나므로 낱말을 섞는다.
function make_mb_nick()
{
    $front = array('푸른', '하얀', '초록', '노란', '빛나는', '즐거운', '반가운', '느긋한', '씩씩한', '조용한', '다정한', '포근한', '용감한', '부지런한', '산뜻한', '맑은', '따뜻한', '시원한', '날쌘', '든든한');
    $back  = array('고래', '다람쥐', '토끼', '수달', '펭귄', '참새', '사슴', '거북이', '고슴도치', '돌고래', '부엉이', '판다', '여우', '구름', '바람', '별빛', '달빛', '나무', '파도', '노을');

    for ($i = 0; $i < 20; $i++) {
        $nick = $front[random_int(0, count($front) - 1)].$back[random_int(0, count($back) - 1)].random_int(100, 9999);
        if (!reserve_mb_nick($nick) && !exist_mb_nick($nick, '')) return $nick;
    }

    return '회원'.random_int(100000000, 999999999);
}

function empty_mb_email($reg_mb_email)
{
    if (!trim($reg_mb_email))
        return "E-mail 주소를 입력해 주십시오.";
    else
        return "";
}

function valid_mb_email($reg_mb_email)
{
    if (!preg_match("/([0-9a-zA-Z_-]+)@([0-9a-zA-Z_-]+)\.([0-9a-zA-Z_-]+)/", $reg_mb_email))
        return "E-mail 주소가 형식에 맞지 않습니다.";
    else
        return "";
}

// 금지 메일 도메인 검사
function prohibit_mb_email($reg_mb_email)
{
    global $config;

    list($id, $domain) = explode("@", $reg_mb_email);
    $email_domains = explode("\n", trim($config['cf_prohibit_email']));
    $email_domains = array_map('trim', $email_domains);
    $email_domains = array_map('strtolower', $email_domains);
    $email_domain = strtolower($domain);

    if (in_array($email_domain, $email_domains))
        return "$domain 메일은 사용할 수 없습니다.";

    return "";
}

function exist_mb_email($reg_mb_email, $reg_mb_id)
{
    global $g5;
    $row = sql_fetch(" select count(*) as cnt from `{$g5['member_table']}` where mb_email = '$reg_mb_email' and mb_id <> '$reg_mb_id' ");
    if ($row['cnt'])
        return "이미 사용중인 E-mail 주소입니다.";
    else
        return "";
}

function empty_mb_name($reg_mb_name)
{
    if (!trim($reg_mb_name))
        return "이름을 입력해 주십시오.";
    else
        return "";
}

function valid_mb_name($mb_name)
{
    if (!check_string($mb_name, G5_HANGUL))
        return "이름은 공백없이 한글만 입력 가능합니다.";
    else
        return "";
}

function valid_mb_hp($reg_mb_hp)
{
    $reg_mb_hp = preg_replace("/[^0-9]/", "", $reg_mb_hp);
    if(!$reg_mb_hp)
        return "휴대폰번호를 입력해 주십시오.";
    else {
        if(preg_match("/^01[0-9]{8,9}$/", $reg_mb_hp))
            return "";
        else
            return "휴대폰번호를 올바르게 입력해 주십시오.";
    }
}

function exist_mb_hp($reg_mb_hp, $reg_mb_id)
{
    global $g5;

    if (!trim($reg_mb_hp)) return "";

    $reg_mb_hp = hyphen_hp_number($reg_mb_hp);

    $sql = "select count(*) as cnt from {$g5['member_table']} where mb_hp = '$reg_mb_hp' and mb_id <> '$reg_mb_id' ";
    $row = sql_fetch($sql);

    if($row['cnt'])
        return " 이미 사용 중인 휴대폰번호입니다. ".$reg_mb_hp;
    else
        return "";
}