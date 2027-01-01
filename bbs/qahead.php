<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$qa_theme_path = get_theme_path('qa');
$qa_theme_url  = get_theme_url('qa');

if($qaconfig['qa_include_head'] && is_include_path_check($qaconfig['qa_include_head'])
    && (!function_exists('is_content_include_allowed') || is_content_include_allowed($qaconfig['qa_include_head'])))
    @include ($qaconfig['qa_include_head']);
else
    include ('./_head.php');
echo run_replace('qa_content_head', get_editor_content_html(conv_content($qaconfig['qa_content_head'], 1)), $qaconfig);
