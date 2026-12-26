<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 펜션 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'icon_color'=> array('#2f5a49', '#ffffff'),
    'name'      => '물숲펜션',
    'slogan'    => '물가의 숲, 방 세 개',
    'tel'       => '033-000-4545',
    'email'     => 'hello@example.com',
    'address'   => '강원 인제군 기린면 방태산길 000',
    'near'      => '서울양양고속도로 인제 나들목에서 25분',
    'map'       => array('query' => '방태산자연휴양림', 'station' => '인제 나들목', 'marks' => array('현리 터미널', '하나로마트', '방태산 입구'), 'roads' => array('내린천로', '방태산길')),
    'ways'      => array('자동차' => '인제 나들목에서 25분. 마지막 3km 는 좁은 숲길입니다', '버스' => '현리 터미널까지 오시면 모시러 갑니다 (16시, 18시)', '장보기' => '현리 하나로마트가 마지막 가게입니다'),
    'owner_word'=> '대표', 'owner' => '한물숲', 'biz_no' => '000-00-00000', 'extra_no' => '농어촌민박 신고 제0000-00호', 'open_word' => '전화',
    'hours'     => array(array('매일', array(0, 1, 2, 3, 4, 5, 6), '09:00', '20:00')),
    'hours_note'=> '들어오는 시간 15시, 나가는 시간 11시입니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '네이버 블로그' => 'https://blog.naver.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('방' => 'rooms', '머무는 법' => 'guide', '오시는 길' => 'location'),
    'shop_name' => '미리 주문', 'shop_lead' => '들어오시기 전에 방에 놓아두겠습니다. 이틀 전까지 주문해 주세요.',
    'form'      => array(
        'page' => 'reserve', 'board' => 'inquiry', 'button' => '예약하기', 'send' => '예약 신청하기', 'subject' => '예약 신청',
        'note' => '빈 방인지 확인하고 두 시간 안에 전화드립니다. 입금하시면 확정됩니다.',
        'fields' => array(
            array('방', 'pick', array('숲방', '물방', '별채'), true), array('들어오는 날', 'date', '', true), array('며칠 밤', 'number', '예) 2', true), array('인원', 'number', '예) 3', true),
            array('도착 시간', 'time', array('15시', '16시', '17시', '18시', '19시 이후')), array('알려 주실 것', 'area', '아이 나이, 반려견 크기, 터미널에서 모시러 갈지를 적어 주세요.'),
        ),
    ),
    'home'      => array(
        'title'  => '물가의 숲에서<br>하루를 보냅니다',
        // 하루의 장면: 시각, 제목, 한마디, 창에 비치는 사진. 쇼핑몰 상품의 여분필드1 에 같은 시각을 적으면 그 장면에 상품이 함께 나온다.
        'day'    => array(
            array('06:40', '물안개가 걷힙니다', '계곡 소리에 먼저 눈이 떠집니다. 숲길은 방문을 열면 바로 시작합니다.', 'path'),
            array('09:00', '문고리에 아침이 걸려 있습니다', '갓 구운 빵과 달걀, 과일을 바구니에 담아 두고 갑니다.', 'basket'),
            array('13:30', '하는 일은 없습니다', '마루에 앉아 산을 봅니다. 와이파이는 일부러 느리게 두었습니다.', 'deck'),
            array('17:20', '해 지기 전에 불을 붙입니다', '고기와 채소만 가져오세요. 숯과 석쇠는 마당에 준비해 둡니다.', 'grill'),
            array('19:10', '물이 하늘과 같은 색이 됩니다', '앞마당 연못에서 십 분 동안만 보입니다.', 'dusk'),
            array('22:30', '불을 끄면 별이 켜집니다', '마당 불은 열 시에 모두 끕니다. 고개만 들면 됩니다.', 'fire'),
        ),
        'night'  => array('머문 이야기', '다녀가신 분이 글을 남기면 풍등이 하나 더 떠오릅니다.'),
        // 방: 이름, 한마디, 크기, 인원, 주중, 주말, 사진들
        'rooms'  => array(
            array('숲방', '침대에 누우면 창에 나무만 보입니다', '26㎡', '2명', '140,000원', '190,000원', 'bed'),
            array('물방', '계곡 쪽으로 난 거실이 있습니다', '43㎡', '2–4명', '190,000원', '260,000원', 'living'),
            array('별채', '마루와 흔들의자가 있는 집 한 채', '66㎡', '4–6명', '290,000원', '390,000원', 'porch'),
        ),
    ),
    'faq'       => array(
        array('반려견과 함께 묵을 수 있나요?', '별채에서만 됩니다. 두 마리까지, 한 마리에 20,000원입니다. 밥그릇과 배변 패드를 준비해 둡니다.'),
        array('바비큐는 어떻게 하나요?', '미리 주문에서 숯과 석쇠를 고르시면 원하는 시간에 불을 붙여 드립니다. 비가 와도 지붕 아래에서 할 수 있습니다.'),
        array('몇 시까지 들어갈 수 있나요?', '밤 아홉 시까지는 직접 맞이하고, 그 뒤에는 문 번호를 보내 드립니다. 산길이 어두우니 해 지기 전에 오시길 권합니다.'),
        array('취소하면 돌려받나요?', '이레 전까지는 모두, 사흘 전까지는 절반을 돌려드립니다. 눈비로 길이 막히면 언제든 모두 돌려드립니다.'),
        array('휴대폰이 되나요?', '방에서는 되고 숲길에서는 안 됩니다.'),
    ),
    'menus' => array(
        array('방', 'rooms'), array('머무는 법', 'guide', array(array('머무는 법', 'guide'), array('자주 묻는 질문', 'faq'))), array('오시는 길', 'location'),
        array('머문 이야기', 'board:stay', array(array('머문 이야기', 'board:stay'), array('소식', 'board:notice'))), array('예약', 'reserve', array(array('예약하기', 'reserve'), array('예약 확인', 'board:inquiry'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'stay' => array('머문 이야기', 'photo', '숲방|물방|별채'), 'inquiry' => array('예약 확인', 'inquiry')),
    'pages' => array(
        'rooms' => array('title' => '방 세 개', 'lead' => '하루에 세 팀만 묵습니다. 방마다 화장실과 작은 부엌이 있습니다.', 'sections' => array(
            array('type' => 'cards', 'cols' => 3, 'items' => array(
                array('img' => 'bed', 'title' => '숲방', 'text' => '큰 침대 하나, 책상, 숲으로 난 창', 'meta' => '26㎡ · 2명'), array('img' => 'living', 'title' => '물방', 'text' => '침실 하나, 거실, 계곡 쪽 발코니', 'meta' => '43㎡ · 2–4명'), array('img' => 'porch', 'title' => '별채', 'text' => '침실 둘, 마루, 마당과 흔들의자', 'meta' => '66㎡ · 4–6명 · 반려견'),
            )),
            array('type' => 'table', 'title' => '하룻밤 비용', 'class' => 'is_soft', 'head' => array('방', '일–목', '금', '토·쉬는 날 전날', '한 명 추가'), 'rows' => array(array('숲방', '140,000원', '160,000원', '190,000원', '–'), array('물방', '190,000원', '220,000원', '260,000원', '20,000원'), array('별채', '290,000원', '330,000원', '390,000원', '20,000원')), 'note' => '7월 20일부터 8월 20일까지는 토요일 비용을 받습니다. 사흘 이상 묵으시면 10% 덜 받습니다.'),
            array('type' => 'items', 'title' => '함께 주문하면 방에 놓아둡니다', 'count' => 5, 'cols' => 5),
        )),
        'guide' => array('title' => '머무는 법', 'lead' => '조용한 곳이라 약속이 몇 가지 있습니다.', 'sections' => array(
            array('type' => 'steps', 'items' => array(array('들어오기', '방 앞에 차를 대고 들어오시면 됩니다. 열쇠는 문에 꽂혀 있습니다.', '15시'), array('불 피우기', '원하는 시간에 숯불을 붙여 드립니다.', '17–20시'), array('불 끄기', '마당 불을 모두 끄고 별을 봅니다.', '22시'), array('나가기', '이불은 그대로 두고 가세요.', '11시'))),
            array('type' => 'checks', 'title' => '방에 있는 것', 'class' => 'is_soft', 'items' => array('수건과 비누, 머리 말리개', '냄비와 프라이팬, 그릇 여섯 벌', '커피콩과 손으로 돌리는 그라인더', '모기장과 모기향', '우산과 장화', '책 삼백 권')),
            array('type' => 'text', 'img' => 'camp', 'title' => '없는 것', 'text' => array('텔레비전과 노래방 기계가 없습니다. 음악은 방 안에서만 들어 주세요.', '매점이 없습니다. 현리 하나로마트에서 장을 보고 들어오시는 것이 좋습니다.')),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'cta', 'text' => '터미널로 모시러 갈까요?', 'sub' => '16시와 18시, 현리 터미널 앞으로 갑니다.'))),
        'reserve' => array('title' => '예약하기', 'lead' => '두 시간 안에 전화드립니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
