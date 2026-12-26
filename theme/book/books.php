<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 첫 문장으로 고르는 책. 상품의 여분필드(site.php 설명)와 이어 쓰기 게시판을 한데 묶는다.

// 첫 문장의 첫 낱말. 책등과 게시판의 분류에 쓴다.
function get_book_word($sentence)
{
    $words = preg_split('/[\s,.!?…─]+/u', trim(preg_replace('/[“”‘’"\']/u', '', html_entity_decode($sentence, ENT_QUOTES, 'UTF-8'))));

    return get_text($words[0]);
}

// 바탕색 위에 얹을 글자색. 어두운 책은 흰 글자, 밝은 책은 검은 글자.
function get_book_ink($color)
{
    $sum = 0;
    foreach (array(1 => 0.2126, 3 => 0.7152, 5 => 0.0722) as $at => $rate) {
        $value = hexdec(substr($color, $at, 2)) / 255;
        $sum += $rate * ($value <= 0.03928 ? $value / 12.92 : pow(($value + 0.055) / 1.055, 2.4));
    }

    return $sum > 0.2 ? '#1d1a17' : '#fffaf0';
}

// 긴 문장은 고르기 좋게 자른다.
function get_book_line($sentence, $length=46)
{
    return mb_strlen($sentence, 'UTF-8') > $length ? rtrim(mb_substr($sentence, 0, $length, 'UTF-8'), ' ,.').'…' : $sentence;
}

// 첫 문장이 있는 상품만 모은다. next 는 손님이 이어 쓴 문장으로, 새 글이 앞에 온다.
function get_book_list($bo_table='next')
{
    $books = $words = array();
    foreach (get_site_items(60, '10', 0, 480) as $item) {
        if (!$item['it_1'] || !$item['it_2']) continue;
        $color = preg_match('/^#[0-9a-f]{6}$/i', $item['it_5']) ? $item['it_5'] : '#e9573f';
        $word = get_book_word($item['it_1']);
        $words[$word] = count($books);
        $books[] = array('item' => $item, 'word' => $word, 'first' => get_text($item['it_1']), 'second' => get_text($item['it_2']), 'by' => get_text($item['it_3']), 'year' => get_text($item['it_4']), 'color' => $color, 'ink' => get_book_ink($color), 'next' => array());
    }
    foreach (get_site_posts($bo_table, 300) as $post) if (isset($words[$post['ca_name']]) && !$post['is_secret']) $books[$words[$post['ca_name']]]['next'][] = $post;

    return $books;
}

// 한 권에서 고를 문장 넷: 손님이 쓴 것 셋(가장 새 글 하나와 추천이 많은 둘)과 진짜 하나. 진짜의 자리는 날마다 바뀐다.
function get_book_choices($book)
{
    $list = array_slice($book['next'], 0, 1);
    $rest = array_slice($book['next'], 1);
    usort($rest, function ($a, $b) { return $b['wr_good'] - $a['wr_good']; });
    foreach (array_slice($rest, 0, 2) as $post) $list[] = $post;
    $choices = array();
    foreach ($list as $post) $choices[] = array('text' => get_book_line($post['subject']), 'name' => $post['name'], 'href' => $post['href']);
    array_splice($choices, crc32($book['item']['it_id'].G5_TIME_YMD) % (count($choices) + 1), 0, array(array('text' => get_book_line($book['second']), 'name' => '', 'href' => $book['item']['href'])));

    return $choices;
}
