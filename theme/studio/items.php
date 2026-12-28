<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 예시 자료 넣기와 테마 미리보기에서 쓰는 상품. cates : 분류 번호 => 이름, items : 상품코드, 분류, 이름, 짧은 설명, 상세 설명, 판매가격, 사진 이름(img 폴더의 webp), 더 적을 칸
return array(
    'cates' => array('10' => '액자', '20' => '앨범', '30' => '인화', '40' => '선물'),
    'items' => array(
        array('1790000201', '10', '작은 액자', '책상이나 선반에 세우는 단풍나무 액자입니다.', '', 28000, array('g_small', 'kid'), array('it_type2' => 1, 'it_type3' => 1, 'it_1' => '30x21', 'it_1_subj' => '크기')),
        array('1790000202', '10', '벽 액자', '검은 무광 테에 흰 여백을 두릅니다. 못 하나로 겁니다.', '', 85000, array('g_wall', 'sea'), array('it_type1' => 1, 'it_type2' => 1, 'it_type4' => 1, 'it_1' => '60x40', 'it_1_subj' => '크기')),
        array('1790000203', '10', '거실 액자', '여백 없이 가득 채운 큰 액자입니다. 걸어 드리러 가기도 합니다.', '', 160000, array('g_big', 'family'), array('it_type1' => 1, 'it_type2' => 1, 'it_type5' => 1, 'it_cust_price' => 180000, 'it_1' => '90x60', 'it_1_subj' => '크기')),
        array('1790000204', '20', '열두 장 앨범', '두꺼운 종이에 바로 인화해 활짝 펼쳐집니다.', '', 120000, array('g_album', 'hug'), array('it_type1' => 1, 'it_type3' => 1, 'it_type4' => 1)),
        array('1790000205', '20', '손바닥 앨범', '할머니 댁에 하나, 사무실에 하나. 천으로 싼 작은 앨범입니다.', '', 45000, array('g_palm', 'couple'), array('it_type2' => 1, 'it_type3' => 1)),
        array('1790000206', '30', '흑백 인화 세 장', '암실에서 한 장씩 손으로 인화합니다. 두 주 걸립니다.', '', 48000, array('g_print', 'old'), array('it_type3' => 1, 'it_type4' => 1, 'it_type5' => 1, 'it_cust_price' => 54000)),
        array('1790000207', '40', '촬영 선물 카드', '어떤 촬영에나 쓸 수 있습니다. 받은 날부터 1년.', '', 100000, array('g_card', 'finder'), array('it_type1' => 1, 'it_type2' => 1, 'it_type3' => 1)),
    ),
);
