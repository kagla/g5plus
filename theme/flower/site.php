<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 꽃집 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'icon_color'=> array('#e23d63', '#fff1f2'),
    'name'      => '오늘꽃집',
    'slogan'    => '새벽 시장에서 온 꽃을 그날 묶어 그날 보내는 꽃집',
    'tel'       => '02-000-1212',
    'email'     => 'hello@example.com',
    'address'   => '서울 마포구 연남로 00길 0, 1층',
    'near'      => '홍대입구역 3번 출구에서 걸어서 7분',
    'map'       => array('query' => '연남동 꽃집', 'station' => '홍대입구역 3번 출구', 'marks' => array('경의선숲길', '연남파출소', '동진시장'), 'roads' => array('연남로', '성미산로')),
    'ways'      => array('지하철' => '홍대입구역 3번 출구에서 숲길을 따라 7분', '버스' => '연남동주민센터 정류장에서 2분', '주차' => '가게 앞 한 대, 10분'),
    'owner_word'=> '꽃 고르는 사람', 'owner' => '오늘이', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매업신고 0000-서울마포-0000', 'open_word' => '여는',
    'hours'     => array(array('화–토', array(2, 3, 4, 5, 6), '10:00', '20:00'), array('일요일', array(0), '10:00', '17:00'), array('월요일', array(1), '', '')),
    'hours_note'=> '월요일은 시장이 쉬는 날이라 저희도 쉽니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '네이버 블로그' => 'https://blog.naver.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('오늘꽃집' => 'about', '꽃 오래 보는 법' => 'care', '오시는 길' => 'location'),
    'shop_name' => '꽃 고르기', 'shop_lead' => '새벽 세 시 반에 고른 꽃으로 그날 묶습니다. 오후 세 시 전에 주문하시면 오늘 저녁에 받으십니다.',
    'form'      => array(
        'page' => 'contact', 'board' => 'inquiry', 'button' => '맞춤 주문', 'send' => '보내기', 'subject' => '맞춤 주문',
        'note' => '두 시간 안에 사진 몇 장과 함께 답을 드립니다.',
        'fields' => array(
            array('어떤 날이에요', 'pick', array('고백', '생일', '결혼식', '가게 여는 날', '위로', '그냥'), true), array('받는 날', 'date', '', true), array('생각하는 값', 'pick', array('3만원', '5만원', '10만원', '10만원 넘게')),
            array('좋아하는 색', 'text', '예) 살구색, 하얀색'), array('더 들려주세요', 'area', '예) 어머니 예순 번째 생신입니다. 향이 진한 꽃을 좋아하세요.'),
        ),
    ),
    'home'      => array(
        // 스크롤하면 장미가 핀다. 꽃 색은 히트상품으로 정한 상품의 여분필드1에 "꽃색,그늘색,바탕색" 으로 적는다. 뒤에 ",튤립" 을 붙이면 튤립 모양이 된다.
        'title'  => '오늘 핀 꽃만<br>보냅니다',
        'until'  => '15:00', // 이 시각까지 주문하면 오늘 받는다
        'goods'  => '오늘 묶은 꽃다발',
        // 어떤 날: 앞 글, 사진, 뒤 글, 상품 분류
        'days'   => array(array('고백', 'red', '하는 날', '10'), array('케이크', 'mix', '옆에', '20'), array('고맙다고', 'basket', '말할 때', '30'), array('아무 날도', 'vase', '아닌 날', '40')),
        'photos' => array('받은 분들이<br>보내 주신 사진', '꽃이 도착하면 한 장 올려 주세요. 다음 꽃다발에 한 송이를 더 넣어 드립니다.'),
        'week'   => array('금요일마다<br>한 다발', 'window'),
        'note'   => '꽃을 오래 보는 법',
    ),
    'faq'       => array(
        array('오늘 받을 수 있나요?', '오후 세 시 전에 주문하시면 서울 안에서는 오늘 저녁에 받으십니다. 다른 지역은 다음 날 낮에 도착합니다.'),
        array('사진과 똑같이 오나요?', '색과 크기는 같게, 꽃은 그날 가장 좋은 것으로 묶습니다. 꼭 넣고 싶은 꽃이 있으면 주문할 때 적어 주세요.'),
        array('보내기 전에 볼 수 있나요?', '네. 묶은 다음 사진을 보내 드리고, 마음에 들지 않으시면 다시 묶습니다.'),
        array('카드도 넣을 수 있나요?', '네. 주문서의 전하실 말씀에 적어 주시면 손으로 옮겨 적습니다.'),
        array('시든 꽃이 왔어요', '받으신 날 사진을 보내 주세요. 다음 날 새로 묶어 보내 드립니다.'),
    ),
    'menus' => array(
        array('꽃 이야기', 'about', array(array('오늘꽃집', 'about'), array('오래 보는 법', 'care'), array('꽃 공책', 'board:note'))), array('받은 분들', 'board:gift'),
        array('결혼식과 행사', 'event'), array('맞춤 주문', 'contact', array(array('맞춤 주문', 'contact'), array('주문 확인', 'board:inquiry'))), array('오시는 길', 'location', array(array('오시는 길', 'location'), array('소식', 'board:notice'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'gift' => array('받은 분들', 'photo', '고백|생일|고마움|그냥'), 'note' => array('꽃 공책', 'gallery', '돌보기|이달의 꽃|시장 이야기'), 'inquiry' => array('주문 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '새벽 세 시 반에 고릅니다', 'lead' => '어제 꽃은 팔지 않습니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'big', 'side' => 'top', 'text' => array('꽃 시장은 자정에 열어 아침이면 끝납니다. 가장 좋은 꽃은 세 시 반쯤 나오고, 저희는 그 시간에 갑니다.', '저녁까지 남은 꽃은 팔지 않고 동네 요양원에 보냅니다. 그래서 가게 이름이 오늘입니다.')),
            array('type' => 'steps', 'title' => '꽃 한 다발의 하루', 'class' => 'is_soft', 'items' => array(array('고르기', '줄기를 꺾어 물이 도는 꽃만 고릅니다.', '03:30'), array('물 올리기', '차가운 물에 네 시간을 재웁니다.', '05:00'), array('묶기', '주문서를 읽고 한 다발씩 묶습니다.', '10:00'), array('보내기', '사진을 보내 드리고 문을 나섭니다.', '16:00'))),
        )),
        'care' => array('title' => '오래 보는 법', 'lead' => '하루 일 분이면 일주일을 더 봅니다.', 'sections' => array(
            array('type' => 'steps', 'items' => array(array('줄기 자르기', '받자마자 끝을 비스듬히 2cm 자릅니다.', '첫날'), array('잎 떼기', '물에 잠기는 잎은 모두 뗍니다.', '첫날'), array('물 갈기', '매일 차가운 물로 갈고 꽃병도 헹굽니다.', '매일'), array('자리 옮기기', '밤에는 가장 추운 곳에 둡니다. 냉장고 옆은 안 됩니다.', '밤마다'))),
            array('type' => 'faq', 'title' => '자주 묻는 질문', 'class' => 'is_soft'),
        )),
        'event' => array('title' => '결혼식과 행사', 'lead' => '한 달 전에 한 번, 전날에 한 번 만납니다.', 'sections' => array(
            array('type' => 'cards', 'cols' => 3, 'items' => array(array('img' => 'bride', 'title' => '신부 꽃다발', 'text' => '드레스 사진을 보내 주시면 세 가지를 그려 드립니다.', 'meta' => '150,000원부터'), array('img' => 'table', 'title' => '식탁 꽃', 'text' => '마주 앉은 사람의 얼굴을 가리지 않는 높이로 꽂습니다.', 'meta' => '한 자리 35,000원부터'), array('img' => 'stool', 'title' => '가게 여는 날', 'text' => '화환 대신 오래 두고 볼 화분을 권합니다.', 'meta' => '80,000원부터'))),
            array('type' => 'cta', 'text' => '날짜부터 알려 주세요', 'sub' => '하루에 한 결혼식만 맡습니다.'),
        )),
        'contact' => array('title' => '어떤 날이에요?', 'lead' => '들려주신 이야기로 꽃을 고릅니다.', 'sections' => array(array('type' => 'form'))),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
    ),
);
