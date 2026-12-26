<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 씨앗 가게 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 심는 때는 상품의 여분필드에 적는다. 1 작물 이름, 2 심는 곳(창가,베란다,밭), 3 심는 때(3.15-4.10,8.20-9.10), 4 거두는 때(심는 때와 같은 차례), 5 그림 이름(plants.php)
return array(
    'icon_color'=> array('#1f6b43', '#ffffff'),
    'name'      => '심을 때',
    'slogan'    => '날짜를 보고 고르는 씨앗 가게',
    'tel'       => '031-000-0405',
    'email'     => 'hello@example.com',
    'address'   => '경기 양평군 양서면 북한강로 000',
    'near'      => '양수역 1번 출구에서 걸어서 9분',
    'map'       => array('query' => '양수역', 'station' => '양수역 1번 출구', 'marks' => array('두물머리', '양서면사무소', '양수리시장'), 'roads' => array('북한강로', '양수로')),
    'ways'      => array('전철' => '경의중앙선 양수역 1번 출구에서 걸어서 9분', '버스' => '양수리시장 정류장에서 내려 강 쪽으로 3분', '주차' => '밭 옆에 다섯 대'),
    'sun'       => array(37.54, 127.32), // 해 뜨는 시각을 셈할 위도와 경도
    'owner_word'=> '주인', 'owner' => '봄이슬', 'biz_no' => '000-00-00000', 'extra_no' => '종자업등록 00-0000-0000-00', 'open_word' => '여는',
    'hours'     => array(array('화요일–금요일', array(2, 3, 4, 5), '10:00', '18:00'), array('주말', array(0, 6), '09:00', '18:00'), array('월요일', array(1), '', '')),
    'hours_note'=> '삼월과 사월에는 월요일에도 엽니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('심을 때' => 'about', '처음 심는 분께' => 'first', '오시는 길' => 'location'),
    'shop_name' => '씨앗', 'shop_lead' => '올해 받은 씨앗만 팝니다. 봉투마다 심는 때를 적었습니다.',
    'form'      => array(
        'page' => 'visit', 'board' => 'inquiry', 'button' => '밭 보러 가기', 'send' => '신청하기', 'subject' => '밭 보러 가기 신청',
        'note' => '하루 안에 문자로 답해 드립니다. 비가 오면 온실에서 합니다.',
        'fields' => array(
            array('오실 날', 'date', '', true), array('몇 분이세요', 'pick', array('혼자', '둘', '셋–다섯', '여섯 넘게'), true), array('해 보고 싶은 것', 'pick', array('심기', '거두기', '구경')),
            array('궁금한 것', 'area', '예) 베란다가 북향인데 무엇을 심을 수 있을까요?'),
        ),
    ),
    'home'      => array(
        'when'    => array('심을 때', '거둘 때', '자라는 때', '쉬는 때'), // 그날의 작물 뒤에 붙는 말
        'tints'   => '#dde7f3,#e6ecdf,#eaf1c4,#d6edae,#bfe59b,#a9dd98,#b2dc8c,#f6e48e,#ffd98a,#ffcb95,#f3d3bd,#e2e1ee', // 1월부터 12월까지 하늘빛
        'table'   => array('한 해가 한 줄', '심는 때와 거두는 때를 중부 지방 날씨로 적었습니다. 남쪽은 열흘 이르고, 산골은 열흘 늦습니다.'),
        'diary'   => array('이맘때 밭 일기', '해마다 같은 날, 다른 밭에서 쓴 글입니다.'),
        'share'   => array('남은 씨앗 나눕니다', '한 봉투를 다 심는 사람은 없으니까요.'),
        'ask'     => array('물어보면 답합니다', '답은 밭에서 돌아온 저녁에 답니다.'),
        'sets'    => array('처음이라면 묶음으로', '심는 곳만 고르세요. 때가 되면 열어 볼 봉투를 순서대로 담았습니다.'),
        'next'    => '에 다시 오세요',
    ),
    'faq'       => array(
        array('심는 때를 놓쳤어요', '열흘까지는 괜찮습니다. 더 늦었다면 한 해 두었다가 심으세요. 봉투를 접어 냉장고에 넣으시면 됩니다.'),
        array('씨앗은 얼마나 두어도 되나요?', '양파와 당근은 한 해, 완두와 옥수수는 두 해, 배추와 무와 토마토는 네 해쯤 갑니다.'),
        array('베란다가 북향이에요', '보리싹과 콩나물, 상추는 해가 적어도 자랍니다. 열매를 맺는 것은 하루 여섯 시간 해가 있어야 합니다.'),
        array('싹이 안 나면 바꿔 주시나요?', '네. 심은 지 삼 주가 지나도 안 나면 사진을 보내 주세요. 새 봉투를 보내 드립니다.'),
        array('약을 친 씨앗인가요?', '아무것도 묻히지 않은 씨앗입니다. 아이가 만져도 됩니다.'),
    ),
    'menus' => array(
        array('밭 일기', 'board:diary'), array('씨앗 나눔', 'board:share'), array('물어보기', 'board:ask', array(array('물어보기', 'board:ask'), array('자주 묻는 질문', 'faq'))),
        array('심을 때', 'about', array(array('심을 때', 'about'), array('처음 심는 분께', 'first'), array('밭 보러 가기', 'visit'), array('오시는 길', 'location'), array('소식', 'board:notice'), array('신청 확인', 'board:inquiry'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'diary' => array('밭 일기', 'talk', '완두|감자|상추|당근|옥수수|호박|토마토|고추|가지|무|배추|시금치|마늘|양파|보리싹|콩나물'), 'share' => array('씨앗 나눔', 'talk', '드려요|구해요|나눴어요'), 'ask' => array('물어보기', 'talk'), 'inquiry' => array('신청 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '달력 옆에 둔 씨앗', 'lead' => '무엇을 심을지보다 언제 심을지가 먼저입니다.', 'sections' => array(
            array('type' => 'text', 'text' => array('첫해에는 오월에 완두를 심었습니다. 꽃만 피고 말랐습니다. 이듬해 삼월에 다시 심었더니 한 바구니가 나왔습니다. 씨앗도 흙도 사람도 같았습니다. 다른 것은 날짜뿐이었습니다.', '그래서 봉투 앞면에 이름보다 날짜를 크게 적기로 했습니다. 이 가게의 첫 화면이 날마다 달라지는 까닭입니다.')),
            array('type' => 'people', 'title' => '밭에 있는 사람', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '봄이슬', 'role' => '주인, 씨받기', 'text' => '가장 잘 자란 한 포기는 먹지 않고 씨를 받습니다.'), array('img' => '', 'name' => '호미질', 'role' => '밭', 'text' => '비 온 다음 날에는 전화를 못 받습니다.'), array('img' => '', 'name' => '봉투지기', 'role' => '포장, 답장', 'text' => '씨앗을 세는 일이 하루의 절반입니다.'))),
        )),
        'first' => array('title' => '처음 심는 분께', 'lead' => '세 가지만 지키면 납니다.', 'sections' => array(
            array('type' => 'steps', 'items' => array(array('때', '봉투에 적힌 기간 안에 심습니다. 하루라도 넉넉한 쪽이 좋습니다.'), array('깊이', '씨앗 크기의 세 배만 묻습니다. 상추는 흙을 덮지 않습니다.'), array('물', '싹이 나기 전에는 겉흙이 마르지 않게, 난 뒤에는 마른 다음에 흠뻑 줍니다.'))),
            array('type' => 'table', 'title' => '곳에 따라 심을 것', 'class' => 'is_soft', 'head' => array('곳', '해', '심을 것'), 'rows' => array(array('창가', '두세 시간', '콩나물, 보리싹, 상추'), array('베란다', '네다섯 시간', '상추, 시금치, 고추, 토마토'), array('밭', '여섯 시간 넘게', '모두')), 'note' => '해를 재는 법: 맑은 날 한 시간마다 창밖을 보고, 해가 드는 시간을 셉니다.'),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'visit' => array('title' => '밭 보러 가기', 'lead' => '장화는 있습니다. 모자만 챙겨 오세요.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
