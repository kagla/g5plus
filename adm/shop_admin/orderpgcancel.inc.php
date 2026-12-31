<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 주문 한 건의 결제를 PG에서 모두 취소한다. 주문 상태 변경과 고객 신청 환불에서 함께 쓴다.
// 받는 값: $od(주문), $inicis_pro_cancel_preprocessed(PRO 취소를 이미 했으면 true)
// 돌려주는 값: $pg_res_cd, $pg_res_msg (둘 다 비어 있으면 성공)
switch($od['od_pg']) {
    case 'lg':
        include_once(G5_SHOP_PATH.'/settle_lg.inc.php');

        $LGD_TID = $od['od_tno'];

        $xpay = new XPay($configPath, $CST_PLATFORM);

        // Mert Key 설정
        $xpay->set_config_value('t'.$LGD_MID, $config['cf_lg_mert_key']);
        $xpay->set_config_value($LGD_MID, $config['cf_lg_mert_key']);

        $xpay->Init_TX($LGD_MID);

        $xpay->Set('LGD_TXNAME', 'Cancel');
        $xpay->Set('LGD_TID', $LGD_TID);

        if ($xpay->TX()) {
            $res_cd = $xpay->Response_Code();
            if($res_cd != '0000' && $res_cd != 'AV11') {
                $pg_res_cd = $res_cd;
                $pg_res_msg = $xpay->Response_Msg();
            }
        } else {
            $pg_res_cd = $xpay->Response_Code();
            $pg_res_msg = $xpay->Response_Msg();
        }
        break;
    case 'toss':
        $cancel_msg = '쇼핑몰 운영자 승인 취소';
        include_once(G5_SHOP_PATH.'/toss/toss_cancel.php');
        break;
    case 'inicis':
        include_once(G5_SHOP_PATH.'/settle_inicis.inc.php');
        $cancel_msg = '쇼핑몰 운영자 승인 취소';

        if ($inicis_pro_cancel_preprocessed) {
            $result = array('resultCode' => '00', 'resultMsg' => 'INIpay PRO PG 취소 선처리 완료');
        } else {
            $args = array(
                'paymethod' => get_type_inicis_paymethod($od['od_settle_case']),
                'tid' => $od['od_tno'],
                'msg' => $cancel_msg
            );

            $response = inicis_tid_cancel($args);
            $result = json_decode($response, true);
        }

        if (isset($result['resultCode'])) {
            if ($result['resultCode'] != '00') {
                $pg_res_cd = $result['resultCode'];
                $pg_res_msg = $result['resultMsg'];
            }
        } else {
            $pg_res_cd = '';
            $pg_res_msg = 'curl 로 데이터를 받지 못했습니다.';
        }

        break;
    case 'nicepay':
        include_once(G5_SHOP_PATH.'/settle_nicepay.inc.php');
        $cancel_msg = '쇼핑몰 운영자 승인 취소';
        
        $tno = $od['od_tno'];
        
        $cancelAmt = (int)$od['od_receipt_price'];
        if($od['od_settle_case'] == '가상계좌' && $od['od_status'] == '주문' && $cancelAmt == 0)
            $cancelAmt = (int)$od['od_misu'];

        // 0:전체 취소, 1:부분 취소(별도 계약 필요)
        $partialCancelCode = 0;

        if($cancelAmt <= 0) {
            $pg_res_cd = 'NO_CANCEL_AMT';
            $pg_res_msg = '취소 요청금액이 없습니다.';
            break;
        }

        include G5_SHOP_PATH.'/nicepay/cancel_process.php';

        if (isset($result['ResultCode'])) {
            // 실패했다면
            if (! in_array($result['ResultCode'], array('2001', '2211'), true)) {
                $pg_res_cd = $result['ResultCode'];
                $pg_res_msg = $result['ResultMsg'];
            }
        } else {
            $pg_res_cd = '';
            $pg_res_msg = 'curl 로 데이터를 받지 못하거나 통신에 실패했습니다.';
        }

        break;
    case 'KAKAOPAY':
        $pg_res_cd = 'SIRK_RETIRED';
        $pg_res_msg = 'SIRK 전용 카카오페이는 이니시스 상점관리자에서 취소해 주십시오.';
        break;
    default:
        include_once(G5_SHOP_PATH.'/settle_kcp.inc.php');
        require_once(G5_SHOP_PATH.'/kcp/pp_ax_hub_lib.php');

        // locale ko_KR.euc-kr 로 설정
        setlocale(LC_CTYPE, 'ko_KR.euc-kr');

        $c_PayPlus = new C_PP_CLI_T;

        $c_PayPlus->mf_clear();
        
        $ordr_idxx = $od['od_id'];
        $tno = $od['od_tno'];
        $tran_cd = '00200000';
        $cancel_msg = iconv_euckr('쇼핑몰 운영자 승인 취소');
        $cust_ip = $_SERVER['REMOTE_ADDR'];
        // 입금 전 에스크로 가상계좌는 발급취소(STE5)로 닫는다.
        $bSucc_mod_type = !empty($od['od_escrow']) && $od['od_settle_case'] === '가상계좌' ? "STE5" : "STSC";

        $c_PayPlus->mf_set_modx_data( "tno",      $tno                         );  // KCP 원거래 거래번호
        $c_PayPlus->mf_set_modx_data( "mod_type", $bSucc_mod_type              );  // 원거래 변경 요청 종류
        $c_PayPlus->mf_set_modx_data( "mod_ip",   $cust_ip                     );  // 변경 요청자 IP
        $c_PayPlus->mf_set_modx_data( "mod_desc", $cancel_msg );  // 변경 사유

        $c_PayPlus->mf_do_tx( $tno,  $g_conf_home_dir, $g_conf_site_cd,
                              $g_conf_site_key,  $tran_cd,    "",
                              $g_conf_gw_url,  $g_conf_gw_port,  "payplus_cli_slib",
                              $ordr_idxx, $cust_ip, "3" ,
                              0, 0, $g_conf_key_dir, $g_conf_log_dir);

        $res_cd  = $c_PayPlus->m_res_cd;
        $res_msg = $c_PayPlus->m_res_msg;

        if($res_cd != '0000') {
            $pg_res_cd = $res_cd;
            $pg_res_msg = iconv_utf8($res_msg);
        }

        // locale 설정 초기화
        setlocale(LC_CTYPE, '');
        break;
}
