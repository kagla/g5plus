<?php
include_once('./_common.php');
include_once(G5_LIB_PATH.'/editor_upload.lib.php');

// CKEditor 의 사진 올리기. 결과는 CKEditor 가 정한 JSON 형식으로 돌려준다.
function ckeditor4_upload_result($data)
{
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ckeditor4_upload_error($message)
{
    ckeditor4_upload_result(array('uploaded' => 0, 'error' => array('message' => $message)));
}

$token = isset($_GET['token']) && is_string($_GET['token']) ? $_GET['token'] : '';
$session_token = (string) get_session('ss_ckeditor4_token');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $session_token === '' || !hash_equals($session_token, $token))
    ckeditor4_upload_error('글쓰기 화면을 연 지 오래되었습니다. 쓰던 글을 복사해 두고 화면을 새로 고친 뒤 다시 올려 주십시오.');

// 비회원 업로드 허용 여부·파일당 크기·누적 제한 (KVE-2026-3251)
$error = g5_editor_upload_access_error();
if ($error) ckeditor4_upload_error($error);

$file = isset($_FILES['upload']) ? $_FILES['upload'] : null;
if (!$file || !is_string($file['tmp_name']) || in_array($file['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), true))
    ckeditor4_upload_error('사진이 서버에서 받을 수 있는 크기보다 큽니다.');
if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']))
    ckeditor4_upload_error('사진을 올리지 못했습니다. 다시 시도해 주십시오.');

// 확장자는 보낸 이름이 아니라 실제 사진 형식으로 정한다.
$extensions = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
$size = @getimagesize($file['tmp_name']);
if (!$size || $size[0] < 1 || $size[1] < 1 || !isset($extensions[$size[2]]))
    ckeditor4_upload_error('사진은 JPG, PNG, GIF, WEBP 형식만 올릴 수 있습니다.');

$bytes = filesize($file['tmp_name']);
$error = g5_editor_upload_size_error($bytes);
if ($error) ckeditor4_upload_error($error);

$reservation = null;
$error = g5_editor_upload_reserve($bytes, $reservation);
if ($error) ckeditor4_upload_error($error);

$ym = date('ym', G5_SERVER_TIME);
$data_dir = G5_DATA_PATH.'/'.G5_EDITOR_DIR.'/'.$ym;
$data_url = G5_DATA_URL.'/'.G5_EDITOR_DIR.'/'.$ym;
@mkdir(G5_DATA_PATH.'/'.G5_EDITOR_DIR, G5_DIR_PERMISSION);
@mkdir($data_dir, G5_DIR_PERMISSION);
@chmod($data_dir, G5_DIR_PERMISSION);

run_event('ckeditor4_photo_upload', $data_dir, $data_url);

$filename = date('YmdHis', G5_SERVER_TIME).'_'.bin2hex(random_bytes(16)).'.'.$extensions[$size[2]];
$path = $data_dir.'/'.$filename;
if (!move_uploaded_file($file['tmp_name'], $path)) {
    g5_editor_upload_release($reservation);
    ckeditor4_upload_error('서버에 사진을 저장하지 못했습니다. data 폴더의 권한과 남은 공간을 확인해 주십시오.');
}
@chmod($path, G5_FILE_PERMISSION);

$info = new stdClass();
$info->name = $filename;
$info->oriname = (string) $file['name'];
$info->size = $bytes;
$info->url = $data_url.'/'.$filename;
$info->width = $size[0];
$info->height = $size[1];
$info->type = $size['mime'];
$url = run_replace('get_editor_upload_url', $info->url, $path, $info);

ckeditor4_upload_result(array('uploaded' => 1, 'fileName' => $filename, 'url' => $url, 'width' => $size[0], 'height' => $size[1]));
