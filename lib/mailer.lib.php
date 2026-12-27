<?php
if (!defined('_GNUBOARD_')) exit;

include_once(G5_PHPMAILER_PATH.'/PHPMailerAutoload.php');

// 관리자 환경설정에 적은 SMTP 서버. 적지 않았으면 false 이고, 그때는 config.php 의 G5_SMTP 를 쓴다.
function g5_smtp_setting()
{
    global $config;

    if (!isset($config['smtp_host']) || $config['smtp_host'] === '') return false;

    $smtp = array();
    foreach (array('host', 'port', 'secure', 'user', 'password') as $name) {
        $smtp[$name] = isset($config['smtp_'.$name]) ? $config['smtp_'.$name] : '';
    }

    return $smtp;
}

// 메일 보내기 (파일 여러개 첨부 가능)
// type : text=0, html=1, text+html=2
function mailer($fname, $fmail, $to, $subject, $content, $type=0, $file="", $cc="", $bcc="", $reply_to="")
{
    global $config;
    global $g5;

    // 메일발송 사용을 하지 않는다면
    if (!$config['cf_email_use']) return;

    if ($type != 1)
        $content = nl2br($content);

    $result = run_replace('mailer', $fname, $fmail, $to, $subject, $content, $type, $file, $cc, $bcc);
    
    if( is_array($result) && isset($result['return']) ){
        return $result['return'];
    }

    $mail_send_result = false;

    try {
        $mail = new PHPMailer(); // defaults to using php "mail()"
        $smtp = g5_smtp_setting();
        if ($smtp) {
            $mail->IsSMTP();
            $mail->Host = $smtp['host'];
            $mail->Port = (int) $smtp['port'];
            $mail->SMTPSecure = $smtp['secure'];
            $mail->Timeout = 10;

            if ($smtp['user'] !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $smtp['user'];
                $mail->Password = $smtp['password'];

                // 메일 서비스는 로그인한 계정이 아닌 주소로 보내는 메일을 거절한다. 계정 주소로 보내고 답장은 원래 보낸 사람이 받게 한다.
                $smtp_from = filter_var($smtp['user'], FILTER_VALIDATE_EMAIL) ? $smtp['user'] : $config['cf_admin_email'];
                if ($smtp_from && strcasecmp($smtp_from, $fmail) !== 0) {
                    if (!$reply_to) $reply_to = $fmail;
                    $fmail = $smtp_from;
                }
            }
        } elseif (defined('G5_SMTP') && G5_SMTP) {
            $mail->IsSMTP(); // telling the class to use SMTP
            $mail->Host = G5_SMTP; // SMTP server
            if(defined('G5_SMTP_PORT') && G5_SMTP_PORT)
                $mail->Port = G5_SMTP_PORT;
        }
        $mail->CharSet = 'UTF-8';
        // PHP 8.0부터 mail()은 직접 추가하는 To/Subject 헤더와 헤더-본문 구분에 CRLF를 사용한다.
        // PHPMailer 5.2 기본 줄바꿈(LF)과 섞이면 일부 MTA에서 헤더가 깨지므로 CRLF로 맞춘다.
        // mail.mixed_lf_and_crlf가 켜져 있으면 PHP가 LF를 사용하므로 기본값(LF)을 유지한다.
        if ($mail->Mailer === 'mail'
            && ((PHP_VERSION_ID >= 80000 && !ini_get('mail.mixed_lf_and_crlf')) || stripos(PHP_OS, 'WIN') === 0)) {
            $mail->LE = "\r\n";
        }
        $mail->From = $fmail;
        $mail->FromName = $fname;
        $mail->Subject = $subject;
        $mail->AltBody = ""; // optional, comment out and test
        $mail->msgHTML(g5_clean_url_html($content));
        $mail->addAddress($to);
        if ($cc)
            $mail->addCC($cc);
        if ($bcc)
            $mail->addBCC($bcc);
        if ($reply_to)
            $mail->addReplyTo($reply_to);
        //print_r2($file); exit;
        if ($file != "") {
            foreach ($file as $f) {
                $mail->addAttachment($f['path'], $f['name']);
            }
        }

        $mail = run_replace('mail_options', $mail, $fname, $fmail, $to, $subject, $content, $type, $file, $cc, $bcc);

        if (!($mail_send_result = $mail->send())) {
            throw new Exception($mail->ErrorInfo);
        }
        
    } catch (Exception $e) {
        error_log("Mail sending error: " . $e->getMessage());
    }

    run_event('mail_send_result', $mail_send_result, $mail, $to, $cc, $bcc);

    return $mail_send_result;
}

// 파일을 첨부함
function attach_file($filename, $tmp_name)
{
    // 서버에 업로드 되는 파일은 확장자를 주지 않는다. (보안 취약점)
    $dest_file = G5_DATA_PATH.'/tmp/'.str_replace('/', '_', $tmp_name);
    move_uploaded_file($tmp_name, $dest_file);
    $tmpfile = array("name" => $filename, "path" => $dest_file);
    return $tmpfile;
}