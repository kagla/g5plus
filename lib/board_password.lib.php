<?php
if (!defined('_GNUBOARD_')) exit;

// 비회원 글의 비밀번호를 메일로 받은 링크에서 다시 정한다. (주문은 lib/shop_order_password.lib.php)
// 링크의 서명에 지금 비밀번호의 해시가 들어가므로, 비밀번호를 바꾸면 전에 받은 링크는 쓸 수 없다.
define('G5_WRITE_PASSWORD_TTL', 1800);

// 비밀번호를 다시 정할 수 있는 글인지. 댓글은 이메일을 받지 않으므로 넣지 않는다.
function g5_write_password_usable($write)
{
    return !empty($write['wr_id']) && empty($write['wr_is_comment'])
        && isset($write['mb_id'], $write['wr_password'], $write['wr_email'])
        && $write['mb_id'] === '' && $write['wr_password'] !== '' && $write['wr_email'] !== '';
}

// 비밀번호 화면에서 연 글의 비밀번호가 정해진 글의 번호. 관리자가 답한 비밀글은 원글의 비밀번호로 열므로 원글을 돌려준다.
function g5_write_password_target($write_table, $write)
{
    if (empty($write['wr_id']) || !empty($write['wr_is_comment'])) return 0;
    if (g5_write_password_usable($write)) return (int)$write['wr_id'];
    if ($write['wr_reply'] === '' || $write['wr_password'] === '') return 0;

    $root = sql_fetch(" select wr_id, mb_id, wr_password, wr_email, wr_is_comment from {$write_table}
                            where wr_num = '".(int)$write['wr_num']."' and wr_reply = '' and wr_is_comment = 0 ");

    return g5_write_password_usable($root) && $root['wr_password'] === $write['wr_password'] ? (int)$root['wr_id'] : 0;
}

function g5_write_password_sign($bo_table, $write, $expires)
{
    $key = defined('G5_TOKEN_ENCRYPTION_KEY') && G5_TOKEN_ENCRYPTION_KEY ? G5_TOKEN_ENCRYPTION_KEY : G5_TABLE_PREFIX;

    return hash_hmac('sha256', implode('|', array('write_password', $bo_table, (int)$write['wr_id'], (int)$expires, $write['wr_email'], $write['wr_password'])), $key);
}

function g5_write_password_token($bo_table, $write)
{
    $expires = G5_SERVER_TIME + G5_WRITE_PASSWORD_TTL;

    return $expires.'-'.g5_write_password_sign($bo_table, $write, $expires);
}

// 링크가 이 글의 것이고 시간이 지나지 않았는지 확인한다.
function g5_write_password_check($bo_table, $write, $token)
{
    if (!is_string($token) || !preg_match('/\A([0-9]{1,12})-([a-f0-9]{64})\z/', $token, $m) || $m[1] < G5_SERVER_TIME) return false;

    return g5_write_password_usable($write) && hash_equals(g5_write_password_sign($bo_table, $write, $m[1]), $m[2]);
}

// 비밀번호를 바꾸고, 바뀐 글을 돌려준다. 이 글에 달린 비밀 답글은 같은 비밀번호를 물려받았으므로 함께 바꾼다.
// 물려받은 글에서 원글 쪽으로는 바꾸지 않는다. 다른 사람이 쓴 답글로 원글의 비밀번호를 바꿀 수 없게 한다.
function g5_write_password_change($write_table, $write, $new_password)
{
    $old = sql_escape_string($write['wr_password']);
    $new = get_encrypt_string($new_password);
    $reply = sql_escape_string($write['wr_reply']);

    sql_query(" update {$write_table} set wr_password = '{$new}'
                    where wr_id = '".(int)$write['wr_id']."' and mb_id = '' and wr_is_comment = 0 and wr_password = '{$old}' ");
    if (get_sql_affected_rows() < 1) return false;

    sql_query(" update {$write_table} set wr_password = '{$new}'
                    where wr_num = '".(int)$write['wr_num']."' and wr_is_comment = 0 and wr_password = '{$old}'
                        and wr_reply <> '{$reply}' and left(wr_reply, ".strlen($write['wr_reply']).") = '{$reply}' ");

    return sql_fetch(" select * from {$write_table} where wr_id = '".(int)$write['wr_id']."' ");
}
