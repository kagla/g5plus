<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 한식당 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'icon_color'=> array('#c2334d', '#ffffff'),
    'name'      => '두레상',
    'slogan'    => '앉으시면 그때 밥을 짓는 집',
    'tel'       => '02-000-8282',
    'email'     => 'hello@example.com',
    'address'   => '서울 종로구 자하문로 000',
    'near'      => '경복궁역 2번 출구에서 걸어서 7분',
    'map'       => array('query' => '경복궁역', 'station' => '경복궁역 2번 출구', 'marks' => array('통인시장', '우체국', '청운초등학교'), 'roads' => array('자하문로', '필운대로')),
    'ways'      => array('지하철' => '3호선 경복궁역 2번 출구에서 걸어서 7분', '버스' => '통인시장 정류장 바로 앞', '주차' => '세 대, 자리가 없으면 옆 공영주차장 한 시간을 내 드립니다'),
    'owner_word'=> '주인', 'owner' => '한상차', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매업신고 0000-서울종로-0000', 'open_word' => '여는',
    'hours'     => array(array('화요일–금요일', array(2, 3, 4, 5), '11:30', '21:00'), array('주말', array(0, 6), '11:00', '20:00'), array('월요일', array(1), '', '')),
    'lunch'     => array('15:00', '17:00'),
    'hours_note'=> '낮 세 시부터 다섯 시까지는 저녁 장을 봅니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '네이버 지도' => 'https://map.naver.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('두레상' => 'about', '차림표' => 'menu', '오시는 길' => 'location'),
    'shop_name' => '반찬가게', 'shop_lead' => '아침에 만들어 낮 두 시에 보냅니다. 다음 날 아침에 드세요.',
    'form'      => array(
        'page' => 'reserve', 'board' => 'inquiry', 'button' => '예약하기', 'send' => '예약 신청하기', 'subject' => '예약 신청',
        'note' => '문자로 자리를 잡아 드립니다. 두 시간 안에 답이 없으면 전화 주세요.',
        'fields' => array(
            array('몇 분이세요', 'pick', array('혼자', '둘', '셋–넷', '다섯–여덟', '아홉 넘게'), true), array('오실 날', 'date', '', true), array('시간', 'pick', array('점심', '이른 저녁', '저녁'), true),
            array('자리', 'pick', array('아무 데나', '창가', '방')), array('못 드시는 것', 'text', '예) 새우, 땅콩'), array('어떤 자리인가요', 'area', '예) 상견례입니다. 조용한 방이면 좋겠습니다.'),
        ),
    ),
    'home'      => array(
        // 스크롤하면 풀리는 보자기의 색(첫째가 바탕)
        'cloth'  => '#f6f3ea,#e8717c,#3f63b0,#f4c04a,#8fc3b5',
        'title'  => '보자기를 풀면<br>한 상', 'lead' => '내려서 풀어 보세요.',
        // 차례로 가까이 보는 그릇: 제목, 글, 그릇들. 그릇에는 여분필드1에 같은 이름을 적은 상품이 붙는다.
        // 그릇 이름은 rice(밥) pot(찌개) kimchi(김치) kkakdugi(깍두기) namul(나물) lotus(연근) bean(콩자반) anchovy(멸치) egg(계란말이)
        'tour'   => array(
            array('밥과 찌개부터', '밥은 앉으시면 그때 짓습니다. 십오 분 걸립니다.', array('rice', 'pot')),
            array('김치는 두 가지', '사흘 된 것과 석 달 된 것을 함께 냅니다.', array('kimchi', 'kkakdugi')),
            array('반찬은 날마다', '아침에 장을 보고 정합니다. 그래서 내일 반찬은 저희도 모릅니다.', array('namul', 'lotus', 'bean', 'anchovy', 'egg')),
        ),
        'all'    => array('한 상이 다 찼습니다', '안 드시는 그릇은 눌러서 치우세요. 남은 것만 집으로 보내 드립니다.'),
        'after'  => array('빈 그릇에 남은 말', '다녀가신 분들이 오늘 남기신 글입니다.'),
        // 차림표: 이름, 값, 한마디, 사진
        'menu'   => array(array('두레 한 상', 19000, '밥, 찌개, 반찬 일곱', 'stew'), array('꽃게탕', 34000, '두 분이 드세요', 'spicy'), array('온국수', 11000, '멸치 국물을 네 시간', 'guk'), array('비빔국수', 11000, '여름에만', 'noodle'), array('계란 덮밥', 12000, '아이도 잘 먹어요', 'egg'), array('유자차', 6000, '직접 절인 유자', 'tea'), array('녹차', 5000, '하동에서 옵니다', 'teapot')),
        'market' => array('오늘 장 본 것', '새벽 다섯 시, 경동시장에서.'),
        'gift'   => '보자기째 드리세요',
        // 자리: 이름, 몇 명, 한마디
        'seats'  => array(array('창가 한 자리', '혼자', '혼자 오셔도 한 상 차려 드립니다'), array('둥근상', '넷까지', '가운데 찌개를 놓고 둘러앉습니다'), array('안방', '열둘까지', '상견례와 첫돌, 문을 닫으면 조용합니다')),
        'seat'   => '상견례도,<br>혼자 먹는 밥도',
    ),
    'faq'       => array(
        array('혼자 가도 되나요?', '네. 창가에 한 분 자리가 네 개 있습니다. 반찬도 똑같이 드립니다.'),
        array('고기를 안 먹어요', '미리 말씀해 주시면 멸치와 고기를 빼고 차립니다. 국물도 다시마로 냅니다.'),
        array('반찬을 더 주시나요?', '몇 번이든 드립니다. 남기지만 말아 주세요.'),
        array('반찬가게에서 산 것은 얼마나 가나요?', '나물은 사흘, 조림은 열흘, 김치는 한 달입니다. 뚜껑에 적어 드립니다.'),
        array('아이 의자가 있나요?', '세 개 있습니다. 안 매운 반찬도 따로 드립니다.'),
    ),
    'menus' => array(
        array('두레상', 'about', array(array('두레상', 'about'), array('오시는 길', 'location'), array('소식', 'board:notice'))), array('차림표', 'menu', array(array('차림표', 'menu'), array('자주 묻는 질문', 'faq'))),
        array('오늘 장', 'board:market'), array('남긴 말', 'board:review'), array('예약', 'reserve', array(array('예약하기', 'reserve'), array('예약 확인', 'board:inquiry'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'market' => array('오늘 장', 'gallery'), 'review' => array('남긴 말', 'talk', '점심|저녁|모임|반찬가게'), 'inquiry' => array('예약 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '둘러앉는 둥근 상', 'lead' => '두레상은 여럿이 둘러앉는 상입니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'pots', 'side' => 'top', 'text' => array('가마솥이 두 개 있습니다. 하나는 밥, 하나는 국물입니다. 밥은 미리 지어 두지 않습니다.', '할머니가 쓰시던 상이 여섯 개 있습니다. 다리가 짧아서 나무로 받쳤습니다. 흔들리면 말씀해 주세요.')),
            array('type' => 'people', 'title' => '차리는 사람', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '한상차', 'role' => '주인, 밥', 'text' => '밥물은 손등으로 맞춥니다.'), array('img' => '', 'name' => '조물이', 'role' => '나물, 조림', 'text' => '무치는 것은 장갑을 끼지 않으면 맛이 다르지만, 낍니다.'), array('img' => '', 'name' => '새벽이', 'role' => '장 보기', 'text' => '시장 사람들이 이름을 압니다.'))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'menu' => array('title' => '차림표', 'lead' => '밥과 반찬은 더 드립니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('이름', '값', '한마디'), 'rows' => array(array('두레 한 상', '19,000원', '밥, 찌개, 반찬 일곱'), array('꽃게탕', '34,000원', '두 분이 드세요'), array('온국수', '11,000원', '멸치 국물을 네 시간'), array('비빔국수', '11,000원', '여름에만'), array('계란 덮밥', '12,000원', '아이도 잘 먹어요'), array('유자차', '6,000원', '직접 절인 유자'), array('녹차', '5,000원', '하동에서 옵니다')), 'note' => '쌀, 배추, 고춧가루, 콩은 모두 우리나라 것입니다. 꽃게는 연평도에서 옵니다.'),
            array('type' => 'items', 'title' => '반찬가게', 'class' => 'is_soft', 'count' => 4, 'more' => '모두 보기'),
        )),
        'reserve' => array('title' => '예약하기', 'lead' => '창가 한 자리도 예약됩니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
