<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 남향 테마에서 나온 집 게시판의 글을 읽는 함수들. 더 받는 칸은 site.php 의 boards 에 있다: 값, 방향, 층, 넓이

// 분류에 맞는 모형 집의 번호. js/model.js 의 kind_0 ~ kind_3 이다
function get_home_kind($cate)
{
    $no = array_search($cate, array('원룸', '투룸', '주택', '상가'), true);

    return $no === false ? 0 : $no;
}

// 방향 칸에서 여덟 방향 가운데 하나를 찾는다. 적지 않았으면 빈칸
function get_home_side($text)
{
    return preg_match('/(남동|남서|북동|북서|동|서|남|북)향?/u', $text, $m) ? $m[1].'향' : '';
}

// 층 칸의 첫 숫자. 5층 / 6층 이면 5
function get_home_floor($text)
{
    return preg_match('/\d+/', $text, $m) ? max(1, min(60, (int) $m[0])) : 1;
}

// 값 칸에서 한 달에 내는 돈(만 원). 월 이라는 말이 없으면(전세) 0
function get_home_rent($text)
{
    return preg_match('/월\s*([\d,]+)/u', $text, $m) ? (int) str_replace(',', '', $m[1]) : 0;
}
