<?php
include_once('./_common.php');

// 글을 저장하기 전에 화면에서 미리 알려 준다. 저장할 때는 check_filter_word() 로 다시 검사한다.
$subject = isset($_POST['subject']) && is_string($_POST['subject']) ? find_filter_word(stripslashes($_POST['subject'])) : '';
$content = '';
if ($subject === '' && isset($_POST['content']) && is_string($_POST['content'])) {
    $content = find_filter_word(stripslashes($_POST['content']), true);
}

die(json_encode(array('subject' => $subject, 'content' => $content)));
