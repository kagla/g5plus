<?php
if (!defined('_GNUBOARD_')) exit;

// 이모지는 utf8mb4 로 만든 테이블에만 저장된다. utf8 로 만든 예전 테이블에는 ???? 로 저장되고 되살릴 수 없다.
// DB 업그레이드 화면에서 예전 테이블을 찾아 utf8mb4 로 바꿀 때 쓴다.

// 아직 utf8mb4 가 아닌 이 사이트의 테이블 이름. 조회하지 못하면 false 를 돌려준다.
function g5_db_charset_old_tables()
{
    $prefixes = array(G5_TABLE_PREFIX);
    if (defined('G5_SHOP_TABLE_PREFIX') && strpos(G5_SHOP_TABLE_PREFIX, G5_TABLE_PREFIX) !== 0)
        $prefixes[] = G5_SHOP_TABLE_PREFIX;

    $tables = array();
    foreach ($prefixes as $prefix) {
        $like = sql_real_escape_string(addcslashes($prefix, '\\_%'));
        $result = sql_query(" SHOW TABLE STATUS LIKE '{$like}%' ", false);
        if (!$result)
            return false;

        while ($row = sql_fetch_array($result)) {
            // 뷰는 Collation 이 비어 있다.
            if ($row['Collation'] && strpos($row['Collation'], 'utf8mb4_') !== 0)
                $tables[] = $row['Name'];
        }
    }

    return $tables;
}

// 테이블 하나를 utf8mb4 로 바꾸는 SQL. 바꿀 수 없는 구조면 빈 문자열을 돌려준다.
// CONVERT TO 는 text 를 mediumtext 로 넓히고 대소문자를 구분하는 열(_bin)도 구분하지 않게 바꾸므로, 열마다 원래 형식을 그대로 적는다.
function g5_db_charset_alter_sql($table)
{
    $name = str_replace('`', '``', $table);
    $create = sql_fetch(" SHOW CREATE TABLE `{$name}` ", false);
    $columns = sql_query(" SHOW FULL COLUMNS FROM `{$name}` ", false);
    if (empty($create['Create Table']) || !$columns)
        return '';

    $lines = preg_split('/\r?\n/', $create['Create Table']);
    $changes = array();

    while ($column = sql_fetch_array($columns)) {
        if (!$column['Collation'] || strpos($column['Collation'], 'utf8mb4_') === 0)
            continue;

        $begin = '  `'.str_replace('`', '``', $column['Field']).'` '.$column['Type'];
        $rest = null;
        foreach ($lines as $line) {
            if (strpos($line, $begin) === 0) {
                $rest = substr($line, strlen($begin));
                break;
            }
        }
        if ($rest === null)
            return '';

        $rest = preg_replace('/^( CHARACTER SET \w+)?( COLLATE \w+)?/', '', rtrim($rest, ','));
        $collate = substr($column['Collation'], -4) === '_bin' ? 'utf8mb4_bin' : 'utf8mb4_unicode_ci';
        $changes[] = 'MODIFY '.trim($begin).' CHARACTER SET utf8mb4 COLLATE '.$collate.$rest;
    }

    $changes[] = 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';

    return "ALTER TABLE `{$name}` ".implode(', ', $changes);
}

// 남은 테이블을 차례로 바꾼다. 테이블 하나는 모두 바뀌거나 그대로 남으므로, 중간에 멈춰도 다시 실행하면 이어서 바꾼다.
function g5_db_charset_convert()
{
    $result = array('converted' => 0, 'errors' => array());
    $tables = g5_db_charset_old_tables();

    if ($tables === false) {
        $result['errors'][] = '테이블 목록을 읽지 못했습니다.';
        return $result;
    }

    @set_time_limit(0);

    // 기본값이 0000-00-00 인 열이 많아서, 이 날짜를 막는 DB 서버에서는 테이블을 바꿀 수 없다. 바꾸는 동안에만 허용한다.
    $row = sql_fetch(" SELECT @@SESSION.sql_mode AS sql_mode ", false);
    $sql_mode = isset($row['sql_mode']) ? $row['sql_mode'] : '';
    $modes = array_diff(explode(',', $sql_mode), array('NO_ZERO_DATE', 'NO_ZERO_IN_DATE', 'TRADITIONAL'));
    sql_query(" SET SESSION sql_mode = '".sql_real_escape_string(implode(',', $modes))."' ", false);

    foreach ($tables as $table) {
        $sql = g5_db_charset_alter_sql($table);
        if ($sql && sql_query($sql, false))
            $result['converted']++;
        else
            $result['errors'][] = $table.': '.($sql ? sql_error_info() : '테이블 구조를 읽지 못했습니다.');
    }

    sql_query(" SET SESSION sql_mode = '".sql_real_escape_string($sql_mode)."' ", false);

    return $result;
}
