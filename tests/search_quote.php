<?php
// 작은따옴표가 든 검색어(O'Reilly) 회귀 검사. DB와 네트워크를 쓰지 않는다.
// 실행: php tests/search_quote.php
if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__);
$failed = 0;
function check($ok, $label, $detail = null) {
    global $failed;
    if (!$ok) $failed++;
    echo ($ok ? 'PASS ' : 'FAIL ').$label.(!$ok && $detail !== null ? ' -- '.json_encode($detail, JSON_UNESCAPED_UNICODE) : '')."\n";
}
function run_replace($tag, $value) { return $value; }
function sql_real_escape_string($s) { return addslashes((string) $s); }
function insert_popular($field, $str) { $GLOBALS['popular'][] = $str; }
$lib = file_get_contents($root.'/lib/common.lib.php');
foreach (array('get_search_string', 'get_search_text', 'search_font', 'g5_search_secret_sql', 'get_sql_search_allowed_fields', 'get_sql_search') as $name) {
    if (!preg_match('/^function '.$name.'\s*\(.*?^\}/ms', $lib, $m)) { check(false, $name.'() 정의'); exit(1); }
    eval($m[0]);
}
$is_admin = ''; $member = array('mb_id' => ''); $popular = array();

check(get_search_string("O\\'Reilly") === 'OReilly', '공통 검색어는 작은따옴표를 계속 뺀다');
foreach (array("O\\'Reilly" => "O'Reilly", "O'Reilly" => "O'Reilly", 'O\\\\\\\'Reilly' => "O'Reilly", 'a"b%c=(d);#e\\' => 'abcde', '서울 부산' => '서울 부산', '0' => '0') as $in => $want)
    check(get_search_text($in) === $want, '검색어 원문: '.$in, get_search_text($in));

$sql = get_sql_search('', 'wr_subject', addslashes("O'Reilly 서울"), 'and', 'g5_write_free');
check(strpos($sql, "LOWER('O\\'Reilly')") !== false && strpos($sql, "INSTR(wr_subject, '서울')") !== false, '제목 조건에 이스케이프한 값을 넣는다', $sql);
check($popular === array("O\\'Reilly", '서울'), '인기검색어에도 이스케이프한 값을 넘긴다', $popular);

// 이스케이프한 글자를 모두 지운 뒤 남은 작은따옴표는 짝이 맞고, 문자열 밖에 입력값이 나오면 안 된다.
$bad = array();
foreach (array('wr_subject', 'wr_content', 'mb_id', 'wr_name', 'wr_hit', 'wr_num', 'ca_name', 'wr_subject||wr_content') as $field) {
    foreach (array("x' zzz 'x", "x\\' zzz x", "x\\\\' zzz --", "'zzz", "zzz'") as $raw) {
        foreach (array($raw, addslashes($raw), addslashes(get_search_text(addslashes($raw)))) as $stx) {
            $outside = preg_replace("/'(?:\\\\.|[^'\\\\])*'/s", '', get_sql_search('', $field, $stx, 'and', 'g5_write_free'));
            if (strpos($outside, "'") !== false || strpos($outside, 'zzz') !== false) $bad[] = array($field, $stx, $outside);
        }
    }
}
check(!$bad, '검색어가 문자열 밖으로 나가지 않는다', $bad);
check(strpos(search_font("O\\'Reilly", "한글 O'Reilly 책"), "<b class=\"sch_word\">O'Reilly</b>") !== false, '찾은 말을 강조한다');

$s = file_get_contents($root.'/bbs/search.php');
check(strpos($s, "'\$s[\$i]'") === false && strpos($s, 'sql_real_escape_string($s[$i])') !== false, '통합 검색은 이스케이프한 값만 쓴다');
check(strpos(file_get_contents($root.'/shop/search.php'), '$word = sql_real_escape_string($word);') !== false, '상품 검색은 이스케이프한 값만 쓴다');
exit($failed ? 1 : 0);
