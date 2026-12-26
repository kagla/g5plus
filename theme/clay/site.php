<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 한 줌 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'icon_color'=> array('#24463c', '#ffffff'),
    'name'      => '한 줌',
    'slogan'    => '신둔 도예촌의 물레 공방',
    'tel'       => '031-000-1280',
    'email'     => 'hello@example.com',
    'address'   => '경기 이천시 신둔면 도자예술로 000',
    'near'      => '신둔도예촌역에서 걸어서 9분',
    'map'       => array('query' => '이천 도자예술마을', 'station' => '신둔도예촌역', 'marks' => array('도자예술마을', '신둔초등학교', '장작 가마터'), 'roads' => array('도자예술로', '경충대로')),
    'ways'      => array('기차' => '경강선 신둔도예촌역 1번 출구에서 걸어서 9분', '자동차' => '공방 뒤에 여섯 대까지 댈 수 있습니다', '옷차림' => '흙은 빨면 집니다. 그래도 아끼는 옷은 두고 오세요'),
    'owner_word'=> '대표', 'owner' => '문가온', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매업 제0000-경기이천-0000호', 'open_word' => '여는',
    'hours'     => array(array('화 ~ 일요일', array(0, 2, 3, 4, 5, 6), '10:00', '19:00'), array('월요일', array(1), '', '')),
    'hours_note'=> '가마에 불을 때는 목요일 밤에는 공방에 사람이 있습니다. 불구경하러 오셔도 됩니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '유튜브' => 'https://www.youtube.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('한 줌' => 'about', '수업과 값' => 'class', '오시는 길' => 'location'),
    'shop_name' => '흙과 그릇', 'shop_lead' => '공방에서 쓰는 흙과 유약, 여기서 구운 그릇을 팝니다.',
    'form'      => array(
        'page' => 'book', 'board' => 'inquiry', 'button' => '수업 예약', 'send' => '예약하기', 'subject' => '수업 예약',
        'note' => '그날 안에 답을 드립니다. 월요일에 쓰신 것은 화요일 아침에 봅니다.',
        'fields' => array(
            array('무엇을 빚으실까요', 'pick', array('컵', '사발', '병', '아직 모르겠어요')), array('오실 날', 'date'), array('몇 분이세요', 'text', '예) 어른 둘'), array('물레가 처음이세요?', 'pick', array('처음이에요', '한두 번', '석 달 넘게')),
            array('알려 주실 것', 'area', '예) 왼손잡이예요. 선물할 컵 두 개를 만들고 싶어요.'),
        ),
    ),
    'home'      => array(
        'title'  => '흙 한 줌으로<br>시작합니다', 'lead' => '내려 보세요. 물레가 돌고, 사흘을 말리고, 1,280도를 지납니다.',
        'news'   => '가마 소식', // 첫 화면에 보이는 새 소식의 이름. 글은 notice 게시판의 맨 위 글이다
        // 스크롤하면 차례로 고르는 것: 이름, 설명, 상품 분류 번호. 분류에서 여분필드1에 모양을 적은 상품이 셋까지 나온다.
        // 흙은 white(백자토) stone(조합토) black(흑토), 모양은 cup(컵) bowl(사발) bottle(병), 유약은 celadon(청자) white(백유) copper(진사) temmoku(천목)
        'gear'   => array(
            'clay'  => array('어떤 흙으로 할까요', '누르면 물레 위의 흙이 바뀝니다.', '10'),
            'shape' => array('무엇을 빚을까요', '컵이 가장 쉽습니다. 병은 세 번째부터 됩니다.', '20'),
            'glaze' => array('유약을 고르세요', '바른 색과 구운 색이 다릅니다. 그림은 구운 뒤입니다.', '30'),
        ),
        'end'    => array('오늘부터 쓰세요', '고른 대로 담아 두시면 흙과 자리를 비워 놓겠습니다.', '구운 그릇 올리기', '모두 보기'),
        'tile'   => array('흙과 유약이<br>만나면', '같은 유약도 흙이 바뀌면 다른 색이 됩니다. 가마에 공기를 넣으면 또 바뀝니다.'),
        'tall'   => array('키 재기', '회원이 구운 그릇을 큰 것부터 세웠습니다. 굽고 난 키입니다.'),
        'when'   => array('오늘 빚으면<br>언제 쓰나요', '닷새 넘게 말리고, 화요일에 초벌, 목요일에 재벌. 토요일에 가마를 엽니다.'),
        'mend'   => array('깨진 그릇', '버리기 전에 올려 주세요. 붙일 수 있는지 봐 드립니다.'),
        'ask'    => array('물어보세요', '손에 흙이 묻어 있을 때가 많아 저녁에 답합니다.'),
        'last'   => array('식는 그릇은<br>소리를 냅니다', '가마를 열면 유약에 금이 가면서 팅, 팅 소리가 납니다. 청자의 무늬는 그때 생깁니다.'),
    ),
    // 흙과 유약이 만난 색의 표. 이름은 상품 이름과 같게 적으면 값과 주소가 붙는다
    'tiles'     => array('clays' => array('white' => '백자토', 'stone' => '조합토', 'black' => '흑토'), 'glazes' => array('celadon' => '청자유', 'white' => '백유', 'copper' => '진사유', 'temmoku' => '천목유')),
    // 가마를 때는 날(0 일요일 ~ 6 토요일): 초벌, 유약, 재벌, 여는 날. 말리는 날수를 채운 뒤 처음 오는 초벌 날부터 센다
    'kiln'      => array('dry' => 5, 'first' => 2, 'glaze' => 3, 'second' => 4, 'open' => 6),
    'faq'       => array(
        array('처음인데 되나요?', '수업의 반은 처음 오신 분입니다. 가운데 잡는 것까지는 옆에서 손을 같이 얹어 드립니다.'),
        array('바로 가져갈 수 있나요?', '못 합니다. 말리고 두 번 굽는 데 열흘쯤 걸립니다. 다 되면 문자를 드리고, 택배로도 보내 드립니다.'),
        array('구운 색이 그림과 다를 수 있나요?', '네. 가마 안에서 놓인 자리와 불길에 따라 조금씩 다릅니다. 같은 색이 둘 나오지 않습니다.'),
        array('굽다가 깨지면요?', '열에 하나쯤 갈라집니다. 그러면 다시 오셔서 빚으시면 됩니다. 값은 받지 않습니다.'),
        array('집에서 빚은 것도 구워 주나요?', '구워 드립니다. 흙 이름을 꼭 알려 주세요. 낮은 온도에서 굽는 흙을 1,280도에 넣으면 녹아 버립니다.'),
        array('손톱이 길어도 되나요?', '물레는 어렵습니다. 손으로 빚는 접시는 됩니다.'),
    ),
    'menus' => array(
        array('한 줌', 'about', array(array('한 줌', 'about'), array('오시는 길', 'location'), array('가마 소식', 'board:notice'))), array('구운 그릇', 'board:work'), array('깨진 그릇', 'board:mend'),
        array('수업과 값', 'class', array(array('수업과 값', 'class'), array('수업 예약', 'book'), array('예약 확인', 'board:inquiry'), array('자주 묻는 질문', 'faq'), array('물어보기', 'board:ask'))), array('흙과 그릇', 'shop'),
    ),
    // 구운 그릇의 온도와 유약은 첫 화면의 가마에서, 키는 키 재기에서 쓴다. 분류가 그릇의 모양이다
    'boards' => array('notice' => array('가마 소식', 'list'), 'work' => array('구운 그릇', 'photo', '컵|찻잔|사발|병|접시|항아리', array('구운 온도', '유약', '키')), 'mend' => array('깨진 그릇', 'talk', '금으로 잇기|붙이기|못 고칩니다', array('무엇이')), 'ask' => array('물어보기', 'talk', '물레|유약|가마|수업'), 'inquiry' => array('예약 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '흙 한 줌이면 됩니다', 'lead' => '2009년부터 신둔에서 물레를 돌립니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'shop', 'side' => 'top', 'text' => array('컵 하나에 흙 450그램이 듭니다. 어른 손으로 한 줌입니다. 말리고 두 번 구우면 물이 다 빠져 300그램쯤 남습니다.', '물레는 여섯 대, 가마는 하나입니다. 목요일마다 불을 때고 토요일에 엽니다. 수업에 오신 분의 그릇도 저희 그릇과 같은 가마에 들어갑니다.')),
            array('type' => 'people', 'title' => '흙을 만지는 사람', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '문가온', 'role' => '대표', 'text' => '가마 온도를 불빛으로 봅니다. 온도계와 10도 넘게 차이 난 적이 없습니다.'), array('img' => '', 'name' => '서우물', 'role' => '물레 수업', 'text' => '왼손잡이입니다. 왼손잡이 손님이 오면 반가워합니다.'), array('img' => '', 'name' => '오금', 'role' => '금으로 잇기', 'text' => '깨진 그릇을 옻과 금가루로 붙입니다. 새것보다 비싸게 팔린 적도 있습니다.'))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'class' => array('title' => '수업과 값', 'lead' => '흙과 유약, 굽는 값이 모두 들어 있습니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('이름', '시간', '몇 분까지', '값'), 'rows' => array(array('컵 빚는 하루', '두 시간', '여섯 분', '48,000원'), array('사발 빚는 하루', '두 시간 반', '여섯 분', '52,000원'), array('병 빚는 하루', '세 시간', '네 분', '68,000원'), array('석 달 물레', '한 주에 한 번, 열두 번', '여섯 분', '420,000원')), 'note' => '굽다가 갈라지면 다시 빚어 드립니다.'),
            array('type' => 'items', 'title' => '흙과 그릇', 'class' => 'is_soft', 'count' => 4, 'more' => '모두 보기'),
        )),
        'book' => array('title' => '수업 예약', 'lead' => '화요일부터 일요일까지 오전 열한 시와 오후 세 시에 시작합니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
