<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 두 솥 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'icon_color'=> array('#c2311c', '#ffffff'),
    'name'      => '두 솥',
    'slogan'    => '남대문시장의 국밥과 칼국수',
    'tel'       => '02-000-0630',
    'email'     => 'hello@example.com',
    'address'   => '서울 중구 남대문시장길 000',
    'near'      => '회현역 5번 출구에서 걸어서 4분',
    'map'       => array('query' => '남대문시장', 'station' => '회현역 5번 출구', 'marks' => array('남대문시장', '숭례문', '남대문우체국'), 'roads' => array('남대문시장길', '퇴계로')),
    'ways'      => array('지하철' => '4호선 회현역 5번 출구에서 걸어서 4분', '버스' => '남대문시장 정류장에서 걸어서 2분', '자동차' => '주차장이 없습니다. 남산 공영주차장에 대고 걸어서 9분'),
    'owner_word'=> '대표', 'owner' => '배솥결', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매업 제0000-서울중구-0000호', 'open_word' => '여는',
    'hours'     => array(array('월 ~ 토요일', array(1, 2, 3, 4, 5, 6), '06:30', '20:00'), array('일요일', array(0), '', '')),
    'hours_note'=> '칼국수는 오전 열 시부터 됩니다. 반죽이 떨어지면 그날은 끝입니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '네이버 블로그' => 'https://blog.naver.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('두 솥' => 'about', '차림표' => 'menu', '오시는 길' => 'location'),
    'shop_name' => '집에서 끓이세요', 'shop_lead' => '가게에서 쓰는 그대로 담아 보냅니다. 낮 열두 시까지 주문하시면 다음 날 닿습니다.',
    'form'      => array(
        'page' => 'book', 'board' => 'inquiry', 'button' => '단체 예약', 'send' => '예약하기', 'subject' => '단체 예약',
        'note' => '바쁜 점심이 지나고 오후 세 시쯤 전화를 드립니다.',
        'fields' => array(
            array('무엇을 드실까요', 'pick', array('국밥', '칼국수', '반반')), array('오실 날', 'date'), array('몇 시에 오세요', 'pick', array('아침', '점심', '저녁')), array('몇 분이세요', 'text', '예) 열두 명'),
            array('알려 주실 것', 'area', '예) 아이 둘이 있습니다. 바지락을 못 먹는 사람이 한 명 있어요.'),
        ),
    ),
    'home'      => array(
        'title'  => array('한 솥은 국밥,', '한 솥은 칼국수'), 'lead' => '내려 보세요. 어젯밤 아홉 시부터 오늘 점심까지, 두 솥을 같이 봅니다.',
        'news'   => '솥 소식', // 첫 화면에 보이는 새 소식의 이름. 글은 notice 게시판의 맨 위 글이다
        // 스크롤하면 차례로 고르는 것: 이름, 설명, 상품 분류 번호. 분류에서 여분필드1에 모양을 적은 상품이 셋까지 나온다.
        // 국밥은 pork(돼지) beef(소고기) sprout(콩나물), 칼국수는 clam(바지락) sesame(들깨) jang(장), 곁들임은 kkak(깍두기) kimchi(겉절이) suyuk(수육)
        'gear'   => array(
            'soup'   => array('국밥은 무엇으로 할까요', '밤새 이 솥에서 끓입니다.', '10'),
            'noodle' => array('칼국수는요', '면은 같고 국물이 다릅니다.', '20'),
            'side'   => array('곁들일 것', '상 가운데에 놓고 같이 드세요.', '30'),
        ),
        'end'    => array('옆자리에서도 먹고 있습니다', '무엇을 얼마나 남겼는지 적으시면 이 상에 그릇이 놓입니다.', '오늘 먹은 것 올리기', '모두 보기'),
        'menu'   => array('차림표', '밥값에 김치와 국물이 들어 있습니다. 국물은 더 드립니다.'),
        'day'    => array('솥의 하루', '국밥은 문을 열 때부터, 칼국수는 열 시부터 됩니다.'),
        'mix'    => array('간 맞추기', '단지를 눌러 넣어 보세요. 누를 때마다 한 숟갈입니다.', '이렇게 먹습니다', '모두 보기'),
        'ask'    => array('물어보세요', '점심이 지나면 한가해집니다. 그때 답합니다.'),
        'last'   => array('국물까지<br>다 드세요', '새벽부터 끓였습니다. 식기 전에 오세요.'),
    ),
    // 솥의 하루: 이름 => array(시작, 끝, 무엇, 팔고 있는 때인지). 어젯밤 아홉 시에서 오늘 밤 아홉 시까지를 한 줄로 그린다
    'day' => array(
        '국밥'  => array(array(21, 5, '뼈를 고읍니다', false), array(5, 6.5, '고기를 썹니다', false), array(6.5, 20, '국밥이 됩니다', true)),
        '칼국수' => array(array(21.5, 8, '반죽을 재웁니다', false), array(8, 10, '밀고 썹니다', false), array(10, 20, '칼국수가 됩니다', true)),
    ),
    // 간 맞추기에서 넣는 것. salt, red, seed 는 그림의 이름이다
    'jars' => array('salt' => array('새우젓', '짭니다. 조금씩 넣으세요'), 'red' => array('다진 양념', '빨개지고 매워집니다'), 'seed' => array('들깻가루', '걸쭉하고 고소해집니다')),
    'faq'       => array(
        array('둘 다 먹고 싶어요', '반반이 있습니다. 국밥과 칼국수를 작은 그릇에 하나씩 담아 드립니다. 12,000원이고 두 분부터 됩니다.'),
        array('혼자 가도 되나요?', '손님의 반이 혼자 오십니다. 긴 상에 나란히 앉습니다.'),
        array('국밥에 밥이 들어 있나요?', '밥에 뜨거운 국물을 부었다 따르기를 세 번 합니다. 토렴이라고 합니다. 따로 달라고 하시면 따로 드립니다.'),
        array('면은 언제 만드나요?', '전날 밤에 반죽해서 천을 덮어 재우고, 아침 여덟 시에 밀어 썹니다. 하루에 예순 그릇이 나옵니다.'),
        array('바지락에 모래가 있으면요?', '밤새 소금물에 담가 뱉게 합니다. 그래도 씹히면 말씀하세요. 새로 끓여 드립니다.'),
        array('포장한 것은 며칠 가나요?', '국밥은 냉동실에서 한 달, 칼국수 생면은 냉장실에서 사흘입니다. 국물과 면을 따로 담아 드립니다.'),
    ),
    'menus' => array(
        array('두 솥', 'about', array(array('두 솥', 'about'), array('오시는 길', 'location'), array('솥 소식', 'board:notice'))), array('차림표', 'menu'), array('오늘 먹은 것', 'board:bowl'), array('간 맞추기', 'board:mix'),
        array('집에서 끓이세요', 'shop'), array('물어보기', 'board:ask', array(array('물어보기', 'board:ask'), array('자주 묻는 질문', 'faq'), array('단체 예약', 'book'), array('예약 확인', 'board:inquiry'))),
    ),
    // 오늘 먹은 것은 첫 화면의 긴 상에 그릇으로 놓인다. 분류와 무엇으로 그릇과 국물을, 남긴 것으로 국물의 높이를 정한다. 간 맞추기의 숟갈 수는 국물의 색이 된다
    'boards' => array('notice' => array('솥 소식', 'list'), 'bowl' => array('오늘 먹은 것', 'photo', '국밥|칼국수', array('무엇', '몇 시', '남긴 것')), 'mix' => array('간 맞추기', 'talk', '국밥|칼국수', array('새우젓', '다진 양념', '들깻가루')), 'ask' => array('물어보기', 'talk', '국밥|칼국수|포장|자리'), 'inquiry' => array('예약 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '솥이 두 개라서 두 솥입니다', 'lead' => '2003년에 솥 하나로 시작했습니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'b_kitchen', 'side' => 'top', 'text' => array('국밥집을 하던 아버지와 칼국숫집을 하던 어머니가 만나 가게를 합쳤습니다. 메뉴를 하나로 줄이자는 말이 몇 번 나왔지만 아무도 양보하지 않았습니다.', '왼쪽 솥은 밤 아홉 시에 불을 올려 아침까지 끓입니다. 오른쪽 솥은 아침에 바지락을 넣고 시작합니다. 손님이 둘이면 하나씩 시켜 나눠 드시는 분이 많습니다.')),
            array('type' => 'people', 'title' => '솥을 보는 사람', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '배솥결', 'role' => '대표, 국밥', 'text' => '밤 아홉 시에 나와 뼈를 넣습니다. 국물은 색을 보고 불을 줄입니다.'), array('img' => '', 'name' => '한면주', 'role' => '칼국수', 'text' => '아침마다 반죽을 예순 번 접습니다. 두께는 손끝으로 잽니다.'), array('img' => '', 'name' => '배두리', 'role' => '김치와 상', 'text' => '두 분의 딸입니다. 어느 쪽이 더 맛있는지 묻지 말아 주세요.'))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'menu' => array('title' => '차림표', 'lead' => '밥값에 김치와 국물이 들어 있습니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('국밥', '들어간 것', '되는 때', '값'), 'rows' => array(array('돼지국밥', '사골, 앞다릿살, 부추', '06:30부터', '9,500원'), array('소고기국밥', '양지, 무, 대파, 콩나물', '06:30부터', '10,500원'), array('콩나물국밥', '멸치 국물, 콩나물, 달걀', '06:30부터', '8,000원'))),
            array('type' => 'table', 'class' => 'is_tight', 'head' => array('칼국수', '들어간 것', '되는 때', '값'), 'rows' => array(array('바지락칼국수', '바지락, 애호박, 당근', '10:00부터', '9,500원'), array('들깨칼국수', '들깻가루, 표고, 감자', '10:00부터', '10,000원'), array('장칼국수', '고추장, 된장, 감자, 김', '10:00부터', '9,000원')), 'note' => '돼지고기, 쇠고기, 바지락, 배추, 고춧가루는 모두 국산입니다.'),
            array('type' => 'items', 'title' => '집에서 끓이세요', 'class' => 'is_soft', 'cate' => '40', 'count' => 4, 'more' => '모두 보기'),
        )),
        'book' => array('title' => '단체 예약', 'lead' => '열 분이 넘으면 상을 미리 붙여 놓습니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
