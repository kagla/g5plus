<?php // 비회원 글의 비밀번호를 다시 정하는 링크 (글쓴이께)
if (!defined('_GNUBOARD_')) exit;
?>
<!doctype html>
<html lang="ko">
<head>
<meta charset="utf-8">
<title><?php echo get_text($config['cf_title']); ?> - <?php echo $write_kind; ?> 비밀번호 다시 정하기</title>
</head>
<body>

<div style="margin:30px auto;max-width:600px;border:10px solid #f7f7f7">
    <div style="border:1px solid #dedede">
        <h1 style="margin:0 0 20px;padding:30px 30px 20px;background:#f7f7f7;color:#555;font-size:1.4em">
            <?php echo get_text($config['cf_title']); ?> - <?php echo $write_kind; ?> 비밀번호 다시 정하기
        </h1>
        <p style="margin:0;padding:0 30px 30px;line-height:1.7em">
            <strong><?php echo get_text($board['bo_subject']); ?> <?php echo (int)$write['wr_parent']; ?>번 글<?php if ($comment_hash) echo '의 댓글'; ?></strong><br>
            아래 단추를 눌러 비밀번호를 새로 정해 주세요. 링크는 <?php echo $limit_minutes; ?>분 동안 한 번만 쓸 수 있습니다.<br>
            직접 요청하지 않으셨다면 이 메일을 무시해 주세요. 비밀번호는 바뀌지 않습니다.
        </p>
        <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" style="display:block;padding:30px 0;background:#484848;color:#fff;text-align:center;text-decoration:none">새 비밀번호 정하기</a>
    </div>
</div>

</body>
</html>
