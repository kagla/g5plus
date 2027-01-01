<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// CKEditor 4.22.1 (LGPL). ckeditor 폴더는 공식 full 배포판에서 쓰지 않는 파일만 뺀 것이고,
// 그누보드에 맞춘 설정은 이 파일과 editor.js, editor.css, upload.php 에 있다.
// 본문 모양은 글 보기와 함께 쓰는 테마의 css/editor_content.css 에 있다.

// 사진 올리기 요청이 이 사이트의 글쓰기 화면에서 온 것인지 확인하는 값
function get_ckeditor4_token()
{
    $token = get_session('ss_ckeditor4_token');
    if (!$token) {
        $token = bin2hex(random_bytes(16));
        set_session('ss_ckeditor4_token', $token);
    }

    return $token;
}

// 사진 하나의 최대 바이트. 에디터 제한과 PHP 설정 가운데 작은 값
function get_ckeditor4_max_size()
{
    include_once(G5_LIB_PATH.'/editor_upload.lib.php');

    $sizes = array(g5_editor_upload_max_file_size());
    foreach (array('upload_max_filesize', 'post_max_size') as $name) {
        $value = trim((string) ini_get($name));
        $unit = strtolower(substr($value, -1));
        $power = array('k' => 1, 'm' => 2, 'g' => 3);
        $sizes[] = (int) $value * pow(1024, isset($power[$unit]) ? $power[$unit] : 0);
    }
    $sizes = array_filter($sizes, function ($size) { return $size > 0; });

    return $sizes ? (int) min($sizes) : 0;
}

function editor_html($id, $content, $is_dhtml_editor=true)
{
    global $config, $w, $board, $write;
    static $js = true;

    if (!$is_dhtml_editor)
        return "<textarea id=\"$id\" name=\"$id\" maxlength=\"65536\" style=\"width:100%;height:300px\">$content</textarea>";

    // 에디터 없이 쓴 글이나 글쓰기 기본 내용은 줄바꿈을 살린다.
    if ($content && (
        (!$w && !empty($board['bo_insert_content']))
        || ($w == 'u' && isset($write['wr_option']) && strpos($write['wr_option'], 'html') === false)
    )) {
        if (preg_match('/\r|\n/', $content) && $content === strip_tags($content, '<a><strong><b>'))
            $content = nl2br($content);
    }

    $html = '<span class="sound_only">웹에디터 시작</span>';

    if ($js) {
        $url = G5_EDITOR_URL.'/'.$config['cf_editor'];
        $path = G5_EDITOR_PATH.'/'.$config['cf_editor'];
        $options = array(
            'url' => $url,
            'upload_url' => $url.'/upload.php?token='.get_ckeditor4_token(),
            'max_size' => get_ckeditor4_max_size(),
            'content_css' => get_editor_content_css(),
            'panel_css' => $url.'/panel.css?ver='.filemtime($path.'/panel.css')
        );

        $html .= "\n".'<link rel="stylesheet" href="'.$url.'/editor.css?ver='.filemtime($path.'/editor.css').'">';
        $html .= "\n".'<script src="'.$url.'/ckeditor/ckeditor.js"></script>';
        $html .= "\n".'<script src="'.get_versioned_asset_url(G5_JS_URL.'/editor_content.js').'"></script>';
        $html .= "\n".'<script>var g5_ckeditor4_options = '.json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP).';</script>';
        $html .= "\n".'<script src="'.$url.'/editor.js?ver='.filemtime($path.'/editor.js').'"></script>';
        $js = false;
    }

    $html .= "\n<textarea id=\"$id\" name=\"$id\" class=\"ckeditor4\" maxlength=\"65536\" style=\"width:100%;height:300px\">$content</textarea>";
    $html .= "\n<script>g5_ckeditor4.create('$id', '".get_editor_content_class($id)."');</script>";
    $html .= "\n<span class=\"sound_only\">웹 에디터 끝</span>";

    return $html;
}


// textarea 로 값을 넘긴다. javascript 반드시 필요
function get_editor_js($id, $is_dhtml_editor=true)
{
    if ($is_dhtml_editor)
        return "if (!g5_ckeditor4.update('{$id}')) return false;\n";

    return "var {$id}_editor = document.getElementById('{$id}');\n";
}


//  textarea 의 값이 비어 있는지 검사
function chk_editor_js($id, $is_dhtml_editor=true)
{
    if ($is_dhtml_editor)
        return "if (g5_ckeditor4.is_empty('{$id}')) { alert(\"내용을 입력해 주십시오.\"); g5_ckeditor4.focus('{$id}'); return false; }\n";

    return "if (!{$id}_editor.value) { alert(\"내용을 입력해 주십시오.\"); {$id}_editor.focus(); return false; }\n";
}
