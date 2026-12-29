<?php
// 비회원 글 비밀번호 링크의 서명과 대상을 확인한다. (DB 없이 실행)
define('_GNUBOARD_', true);
define('G5_TABLE_PREFIX', 'g5_');
define('G5_SERVER_TIME', 1800000000);
$base = array('wr_id' => '7', 'wr_num' => '-3', 'wr_reply' => '', 'wr_is_comment' => '0', 'mb_id' => '', 'wr_password' => 'hash-1', 'wr_email' => 'a@example.com');
$root = $base;
function sql_fetch($sql) { global $root; return $root; }
require dirname(__DIR__).'/lib/board_password.lib.php';

$fail = 0;
function check($ok, $name) { global $fail; if (!$ok) { $fail++; echo "실패: {$name}\n"; } }
$token = g5_write_password_token('free', $base);
$at = function ($time) use ($base) { return $time.'-'.g5_write_password_sign('free', $base, $time); };

check(g5_write_password_check('free', $base, $token), '맞는 링크');
check(g5_write_password_check('free', $base, $at(G5_SERVER_TIME)), '끝나는 순간');
check(!g5_write_password_check('free', $base, $at(G5_SERVER_TIME - 1)), '시간이 지남');
check(!g5_write_password_check('notice', $base, $token), '다른 게시판');
foreach (array('wr_id' => '8', 'wr_password' => 'hash-2', 'wr_email' => 'b@example.com', 'mb_id' => 'member') as $k => $v)
    check(!g5_write_password_check('free', array($k => $v) + $base, $token), $k.' 다름');
foreach (array('', '-', array('a'), null, $token.'0', $token."\n") as $bad) check(!g5_write_password_check('free', $base, $bad), '이상한 값');
foreach (array('mb_id' => 'm', 'wr_password' => '', 'wr_email' => '', 'wr_id' => '') as $k => $v)
    check(!g5_write_password_usable(array($k => $v) + $base), '대상 아님 '.$k);

$reply = array('wr_id' => '9', 'wr_reply' => 'A', 'mb_id' => 'admin') + $base;
check(g5_write_password_target('t', $base) === 7, '원글');
check(g5_write_password_target('t', $reply) === 7, '비밀번호를 물려받은 관리자 답글은 원글로');
check(g5_write_password_target('t', array('wr_password' => 'other') + $reply) === 0, '비밀번호가 다른 답글');
check(g5_write_password_target('t', array('wr_id' => '12', 'wr_is_comment' => '1') + $base) === 12, '댓글');
check(g5_write_password_target('t', array('wr_is_comment' => '1') + $reply) === 0, '회원 댓글은 원글로 넘어가지 않음');
$root = array('mb_id' => 'member') + $base;
check(g5_write_password_target('t', $reply) === 0, '회원 원글');

echo $fail ? "실패 {$fail}건\n" : "통과\n";
exit($fail ? 1 : 0);
