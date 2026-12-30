<?php
if (!defined('_GNUBOARD_')) exit;

// 결제사가 승인한 결제수단이 주문서에서 고른 결제수단과 같은 종류인지 확인한다.
// 카드·간편결제·전용 간편결제는 결제창에서 서로 바뀔 수 있어 한 종류로 본다.
function shop_pg_method_matches($settle_case, $paid_method)
{
    $card = array('신용카드', '카드', '간편결제', '삼성페이', 'lpay', 'inicis_kakaopay');
    $kind = function ($method) use ($card) {
        if (!is_string($method)) return '';
        return in_array($method, $card, true) ? '카드' : $method;
    };
    return $kind($settle_case) !== '' && $kind($settle_case) === $kind($paid_method);
}

// KCP 승인 응답으로 실제 결제수단을 정한다. 모르는 코드는 null로 두어 다른 확인에 맡긴다.
function shop_pg_kcp_paid_method($res_cd, $pay_method)
{
    if ($res_cd === 'V000') return '가상계좌';
    $methods = array('PACA' => '신용카드', 'PAKM' => '간편결제', 'PANP' => '간편결제',
        'PABK' => '계좌이체', 'PAVC' => '가상계좌', 'PAMC' => '휴대폰');
    return is_string($pay_method) && isset($methods[$pay_method]) ? $methods[$pay_method] : null;
}

// KCP 결제창이 돌려준 결제수단이 주문서에서 고른 것과 같은지 승인을 요청하기 전에 확인한다.
function shop_pg_kcp_mask_matches($settle_case, $mask)
{
    $masks = array('신용카드' => '100000000000', '간편결제' => '100000000000',
        '계좌이체' => '010000000000', '가상계좌' => '001000000000', '휴대폰' => '000010000000');
    return is_string($settle_case) && isset($masks[$settle_case]) && $mask === $masks[$settle_case];
}

// 승인 응답 중 검증에 필요한 카드 정보만 보존한다. 인증 토큰과 카드번호는 저장하지 않는다.
function shop_pg_approval_card_fields($pg)
{
    $fields = array(
        'kcp' => array('card_cd', 'card_name', 'quota', 'noinf'),
        'kcp_rest' => array('card_cd', 'card_name', 'quota', 'noinf'),
        'inicis_pc' => array('CARD_Code', 'CARD_Quota', 'CARD_Interest'),
        'inicis_mobile' => array('P_FN_CD1', 'P_CARD_ISSUER_CODE', 'P_RMESG2', 'P_CARD_INTEREST'),
        'inicis_pro' => array('P_FN_CD1', 'P_CARD_ISSUER_CODE', 'P_CARD_ISSUER_NAME', 'P_CARD_QUOTA', 'P_CARD_INTEREST'),
        'lg' => array('LGD_FINANCECODE', 'LGD_FINANCENAME', 'LGD_CARDINSTALLMONTH', 'LGD_CARDNOINTYN'),
        'nicepay' => array('CardCode', 'CardName', 'CardQuota', 'CardInterest', 'CardCl'),
        'toss' => array('issuerCode', 'acquirerCode', 'installmentPlanMonths', 'isInterestFree', 'interestPayer')
    );
    return isset($fields[$pg]) ? $fields[$pg] : array();
}

function shop_pg_approval_card_data($pg, $response)
{
    if (!is_array($response)) return array();
    if ($pg === 'toss') $response = isset($response['card']) && is_array($response['card']) ? $response['card'] : array();
    $card = array();
    foreach (shop_pg_approval_card_fields($pg) as $field) {
        if (array_key_exists($field, $response) && is_scalar($response[$field])) {
            $value = is_bool($response[$field]) ? $response[$field] : substr((string) $response[$field], 0, 100);
            // 구형 PG의 한글 인코딩 오류가 할부/무이자 응답 전체를 누락시키지 않게 한다.
            if (json_encode($value) !== false) $card[$field] = $value;
        }
    }
    return $card;
}

function shop_pg_approval_log($pg, $oid, $tid, $amount, $code, $response)
{
    if (!shop_pg_approval_card_fields($pg) || !is_scalar($oid) || !is_scalar($tid) ||
        !preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', (string) $oid) || (string) $tid === '') return false;
    $table = G5_SHOP_TABLE_PREFIX.'pg_approval_log';
    $card = json_encode(shop_pg_approval_card_data($pg, $response));
    if ($card === false) return false;
    $device = function_exists('is_mobile') && is_mobile() ? 'MOBILE' : 'PC';
    $values = array($pg, (string) $oid, substr((string) $tid, 0, 200), $device, (string)(int)$amount, substr((string)$code,0,20), $card);
    foreach ($values as $i => $value) $values[$i] = "'".sql_escape_string($value)."'";
    $result = sql_query("INSERT INTO `$table` (pg,oid,tid,device,amount,result_code,card_info,created_at) VALUES (".implode(',', $values).",'".G5_TIME_YMDHIS."')", false);
    if (!$result) error_log('PG approval log write failed: '.$pg.' oid='.(string)$oid.'; check DB upgrade');
    return (bool) $result;
}

function shop_pg_approval_admin_rows($oid)
{
    $table = G5_SHOP_TABLE_PREFIX.'pg_approval_log';
    $result = sql_query("SELECT pg,device,amount,result_code,card_info,created_at FROM `$table` WHERE oid='".sql_escape_string($oid)."' ORDER BY id DESC LIMIT 20", false);
    if (!$result) return array();
    $rows = array();
    while ($row = sql_fetch_array($result)) $rows[] = $row;
    return $rows;
}
