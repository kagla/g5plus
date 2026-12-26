<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 카페 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 menu 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'icon_color'=> array('#ff6a45', '#21100b'),
    'name'      => '커피온도',
    'slogan'    => '잔마다 온도를 재서 드립니다',
    'tel'       => '02-000-9200',
    'email'     => 'hello@example.com',
    'address'   => '서울 성동구 성수이로 000, 1층',
    'near'      => '성수역 3번 출구에서 걸어서 5분',
    'map'       => array('query' => '성수역', 'station' => '성수역 3번 출구', 'marks' => array('구두 공방', '우체국', '연무장길'), 'roads' => array('성수이로', '연무장길')),
    'ways'      => array('지하철' => '2호선 성수역 3번 출구에서 연무장길로', '주차' => '건물 뒤 두 대, 한 시간 무료', '자전거' => '가게 앞 거치대 여섯 대'),
    'owner_word'=> '대표', 'owner' => '윤온도', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매업신고 0000-서울성동-0000', 'open_word' => '영업',
    'hours'     => array(array('평일', array(1, 2, 3, 4, 5), '08:00', '21:00'), array('주말', array(0, 6), '10:00', '22:00')),
    'hours_note'=> '마지막 주문은 닫기 30분 전까지 받습니다.',
    'shop_name' => '원두 가게', 'shop_lead' => '화요일과 금요일에 볶아 다음 날 보내 드립니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '네이버 지도' => 'https://map.naver.com/'),
    'foot_links'=> array('메뉴' => 'menu', '오시는 길' => 'location', '단체 주문' => 'order'),
    'form'      => array(
        'page' => 'order', 'board' => 'inquiry', 'button' => '단체 주문', 'send' => '주문 신청하기', 'subject' => '단체 주문',
        'note' => '하루 안에 전화로 가격과 시간을 확인해 드립니다.',
        'fields' => array(
            array('무엇이 필요하세요', 'pick', array('회의 음료', '도시락과 음료', '행사 출장', '원두 납품'), true), array('받는 날', 'date', '', true),
            array('받는 시간', 'time', array('9시', '10시', '11시', '12시', '13시', '14시', '15시', '16시', '17시')), array('몇 잔', 'number', '예) 20', true), array('남길 말', 'area', '뜨거운 것과 차가운 것의 수, 받을 곳을 적어 주세요.'),
        ),
    ),
    'home'      => array(
        'title' => '오늘은<br>몇 도로 드릴까요?',
        // 스크롤하면 차례로 나오는 잔: 온도, 이름, 설명, 가격, 사진, 바탕색
        'cups' => array(
            array(4, '콜드브루', '찬물에 열여덟 시간. 쓴맛은 두고 단맛만 내립니다.', '5,500', 'cup4', '#cfe8f3'),
            array(62, '카페라떼', '우유가 가장 달아지는 온도에서 멈춥니다.', '5,500', 'cup62', '#ffd8a0'),
            array(78, '에스프레소', '잔까지 데워 드립니다. 세 모금이면 충분합니다.', '4,000', 'cup78', '#ff9f5e'),
            array(92, '핸드드립', '원두가 향을 다 내어놓는 물의 온도입니다.', '7,000', 'cup92', '#ff6a45'),
        ),
        'words' => '커피는 식으면서 맛이 바뀝니다. 뜨거울 때는 향이, 조금 식으면 산뜻한 신맛이, 마지막 한 모금에는 단맛이 올라옵니다. 그래서 잔마다 온도를 재서 드립니다.',
        // 원두: 이름, 산지, 한마디, 바탕색, 글자색, 도형색, 맛(향, 신맛, 단맛, 쓴맛, 무게, 여운 0~10)
        // 겹쳐 쌓이는 카드의 색: 바탕, 글자, 얼룩. 카드의 내용은 쇼핑몰의 원두(분류 10) 상품이고, 얼룩의 모양은 그 상품의 여분필드1 에
        // 적은 여섯 가지 맛(향, 신맛, 단맛, 쓴맛, 무게, 여운)을 0~10 으로 나타낸 것이다. 예) 9,8,6,2,3,6
        'beans' => array(array('#ffc9b5', '#2b1510', '#ff6a45'), array('#ffcf6b', '#2b1c08', '#e8542e'), array('#3a1d18', '#ffe9d6', '#ff8d5c')),
        'place' => array('성수동 골목', '일층입니다'),
    ),
    // 메뉴판: 묶음 => array(이름, 온도, 가격, 한마디, 사진)
    'drinks'    => array(
        '커피' => array(array('핸드드립', '92°', '7,000', '오늘의 원두 세 가지 중에서', 'drip'), array('에스프레소', '78°', '4,000', '잔까지 데워 드립니다', 'machine'), array('플랫화이트', '60°', '5,300', '우유는 얇게, 커피는 진하게', 'latte'), array('카페라떼', '62°', '5,500', '우유가 가장 달아지는 온도', 'table'), array('콜드브루', '4°', '5,500', '열여덟 시간 찬물에', 'cup')),
        '커피 말고' => array(array('쑥라떼', '65°', '6,000', '거문도 해풍쑥을 갈아서', 'hall'), array('얼그레이 밀크티', '70°', '6,000', '하루 재워 둔 우유', 'counter'), array('자두 에이드', '3°', '6,500', '여름에 담근 자두청', 'table')),
        '곁들임' => array(array('초코 도넛', '실온', '4,300', '아침 열 시에 나옵니다', 'donut'), array('사과 컵케이크', '실온', '5,000', '하루 열두 개만', 'cake'), array('시골빵', '따뜻하게', '6,800', '버터와 소금을 함께', 'bread')),
    ),
    'faq'       => array(
        array('온도를 바꿔 달라고 해도 되나요?', '물론입니다. 아이가 마실 음료는 50도로 드리고, 가져가실 음료는 5도쯤 높여 드립니다.'),
        array('자리에서 일해도 되나요?', '평일에는 시간제한이 없습니다. 주말에는 두 시간만 부탁드립니다.'),
        array('강아지와 함께 갈 수 있나요?', '문 앞자리 네 곳은 함께 앉으실 수 있습니다. 물그릇도 있습니다.'),
    ),
    'menus' => array(
        array('메뉴', 'menu'), array('가게', 'about', array(array('커피온도', 'about'), array('오시는 길', 'location'), array('자주 묻는 질문', 'faq'))),
        array('소식', 'board:news', array(array('소식', 'board:news'), array('알림', 'board:notice'))), array('단체 주문', 'order', array(array('단체 주문', 'order'), array('신청 확인', 'board:inquiry'))), array('손님 이야기', 'board:talk'),
    ),
    'boards' => array('notice' => array('알림', 'list'), 'news' => array('소식', 'gallery', '새 메뉴|원두|가게'), 'talk' => array('손님 이야기', 'talk', '커피|자리|집에서|바라는 것'), 'inquiry' => array('신청 확인', 'inquiry')),
    'pages' => array(
        'menu' => array('title' => '메뉴', 'lead' => '온도는 잔에 담기는 순간의 온도입니다. 더 뜨겁게, 덜 뜨겁게도 말씀해 주세요.', 'sections' => array(array('type' => 'drinks'), array('type' => 'cta', 'text' => '회의에 스무 잔이 필요하세요?', 'sub' => '식지 않게 가져다드립니다.'))),
        'about' => array('title' => '커피온도', 'lead' => '온도계를 들고 커피를 내리는 가게입니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'drip', 'title' => '같은 원두, 다른 온도', 'text' => array('2019년 겨울, 같은 커피를 88도와 92도로 내려 나란히 마셔 보았습니다. 다른 커피였습니다.', '그 뒤로 모든 메뉴에 온도를 적었습니다. 잔에 담기는 온도, 마시기 좋은 온도, 식어도 맛있는 온도까지 알려 드립니다.')),
            array('type' => 'cards', 'title' => '가게에 있는 것', 'class' => 'is_soft', 'items' => array(array('icon' => 'thermometer', 'title' => '온도계 세 개', 'text' => '물, 우유, 잔의 온도를 따로 잽니다.'), array('icon' => 'armchair', 'title' => '서른두 자리', 'text' => '창가 여덟 자리에는 콘센트가 있습니다.'), array('icon' => 'recycle', 'title' => '컵을 가져오시면', 'text' => '500원을 빼 드리고, 컵도 데워 드립니다.'))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'order' => array('title' => '단체 주문', 'lead' => '열 잔부터 받습니다. 성동구 안은 그냥 가져다드립니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'))),
    ),
);
