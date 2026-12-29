<?php
$sub_menu = '400435';
include_once('./_common.php');
require_once(G5_LIB_PATH.'/shop_claim.lib.php');

auth_check_menu($auth, $sub_menu, 'w');

check_admin_token();

if (get_config_extra() === false || !shop_claim_ready())
    alert('DB업그레이드를 먼저 해 주십시오.', './claimconfig.php');

$number = function ($name, $min, $max) {
    return max($min, min($max, (int)preg_replace('/\D/', '', shop_claim_post($name, 12))));
};
set_config_extra(array(
    'shop_claim_use'          => empty($_POST['use']) ? 0 : 1,
    'shop_claim_days'         => $number('days', 7, 365),
    'shop_claim_return_fee'   => $number('return_fee', 0, 1000000),
    'shop_claim_exchange_fee' => $number('exchange_fee', 0, 1000000),
    'shop_claim_address'      => shop_claim_post('address', 250),
));

goto_url('./claimconfig.php');
