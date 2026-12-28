<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 예시 자료 넣기와 테마 미리보기에서 쓰는 상품. cates : 분류 번호 => 이름, items : 상품코드, 분류, 이름, 짧은 설명, 상세 설명, 판매가격, 사진 이름(img 폴더의 webp), 더 적을 칸
return array(
    'cates' => array('10' => '원두', '20' => '드립백', '30' => '도구', '40' => '선물'),
    'items' => array(
        array('1790000001', '10', '아침 일곱 시', '자스민과 복숭아 향이 납니다. 92도 물로 내려 60도에서 드세요. 200g.', '', 17000, array('beans', 'dripper'), array('it_type1' => 1, 'it_type3' => 1, 'it_type4' => 1, 'it_origin' => '에티오피아 예가체프', 'it_1' => '9,8,6,2,3,6', 'it_1_subj' => '맛')),
        array('1790000002', '10', '오후 세 시', '캐러멜과 사과 맛. 우유를 넣어도 좋습니다. 200g.', '', 15000, array('machine', 'beans'), array('it_type1' => 1, 'it_type3' => 1, 'it_type4' => 1, 'it_origin' => '콜롬비아 우일라', 'it_1' => '6,5,9,4,6,6', 'it_1_subj' => '맛')),
        array('1790000003', '10', '밤 열 시', '카카오와 구운 아몬드 맛이 나고, 마시고도 잘 잡니다. 200g.', '', 16000, array('cup', 'beans'), array('it_type1' => 1, 'it_type2' => 1, 'it_type3' => 1, 'it_type5' => 1, 'it_cust_price' => 18000, 'it_origin' => '디카페인 블렌드', 'it_1' => '5,2,7,6,9,8', 'it_1_subj' => '맛')),
        array('1790000004', '20', '하루 세 번 드립백 9개', '아침, 오후, 밤에 마실 드립백이 세 개씩 들어 있습니다.', '', 14500, array('drip', 'table'), array('it_type1' => 1, 'it_type2' => 1, 'it_type4' => 1, 'it_type5' => 1, 'it_cust_price' => 16500)),
        array('1790000005', '30', '세라믹 드리퍼', '물이 천천히 내려오는 한 줄 구멍 드리퍼입니다. 두 잔까지 내립니다.', '', 32000, array('dripper', 'drip'), array('it_type2' => 1, 'it_type3' => 1)),
        array('1790000006', '40', '집들이 상자', '원두 한 봉지와 드립백, 온도계가 들어 있습니다.', '', 39000, array('counter', 'table'), array('it_type2' => 1, 'it_type3' => 1, 'it_type5' => 1, 'it_cust_price' => 43000)),
    ),
);
