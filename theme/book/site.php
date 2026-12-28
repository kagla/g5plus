<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 책방 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 첫 문장은 상품의 여분필드에 적는다. 1 첫 문장, 2 그다음 문장, 3 지은이, 4 나온 해, 5 책등 색(#f7cf46)
// 이어 쓰기 게시판의 분류는 첫 문장의 첫 낱말이다. 책을 더하면 게시판의 분류에도 그 낱말을 더한다.
return array(
    'icon_color'=> array('#1d1a17', '#f7cf46'),
    'name'      => '첫줄',
    'slogan'    => '첫 문장으로 고르는 책방',
    'tel'       => '02-000-1918',
    'email'     => 'hello@example.com',
    'address'   => '서울 종로구 누하동 000',
    'near'      => '경복궁역 2번 출구에서 걸어서 8분',
    'map'       => array('query' => '경복궁역', 'station' => '경복궁역 2번 출구', 'marks' => array('통인시장', '수성동계곡', '사직공원'), 'roads' => array('자하문로', '필운대로')),
    'ways'      => array('지하철' => '3호선 경복궁역 2번 출구에서 걸어서 8분', '버스' => '통인시장 정류장에서 내려 골목으로 2분', '주차' => '자리가 없습니다. 사직공원 주차장이 가깝습니다'),
    'owner_word'=> '주인', 'owner' => '한문장', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매 2026-서울종로-0000', 'open_word' => '여는',
    'hours'     => array(array('수요일–금요일', array(3, 4, 5), '12:00', '21:00'), array('주말', array(0, 6), '11:00', '19:00'), array('월·화요일', array(1, 2), '', '')),
    'hours_note'=> '수요일은 낭독이 끝날 때까지 엽니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('첫줄' => 'about', '수요일 낭독' => 'night', '오시는 길' => 'location'),
    'shop_name' => '책', 'shop_lead' => '첫 문장이 좋은 책만 둡니다.',
    'form'      => array(
        'page' => 'join', 'board' => 'inquiry', 'button' => '낭독 자리 잡기', 'send' => '신청하기', 'subject' => '수요일 낭독',
        'note' => '하루 안에 문자로 답해 드립니다. 책은 책방에 있는 것을 같이 봅니다.',
        'fields' => array(
            array('오실 날', 'date', '', true), array('몇 분이세요', 'pick', array('혼자', '둘', '셋'), true), array('읽기', 'pick', array('한 쪽 읽을게요', '여러 쪽 좋아요', '듣기만 할게요'), true),
            array('하고 싶은 말', 'area', '예) 목소리가 작은데 괜찮을까요?'),
        ),
    ),
    'home'      => array(
        'ask'     => array('다음 문장은 어느 것일까요?', '하나만 진짜입니다. 나머지는 손님이 썼습니다.'),
        'wrong'   => '님이 썼습니다', // 손님 이름 뒤에 붙는 말
        'write'   => array('나라면 이렇게 잇겠습니다', '여기에 적은 문장이 다음 손님을 속입니다.'),
        'fake'    => array('진짜 같은 가짜', '손님이 이어 쓴 문장 가운데 추천을 많이 받은 것입니다.'),
        'books'   => array('답부터 보셔도 됩니다', '1918년에서 1938년 사이에 나온 열여덟 권입니다.'),
        'gift'    => array('제목은 비밀로', '첫 문장만 적어 싸 드립니다.'),
        'night'   => array('week' => 3, 'time' => '저녁 일곱 시 반', 'text' => '여덟 명이 한 쪽씩 돌아가며 소리 내어 읽습니다. 듣기만 하셔도 됩니다.'), // week : 낭독하는 요일(0 일요일)
        'read'    => array('읽고 온 사람들', '낭독이 끝난 밤에 남긴 글입니다.'),
    ),
    'faq'       => array(
        array('왜 첫 문장인가요?', '표지는 만든 사람이 고르고 첫 문장은 쓴 사람이 고릅니다. 저희는 쓴 사람 쪽을 봅니다.'),
        array('옛날 책만 있나요?', '지금은 그렇습니다. 지은이가 돌아가신 지 오래되어 누구나 옮겨 적고 이어 쓸 수 있는 글만 골랐습니다.'),
        array('종이로 싼 책은 바꿀 수 있나요?', '뜯지 않으셨다면 한 달 안에 바꿔 드립니다. 이미 있는 책이었다면 뜯으셨어도 바꿔 드립니다.'),
        array('이어 쓴 문장은 어떻게 쓰이나요?', '첫 화면에서 진짜 문장과 섞여 나옵니다. 이름은 누가 그 문장을 고른 다음에 보입니다.'),
        array('낭독은 처음인데요', '첫날에는 듣기만 하는 분이 절반입니다. 물과 귤이 있습니다.'),
    ),
    'menus' => array(
        array('이어 쓰기', 'board:next'), array('읽고 온 사람들', 'board:read'),
        array('수요일 낭독', 'night', array(array('수요일 낭독', 'night'), array('자리 잡기', 'join'), array('신청 확인', 'board:inquiry'))),
        array('첫줄', 'about', array(array('첫줄', 'about'), array('오시는 길', 'location'), array('자주 묻는 질문', 'faq'), array('소식', 'board:notice'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'next' => array('이어 쓰기', 'talk', '박제가|새침하게|오늘도|꽃다지|질그릇이|여름장이란|장인님|산골에|어서|해는|뭐|가을이|그것이|그믐|아이구|스물세|덜컹덜컹|우리', array(), array('bo_use_good' => 1)), 'read' => array('읽고 온 사람들', 'talk'), 'inquiry' => array('신청 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '서서 한 줄 읽어 보는 책방', 'lead' => '제목은 나중에 보셔도 됩니다.', 'sections' => array(
            array('type' => 'text', 'text' => array('책방에 오신 분들은 책을 꺼내 첫 장을 폅니다. 한 줄을 읽고 도로 꽂거나, 들고 계산대로 옵니다. 십 년 동안 그 모습을 보다가 책등에 제목 대신 첫 낱말을 적기로 했습니다.', '잘 팔리는 책을 앞에 두지 않습니다. 첫 문장을 읽고 고르시면 됩니다.')),
            array('type' => 'steps', 'title' => '책을 고르는 법', 'class' => 'is_soft', 'items' => array(array('뽑기', '첫 낱말이 마음에 드는 책을 뽑습니다.'), array('잇기', '다음 문장을 혼자 생각해 봅니다.'), array('펴기', '생각과 다르면 그 책입니다.'))),
        )),
        'night' => array('title' => '수요일 낭독', 'lead' => '저녁 일곱 시 반, 여덟 자리.', 'sections' => array(
            array('type' => 'table', 'head' => array('시각', '하는 일'), 'rows' => array(array('7시 30분', '첫 문장을 다 같이 한 번 읽습니다'), array('7시 40분', '한 쪽씩 돌아가며 읽습니다. 넘기고 싶으면 옆 사람을 보시면 됩니다'), array('8시 40분', '귤을 먹습니다'), array('9시', '마지막 문장을 다 같이 읽고 닫습니다')), 'note' => '참가비 5,000원. 그날 책을 사시면 받지 않습니다.'),
            array('type' => 'cta', 'text' => '이번 수요일에 오시겠어요?'),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'join' => array('title' => '낭독 자리 잡기', 'lead' => '목소리가 작아도 괜찮습니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
