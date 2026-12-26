<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 자전거 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'icon_color'=> array('#e5431f', '#ffffff'),
    'name'      => '한바퀴',
    'slogan'    => '조립하고, 고치고, 같이 타는 자전거 가게',
    'tel'       => '02-000-2828',
    'email'     => 'hello@example.com',
    'address'   => '서울 광진구 강변북로 000, 1층',
    'near'      => '뚝섬유원지역 3번 출구에서 걸어서 5분',
    'map'       => array('query' => '뚝섬유원지역', 'station' => '뚝섬유원지역 3번 출구', 'marks' => array('뚝섬한강공원', '자양시장', '편의점'), 'roads' => array('강변북로', '능동로')),
    'ways'      => array('자전거' => '한강 자전거길 뚝섬 나들목에서 올라오면 바로 보입니다', '지하철' => '7호선 뚝섬유원지역 3번 출구에서 걸어서 5분', '주차' => '자전거는 스무 대, 자동차는 한 대'),
    'owner_word'=> '대표', 'owner' => '한바퀴', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매업 제0000-서울광진-0000호', 'open_word' => '여는',
    'hours'     => array(array('평일', array(2, 3, 4, 5), '10:00', '20:00'), array('주말', array(0, 6), '08:00', '19:00'), array('월요일', array(1), '', '')),
    'hours_note'=> '비 오는 날은 고치는 손님만 받습니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '유튜브' => 'https://www.youtube.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('한바퀴' => 'about', '정비 값' => 'price', '오시는 길' => 'location'),
    'shop_name' => '자전거와 부품', 'shop_lead' => '조립은 값에 들어 있습니다. 부품만 사셔도 가게에서 달아 드립니다.',
    'form'      => array(
        'page' => 'repair', 'board' => 'inquiry', 'button' => '정비 예약', 'send' => '정비 예약하기', 'subject' => '정비 예약',
        'note' => '두 시간 안에 문자로 시간을 알려 드립니다.',
        'fields' => array(
            array('어디가 이상한가요', 'pick', array('바퀴', '브레이크', '변속', '체인', '잘 모르겠어요')), array('언제부터인가요', 'text', '예) 지난주에 넘어진 뒤로'), array('오실 날', 'date'), array('자전거 종류', 'text', '예) 생활 자전거, 로드'),
            array('하고 싶은 말', 'area', '예) 오르막에서 딸깍 소리가 나요.'),
        ),
    ),
    'home'      => array(
        'title'  => '흩어진 것을<br>한 대로', 'lead' => '내려 보세요. 조립해서 태워 드립니다.',
        // 스크롤하면 차례로 붙는 것: 이름, 설명, 상품 분류 번호. 분류에서 여분필드1에 모양과 색을 적은 상품이 나온다. 여분필드2에는 뼈대의 배경색(밝은 화면,어두운 화면)을 적는다.
        // 모양은 뼈대 frame, 바퀴 wall, 손잡이 flat(일자) drop(아래로 굽은) swept(뒤로 흐르는), 등 lamp star(별 무늬). 적는 법: flat,#20242b
        'parts'  => array(
            'frame' => array('뼈대부터 세웁니다', '색을 누르면 바로 칠해집니다.', '10'),
            'wheel' => array('바퀴를 끼웁니다', '살 스물여덟 개를 하나씩 당겨 똑바로 돌게 합니다.', '20'),
            'bar'   => array('손잡이를 답니다', '안장과 한 벌입니다. 허리가 편한 쪽으로 고르세요.', '30'),
            'lamp'  => array('해가 지면 켭니다', '누르면 앞길을 비추는 빛이 달라집니다.', '40'),
        ),
        'road'   => array('달린 길 쓰기'),
        'end'    => array('다 왔습니다', '타던 그대로 담으시면 사흘 안에 조립해 둡니다.'),
        'fit'    => array('height' => 172, 'note' => '다리 길이에 따라 1~2cm 달라집니다. 가게에 오시면 재 드립니다.'),
        'fix'    => array('고친 자전거', '맡기신 날부터 찾아가신 날까지 적어 둡니다.'),
        'price'  => array('정비 값', '부품값은 따로 받습니다. 여기 없는 것은 먼저 여쭤보고 고칩니다.'),
        'ask'    => array('물어보세요', '정비하는 사람이 직접 답합니다.'),
        'last'   => array('덜컹거리면<br>들르세요', '공기는 그냥 넣어 드립니다.'),
    ),
    // 정비 값: 하는 일, 값(원, 0 은 받지 않음), 걸리는 시간
    'prices'    => array(array('공기 넣기', 0, '1분'), array('구멍 난 바퀴 때우기', 8000, '15분'), array('튜브 바꾸기', 12000, '20분'), array('브레이크 맞추기', 10000, '20분'), array('변속 맞추기', 15000, '30분'), array('체인 닦고 기름칠', 20000, '40분'), array('휜 바퀴 바로잡기', 25000, '하루'), array('모두 풀어 다시 조립', 150000, '사흘')),
    'faq'       => array(
        array('다른 데서 산 자전거도 고쳐 주나요?', '네. 어디서 사셨는지는 여쭤보지 않습니다.'),
        array('조립은 얼마나 걸리나요?', '사흘입니다. 다 되면 사진을 보내 드립니다.'),
        array('집으로 보내 주시나요?', '서울은 직접 타고 가서 드립니다. 다른 곳은 앞바퀴만 뺀 채로 상자에 담아 보냅니다.'),
        array('타 보고 살 수 있나요?', '한강까지 한 바퀴 돌고 오세요. 신분증만 맡겨 주시면 됩니다.'),
        array('산 뒤에도 봐 주시나요?', '1년 동안 브레이크와 변속은 그냥 맞춰 드립니다.'),
    ),
    'menus' => array(
        array('한바퀴', 'about', array(array('한바퀴', 'about'), array('오시는 길', 'location'), array('소식', 'board:notice'))), array('달린 길', 'board:road'), array('고친 자전거', 'board:fix'),
        array('정비', 'price', array(array('정비 값', 'price'), array('정비 예약', 'repair'), array('예약 확인', 'board:inquiry'), array('자주 묻는 질문', 'faq'))), array('물어보기', 'board:ask'), array('자전거와 부품', 'shop'),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'road' => array('달린 길', 'photo', '한강|동네|산길|멀리'), 'fix' => array('고친 자전거', 'photo', '바퀴|브레이크|변속|되살리기'), 'ask' => array('물어보기', 'talk', '고르기|고장|타는 법|부품'), 'inquiry' => array('예약 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '두 바퀴면 됩니다', 'lead' => '차 대신 타려고 오시는 분이 가장 반갑습니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'shop', 'side' => 'top', 'text' => array('가게 안쪽 벽에 공구가 걸려 있습니다. 고치는 동안 옆에 앉아 보셔도 됩니다. 다음에는 직접 하실 수 있게 알려 드립니다.', '한 달에 한 번, 마지막 일요일 아침에 손님들과 한강을 한 바퀴 돕니다. 가장 느린 분의 속도에 맞춥니다.')),
            array('type' => 'people', 'title' => '가게에 있는 사람', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '한바퀴', 'role' => '대표, 조립', 'text' => '새 자전거보다 오래된 자전거를 좋아합니다.'), array('img' => '', 'name' => '살대', 'role' => '바퀴', 'text' => '소리만 듣고 휜 자리를 찾습니다.'), array('img' => '', 'name' => '오르막', 'role' => '변속, 브레이크', 'text' => '남산을 하루에 세 번 오릅니다.'))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'price' => array('title' => '정비 값', 'lead' => '부품값은 따로 받습니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('하는 일', '값', '걸리는 시간'), 'rows' => array(array('공기 넣기', '받지 않습니다', '1분'), array('구멍 난 바퀴 때우기', '8,000원', '15분'), array('튜브 바꾸기', '12,000원', '20분'), array('브레이크 맞추기', '10,000원', '20분'), array('변속 맞추기', '15,000원', '30분'), array('체인 닦고 기름칠', '20,000원', '40분'), array('휜 바퀴 바로잡기', '25,000원', '하루'), array('모두 풀어 다시 조립', '150,000원', '사흘')), 'note' => '여기 없는 것은 먼저 여쭤보고 고칩니다.'),
            array('type' => 'items', 'title' => '자전거와 부품', 'class' => 'is_soft', 'count' => 4, 'more' => '모두 보기'),
        )),
        'repair' => array('title' => '정비 예약', 'lead' => '두 시간 안에 문자를 드립니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
