<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 미용실 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'icon_color'=> array('#1d1a1f', '#f3e7ff'),
    'name'      => '한올미용실',
    'slogan'    => '한 올씩 보고 결대로 자르는 미용실',
    'tel'       => '02-000-2323',
    'email'     => 'hello@example.com',
    'address'   => '서울 용산구 한남대로 000, 2층',
    'near'      => '한강진역 2번 출구에서 걸어서 6분',
    'map'       => array('query' => '한강진역', 'station' => '한강진역 2번 출구', 'marks' => array('공영주차장', '한남초등학교', '빵집'), 'roads' => array('한남대로', '이태원로')),
    'ways'      => array('지하철' => '6호선 한강진역 2번 출구에서 걸어서 6분', '버스' => '한남동 정류장에서 1분', '주차' => '건물 뒤 두 대, 시술하시는 동안 무료'),
    'owner_word'=> '원장', 'owner' => '한올', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매업신고 0000-서울용산-0000', 'open_word' => '여는',
    'hours'     => array(array('평일', array(1, 3, 4, 5), '10:30', '20:00'), array('주말', array(0, 6), '10:00', '18:00'), array('화요일', array(2), '', '')),
    'hours_note'=> '마지막 예약은 닫기 두 시간 전까지 받습니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '유튜브' => 'https://www.youtube.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('한올' => 'about', '시술과 비용' => 'price', '오시는 길' => 'location'),
    'shop_name' => '집에서 돌보기', 'shop_lead' => '저희가 쓰는 것만 팝니다. 다 쓴 병을 가져오시면 20% 싸게 채워 드립니다.',
    'form'      => array(
        'page' => 'reserve', 'board' => 'inquiry', 'button' => '예약하기', 'send' => '예약 신청하기', 'subject' => '예약 신청',
        'note' => '한 시간 안에 문자로 시간을 정해 드립니다.',
        'fields' => array(
            array('무엇을 하세요', 'pick', array('커트', '펌', '염색', '두피 돌봄', '상담만'), true), array('머리 길이', 'pick', array('짧은 머리', '어깨', '긴 머리')), array('오실 날', 'date', '', true), array('시간', 'pick', array('오전', '낮', '저녁')),
            array('최근 1년에 한 시술', 'text', '예) 6월에 탈색 한 번'), array('바라는 모습', 'area', '예) 아침에 말리기만 해도 되는 머리였으면 좋겠어요.'),
        ),
    ),
    'home'      => array(
        // 맨 위: 머리 양쪽에 크게 놓이는 글(| 로 왼쪽과 오른쪽을 나눈다)과 그 아래 글
        'title'  => '한 올|한 올', 'lead' => '결을 보고, 결대로 자릅니다',
        // 스크롤하면 바뀌는 머리 모양: 이름(생머리, 웨이브, 곱슬, 단발 가운데서), 시술 이름, 걸리는 시간, 값, 상품 분류의 어울리는 상품은 상품의 여분필드1에 같은 이름을 적는다
        'looks'  => array(
            array('생머리', '매직', '120분', '150,000원부터', '#2b1d1a,#6a4a3c,#eadfd6'),
            array('웨이브', '굵은 펌', '150분', '130,000원부터', '#4a2a1b,#b0703f,#f3e3cf'),
            array('곱슬', '젤리 펌', '180분', '160,000원부터', '#5a1e14,#d9633a,#ffe0cf'),
            array('단발', '커트', '50분', '45,000원', '#26222b,#6b5f7d,#e6e0f2'),
        ),
        // 눌러서 바꿔 보는 염색: 이름, 뿌리색, 끝색, 바탕색
        'colors' => array(array('장미', '#8a2a4a', '#f58fae', '#ffe2ea'), array('먹색', '#141217', '#3a3543', '#e9e8ee'), array('초코', '#33201a', '#7d5140', '#f0e4dc'), array('구리', '#6b2412', '#e27a3f', '#ffe3d0'), array('벌꿀', '#7a5220', '#f0c878', '#fff1d2'), array('재', '#5a5c63', '#c9ccd3', '#eceef1'), array('풀잎', '#1f4a3c', '#6fbf9a', '#ddf3e8'), array('바다', '#1b3a6b', '#6fa5ee', '#dfeafc')),
        'dye'    => array('염색', '90분', '110,000원부터'),
        // 시술과 비용: 이름, 설명, 값(짧은 머리, 어깨, 긴 머리)
        'price'  => array(array('커트', '감고 말리는 것까지', 45000, 45000, 50000), array('매직', '뿌리부터 끝까지', 120000, 150000, 190000), array('굵은 펌', '아침에 말리기만 하면 되는', 110000, 130000, 170000), array('젤리 펌', '손으로 하나씩 마는', 130000, 160000, 210000), array('염색', '두피 보호 먼저', 90000, 110000, 150000), array('두피 돌봄', '현미경으로 보고 시작', 60000, 60000, 60000)),
        'style'  => array('다녀간 머리', '손님이 직접 올려 주신 사진입니다.'),
        'ask'    => '머리 고민,<br>먼저 물어보세요',
        'last'   => '자를까 말까',
    ),
    'faq'       => array(
        array('얼마나 걸리나요?', '커트는 50분, 펌은 두 시간 반에서 세 시간입니다. 한 시간에 한 분만 받아서 기다리지 않으십니다.'),
        array('탈색한 머리도 펌이 되나요?', '머리카락 상태를 보고 정합니다. 끊어질 것 같으면 하지 않습니다.'),
        array('마음에 들지 않으면요?', '일주일 안에 오시면 다시 잘라 드립니다. 돈은 받지 않습니다.'),
        array('아이도 되나요?', '네. 의자가 무서운 아이는 바닥에 앉아서 자릅니다.'),
        array('예약을 바꾸고 싶어요', '하루 전까지는 문자 한 통이면 됩니다.'),
    ),
    'menus' => array(
        array('한올', 'about', array(array('한올', 'about'), array('오시는 길', 'location'), array('소식', 'board:notice'))), array('시술과 비용', 'price', array(array('시술과 비용', 'price'), array('자주 묻는 질문', 'faq'))),
        array('다녀간 머리', 'board:style'), array('머리 고민', 'board:ask'), array('예약', 'reserve', array(array('예약하기', 'reserve'), array('예약 확인', 'board:inquiry'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'style' => array('다녀간 머리', 'photo', '커트|펌|염색'), 'ask' => array('머리 고민', 'talk', '두피|손상|스타일|아이'), 'inquiry' => array('예약 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '한 시간에 한 분', 'lead' => '옆자리가 없는 미용실입니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'cut', 'side' => 'top', 'text' => array('머리카락은 자라는 방향이 사람마다 다릅니다. 가마의 위치, 목덜미의 결, 귀 뒤의 숱을 먼저 봅니다.', '결을 거스르지 않고 자르면 한 달이 지나도 모양이 남습니다. 그래서 자르는 시간보다 보는 시간이 깁니다.')),
            array('type' => 'people', 'title' => '자르는 사람', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '한올', 'role' => '원장, 커트', 'text' => '말을 많이 걸지 않습니다.'), array('img' => '', 'name' => '고은결', 'role' => '펌', 'text' => '아침에 십 분을 돌려드리겠습니다.'), array('img' => '', 'name' => '차분한', 'role' => '염색, 두피', 'text' => '색보다 두피가 먼저입니다.'))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'price' => array('title' => '시술과 비용', 'lead' => '머리 길이로 나누고, 더 받지 않습니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('시술', '짧은 머리', '어깨', '긴 머리'), 'rows' => array(array('커트', '45,000원', '45,000원', '50,000원'), array('매직', '120,000원', '150,000원', '190,000원'), array('굵은 펌', '110,000원', '130,000원', '170,000원'), array('젤리 펌', '130,000원', '160,000원', '210,000원'), array('염색', '90,000원', '110,000원', '150,000원'), array('두피 돌봄', '60,000원', '60,000원', '60,000원')), 'note' => '펌과 염색에는 커트가 들어 있습니다.'),
            array('type' => 'items', 'title' => '집에서 돌보기', 'class' => 'is_soft', 'count' => 4, 'more' => '모두 보기'),
        )),
        'reserve' => array('title' => '예약하기', 'lead' => '한 시간 안에 문자를 드립니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
