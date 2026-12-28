<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 빵집 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 빵 나오는 때는 상품의 여분필드에 적는다. 1 그림 이름(breads.php), 2 나오는 시각(하루 두 번이면 9:00,16:30), 3 보통 다 나가는 시각(같은 차례)
return array(
    'icon_color'=> array('#8a4310', '#ffffff'),
    'name'      => '방금',
    'slogan'    => '빵 나오는 시각을 알려 주는 빵집',
    'tel'       => '02-000-0700',
    'email'     => 'hello@example.com',
    'address'   => '서울 성북구 보문로 000, 1층',
    'near'      => '보문역 5번 출구에서 걸어서 4분',
    'map'       => array('query' => '보문역', 'station' => '보문역 5번 출구', 'marks' => array('성북천', '보문시장', '보문동 주민센터'), 'roads' => array('보문로', '지봉로')),
    'ways'      => array('지하철' => '6호선, 우이신설선 보문역 5번 출구에서 걸어서 4분', '버스' => '보문역 정류장에서 내려 성북천 쪽으로 2분', '자전거' => '가게 앞 거치대에 여섯 대'),
    'sun'       => array(37.59, 127.02), // 해 뜨고 지는 시각을 셈할 위도와 경도
    'owner_word'=> '굽는 사람', 'owner' => '네시반', 'biz_no' => '000-00-00000', 'extra_no' => '영업신고 제0000-0000000호', 'open_word' => '여는',
    'hours'     => array(array('화요일–금요일', array(2, 3, 4, 5), '07:00', '20:00'), array('주말', array(0, 6), '07:00', '20:00'), array('월요일', array(1), '', '')),
    'hours_note'=> '빵이 다 나가면 일찍 닫습니다. 첫 화면에 바로 나옵니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('방금' => 'about', '집에서 먹는 법' => 'keepwell', '오시는 길' => 'location'),
    'shop_name' => '빵', 'shop_lead' => '담아 두고 오시면 나온 시각에 맞춰 따로 빼 둡니다.',
    'form'      => array(
        'page' => 'visit', 'board' => 'inquiry', 'button' => '맡아 두기', 'send' => '부탁하기', 'subject' => '빵 맡아 달라는 부탁',
        'note' => '십 분 안에 문자로 답해 드립니다. 저녁 여덟 시까지 맡아 둡니다.',
        'fields' => array(
            array('맡아 둘 빵', 'pick', array('식빵', '크루아상', '베이글', '소금빵', '단팥빵', '바게트', '깜빠뉴', '치아바타', '포카치아', '시나몬롤', '소보로', '마들렌'), true),
            array('몇 개', 'number', '', true), array('오실 날', 'date', '', true), array('오실 시각', 'text', '예) 5시 20분', true),
            array('남길 말', 'area', '예) 식빵은 두껍게 썰어 주세요. 다른 빵도 함께 적으셔도 됩니다.'),
        ),
    ),
    'home'      => array(
        'close'   => 20, // 이 시각이 지나면 내일 첫 빵을 말한다
        'words'   => array('지금 있는 것', '다음'),
        'tints'   => array('#1a2449', '#4a5a9c', '#f7bfae', '#ffe59a', '#d3ebf8', '#ffdc93', '#f79f7c', '#5b4f8f', '#161f40'), // 밤, 새벽, 해 뜰 때, 아침, 한낮, 늦은 오후, 해 질 때, 어스름, 밤
        'times'   => array('하루에 열네 번 굽습니다', '나온 지 한 시간 안이 제일 맛있습니다. 다 나간 빵을 담으시면 다음 날 것으로 빼 둡니다.'),
        'story'   => array('이 시각에 온 사람들', '날은 달라도 오는 시각은 같습니다.'),
        'keep'    => array('하나만 맡아 주세요', '늦으시는 날에는 글을 남겨 주세요.'),
        'wish'    => array('다음 달에 구울 빵', '표가 가장 많은 빵 하나를 새로 굽습니다.'),
        'sets'    => array('가져가는 것', '잼과 주머니는 언제나 있습니다.'),
        'first'   => '전날 저녁에 치댄 반죽입니다. 밤새 냉장고에서 천천히 부풉니다.',
    ),
    'faq'       => array(
        array('시간표대로 꼭 나오나요?', '십 분쯤 이르거나 늦습니다. 비가 오면 반죽이 늦게 부풀어 더 늦습니다.'),
        array('다 나갔으면 어떻게 하나요?', '소금빵과 식빵은 오후에 한 번 더 굽습니다. 다른 빵은 전날까지 맡아 달라고 해 주세요.'),
        array('맡아 둔 빵은 언제까지 있나요?', '저녁 여덟 시까지 둡니다. 더 늦으시면 문자를 주세요.'),
        array('버터나 달걀이 안 들어간 빵이 있나요?', '바게트, 깜빠뉴, 치아바타, 베이글에는 버터도 달걀도 우유도 넣지 않습니다. 같은 오븐에서 굽습니다.'),
        array('택배로 보내 주시나요?', '깜빠뉴와 마들렌, 잼만 보냅니다. 화요일부터 목요일까지 보냅니다.'),
    ),
    'menus' => array(
        array('빵 먹은 이야기', 'board:story'), array('맡아 주세요', 'board:keep', array(array('게시판에 남기기', 'board:keep'), array('신청서로 부탁하기', 'visit'))), array('구워 주세요', 'board:wish'),
        array('방금', 'about', array(array('방금', 'about'), array('집에서 먹는 법', 'keepwell'), array('오시는 길', 'location'), array('자주 묻는 질문', 'faq'), array('소식', 'board:notice'), array('부탁 확인', 'board:inquiry'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'story' => array('빵 먹은 이야기', 'talk', '식빵|크루아상|베이글|소금빵|단팥빵|바게트|깜빠뉴|치아바타|포카치아|시나몬롤|소보로|마들렌'), 'keep' => array('맡아 주세요', 'talk'), 'wish' => array('구워 주세요', 'talk', '', array(), array('bo_use_good' => 1)), 'inquiry' => array('부탁 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '네 시 반에 불을 켭니다', 'lead' => '빵집에서 가장 먼저 알려 드릴 것은 시각입니다.', 'sections' => array(
            array('type' => 'text', 'text' => array('가게를 열고 석 달 동안 가장 많이 들은 말은 “소금빵 언제 나와요?”였습니다. 유리문에 종이를 붙였다가, 칠판에 적었다가, 홈페이지 첫 화면에 적기로 했습니다.', '화면을 켜면 지금 나온 빵이 보입니다. 아직이면 몇 분 남았는지 보입니다. 그 시각에 맞춰 나오시면 됩니다.')),
            array('type' => 'people', 'title' => '굽는 사람들', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '네시반', 'role' => '반죽, 식빵', 'text' => '네 시 반에 불을 켭니다. 그래서 이름이 네시반입니다.'), array('img' => '', 'name' => '칼집', 'role' => '바게트, 깜빠뉴', 'text' => '칼집 다섯 번에 삼 초. 망설이면 갈라지지 않습니다.'), array('img' => '', 'name' => '계산대', 'role' => '맡아 두기, 답장', 'text' => '맡아 달라는 글에는 제가 답합니다.'))),
        )),
        'keepwell' => array('title' => '집에서 먹는 법', 'lead' => '그날 못 드시면 바로 얼리세요. 냉장고는 안 됩니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('빵', '그날', '다음 날부터'), 'rows' => array(array('식빵', '그대로', '한 장씩 얼렸다가 바로 굽습니다'), array('소금빵, 크루아상', '그대로', '180도에서 4분, 끄고 2분'), array('바게트, 치아바타', '저녁까지', '겉에 물을 묻혀 200도에서 5분'), array('깜빠뉴', '사흘까지', '썰어 얼리면 한 달'), array('단팥빵, 소보로', '그대로', '전자레인지 15초'), array('마들렌', '이틀째가 더 맛있습니다', '일주일까지')), 'note' => '에어프라이어도 같은 온도와 시간입니다.'),
            array('type' => 'steps', 'title' => '얼리는 차례', 'class' => 'is_soft', 'items' => array(array('식힙니다', '따뜻할 때 싸면 물이 맺힙니다. 한 시간 둡니다.'), array('한 번 먹을 만큼 쌉니다', '랩으로 꼭 싸서 봉지에 한 번 더 넣습니다.'), array('녹이지 않고 굽습니다', '언 채로 넣어야 겉은 바삭하고 속은 촉촉합니다.'))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'visit' => array('title' => '맡아 달라고 하기', 'lead' => '값은 오셔서 내시면 됩니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
