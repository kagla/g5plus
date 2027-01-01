<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 하단의 사업자정보. tail.php, shop/shop.tail.php, bottom.php 가 함께 쓴다.
// 입력은 관리자에서 한다. (쇼핑몰을 쓰면 쇼핑몰설정, 쓰지 않으면 기본환경설정의 사업자정보)

$company = get_company_info();
$company_labels = array(
    'company_name'       => '회사명',
    'company_owner'      => '대표',
    'company_addr'       => '주소',
    'company_saupja_no'  => '사업자등록번호',
    'company_tongsin_no' => '통신판매업신고번호',
    'company_buga_no'    => '부가통신사업신고번호',
    'company_tel'        => '전화',
    'company_fax'        => '팩스',
    'company_info_name'  => '개인정보보호책임자',
);

// 빈 항목은 이름까지 보여 주지 않는다.
$company_spans = '';
foreach ($company_labels as $key => $label) {
    if ($company[$key] !== '') $company_spans .= '<span>'.$label.' : '.get_text($company[$key]).'</span>'.PHP_EOL;
}

if ($company_spans !== '') echo '<p id="ft_company">'.PHP_EOL.$company_spans.'</p>'.PHP_EOL;

// 회사명이 없거나 예시 값이 남아 있으면 최고관리자에게만 입력할 곳을 알려 준다.
if (isset($is_admin) && $is_admin === 'super' && ($company['company_name'] === '' || $company !== get_company_info(false))) {
    echo '<p id="ft_company_admin"><a href="'.get_company_admin_url().'">'.($company['company_name'] === '' ? '사업자정보를 입력하세요' : '사업자정보에 남은 예시 값을 바꿔 주세요').'</a> (관리자에게만 보입니다)</p>'.PHP_EOL;
}
