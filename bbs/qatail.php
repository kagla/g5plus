<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

echo run_replace('qa_content_tail', get_editor_content_html(conv_content($qaconfig['qa_content_tail'], 1)), $qaconfig);
if($qaconfig['qa_include_tail'] && is_include_path_check($qaconfig['qa_include_tail'])
    && (!function_exists('is_content_include_allowed') || is_content_include_allowed($qaconfig['qa_include_tail'])))
    @include ($qaconfig['qa_include_tail']);
else
    include ('./_tail.php');
