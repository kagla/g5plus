<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 필라테스 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 수업은 home 의 classes 에 한 번만 적고, 시간표(week)에서는 이름으로 부른다. 사진은 img 폴더의 파일 이름(.webp 빼고)을 적는다.
return array(
    'icon_color'=> array('#c4261f', '#ffffff'),
    'name'      => '숨 필라테스',
    'slogan'    => '숨부터 고르고 시작하는 필라테스',
    'tel'       => '02-000-0406',
    'email'     => 'hello@example.com',
    'address'   => '서울 마포구 월드컵로 000, 3층',
    'near'      => '망원역 1번 출구에서 걸어서 5분',
    'map'       => array('query' => '망원역', 'station' => '망원역 1번 출구', 'marks' => array('망원시장', '성산초등학교', '우체국'), 'roads' => array('월드컵로', '포은로')),
    'ways'      => array('지하철' => '6호선 망원역 1번 출구에서 걸어서 5분', '버스' => '망원역 정류장에서 2분', '주차' => '건물 지하 두 시간 무료'),
    'owner_word'=> '원장', 'owner' => '해든', 'biz_no' => '000-00-00000', 'extra_no' => '체육시설업 신고 000', 'open_word' => '여는',
    'hours'     => array(array('평일', array(1, 2, 3, 4, 5), '06:40', '21:10'), array('토요일', array(6), '08:40', '12:40'), array('일요일', array(0), '', '')),
    'hours_note'=> '수업이 없는 낮에는 문이 잠겨 있을 수 있습니다. 전화 주세요.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('숨' => 'about', '수업' => 'classes', '오시는 길' => 'location'),
    'shop_name' => '회원권과 소품', 'shop_lead' => '회원권은 산 날이 아니라 처음 오신 날부터 셉니다.',
    'form'      => array(
        'page' => 'join', 'board' => 'inquiry', 'button' => '자리 잡기', 'send' => '자리 잡기', 'subject' => '자리 잡기',
        'note' => '한 시간 안에 문자로 자리를 알려 드립니다.',
        'fields' => array(
            array('오실 날', 'date', '', true), array('수업', 'pick', array('숨 고르기', '등 펴기', '리포머', '아이와 함께', '천천히', '세게'), true), array('시간', 'text', '예) 19:00'), array('해 보셨나요', 'pick', array('처음이에요', '조금 해 봤어요', '오래 했어요')),
            array('미리 알려 주실 것', 'area', '예) 작년에 허리를 다쳤습니다. 지금은 걷는 데 문제없어요.'),
        ),
    ),
    'home'      => array(
        'word'    => '숨',
        'hold'    => array('누르고 있는 동안<br>들이쉬세요', '놓으면 내쉽니다. 세 번이면 어느 수업부터 하실지 알려 드립니다.'),
        // 수업: 이름 => array(누가 듣는지, 몇 분, 몇 명, 들숨 초, 날숨 초). 시간표의 글자가 이 박자로 굵어졌다 가늘어진다
        'classes' => array(
            '숨 고르기'   => array('누워서 시작하고 싶은 분', 50, 6, 4, 6),
            '등 펴기'     => array('하루 종일 앉아 있는 분', 50, 6, 3, 5),
            '리포머'      => array('기구를 써 보고 싶은 분', 50, 4, 3, 3),
            '아이와 함께' => array('아이와 떨어지기 어려운 분', 40, 5, 4, 4),
            '천천히'      => array('예순이 넘어 시작하는 분', 50, 6, 5, 7),
            '세게'        => array('땀을 내고 싶은 분', 45, 6, 2, 2),
        ),
        // 들숨을 재고 권하는 수업: array(몇 초부터, 수업 이름)
        'fit'     => array(array(0, '숨 고르기'), array(3, '등 펴기'), array(5, '리포머')),
        // 시간표: 요일(0 일요일 – 6 토요일) => array(시작 시각, 수업 이름, 선생님)
        'week'    => array(
            0 => array(),
            1 => array(array('07:00', '숨 고르기', '해든'), array('10:00', '천천히', '윤슬'), array('12:10', '등 펴기', '해든'), array('19:00', '리포머', '윤슬'), array('20:10', '세게', '해든')),
            2 => array(array('07:00', '리포머', '윤슬'), array('10:30', '아이와 함께', '도담'), array('12:10', '숨 고르기', '해든'), array('19:00', '등 펴기', '도담'), array('20:10', '리포머', '윤슬')),
            3 => array(array('07:00', '세게', '해든'), array('10:00', '천천히', '윤슬'), array('12:10', '리포머', '윤슬'), array('19:00', '숨 고르기', '도담'), array('20:10', '등 펴기', '해든')),
            4 => array(array('07:00', '등 펴기', '해든'), array('10:30', '아이와 함께', '도담'), array('12:10', '세게', '해든'), array('19:00', '리포머', '윤슬'), array('20:10', '숨 고르기', '도담')),
            5 => array(array('07:00', '숨 고르기', '도담'), array('10:00', '천천히', '윤슬'), array('12:10', '등 펴기', '해든'), array('19:00', '세게', '해든'), array('20:10', '리포머', '윤슬')),
            6 => array(array('09:00', '아이와 함께', '도담'), array('10:20', '리포머', '윤슬'), array('11:40', '숨 고르기', '해든')),
        ),
        'rest'    => array('쉬는 날', '집에서는 세 번만 깊게 쉬세요.'),
        'who'     => array('이런 분들이 옵니다', array(array('back', '등 펴기'), array('mom', '아이와 함께'), array('old', '천천히'))),
        'diary'   => array('숨 일기', '들숨이 길었던 날은 글자도 굵습니다.'),
        'pass'    => array('몇 번 오실래요', '첫 수업만 해 보고 가셔도 됩니다.'),
        'goods'   => '집에서 쓰는 것',
    ),
    'faq'       => array(
        array('몸이 뻣뻣한데 괜찮나요?', '네. 손이 무릎까지만 닿아도 됩니다. 첫 달에는 늘리기보다 숨 쉬는 법을 먼저 합니다.'),
        array('다친 적이 있어요', '신청서에 적어 주세요. 치료를 받고 계시면 먼저 담당 의사에게 물어보시고, 하면 안 되는 동작을 알려 주시면 빼고 합니다.'),
        array('무엇을 입고 가나요?', '무릎이 굽혀지는 옷이면 됩니다. 신발은 신지 않습니다. 양말은 빌려 드립니다.'),
        array('못 가게 되면요?', '세 시간 전까지 알려 주시면 횟수가 줄지 않습니다.'),
        array('회원권은 언제까지 쓰나요?', '열 번은 석 달, 스무 번은 여섯 달입니다. 다치거나 이사하시면 남은 만큼 돌려드립니다.'),
    ),
    'menus' => array(
        array('시간표', 'classes', array(array('수업', 'classes'), array('처음 오시는 날', 'first'), array('자주 묻는 질문', 'faq'))), array('숨 일기', 'board:breath'), array('물어보기', 'board:ask'),
        array('숨', 'about', array(array('숨', 'about'), array('오시는 길', 'location'), array('소식', 'board:notice'), array('신청 확인', 'board:inquiry'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'breath' => array('숨 일기', 'talk', '2초|3초|4초|5초|6초|7초|8초'), 'ask' => array('물어보기', 'talk'), 'inquiry' => array('신청 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '숨이 먼저입니다', 'lead' => '배에 힘을 주기 전에 숨을 쉽니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'sea', 'side' => 'right', 'text' => array('힘든 동작을 하면 다들 숨을 참습니다. 참으면 어깨가 올라가고, 어깨가 올라가면 목으로 버팁니다. 다음 날 배가 아니라 목이 아픈 까닭입니다.', '그래서 첫 십 분은 누워서 숨만 쉽니다. 갈비뼈 옆에 손을 대고, 손이 밀려날 때까지 들이쉽니다. 여기까지 되면 나머지는 천천히 따라옵니다.')),
            array('type' => 'people', 'title' => '가르치는 사람', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '해든', 'role' => '원장. 숨 고르기, 등 펴기, 세게', 'text' => '세는 소리가 큽니다.'), array('img' => '', 'name' => '윤슬', 'role' => '리포머, 천천히', 'text' => '용수철을 하나 빼는 것부터 합니다.'), array('img' => '', 'name' => '도담', 'role' => '아이와 함께, 숨 고르기', 'text' => '아이가 울면 노래를 부릅니다.'))),
        )),
        'classes' => array('title' => '수업', 'lead' => '여섯 가지입니다. 박자로 나누었습니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('수업', '누가 듣나요', '숨', '시간', '자리'), 'rows' => array(array('숨 고르기', '누워서 시작하고 싶은 분', '4초, 6초', '50분', '6명'), array('등 펴기', '하루 종일 앉아 있는 분', '3초, 5초', '50분', '6명'), array('리포머', '기구를 써 보고 싶은 분', '3초, 3초', '50분', '4명'), array('아이와 함께', '아이와 떨어지기 어려운 분', '4초, 4초', '40분', '5명'), array('천천히', '예순이 넘어 시작하는 분', '5초, 7초', '50분', '6명'), array('세게', '땀을 내고 싶은 분', '2초, 2초', '45분', '6명')), 'note' => '숨은 들이쉬는 시간과 내쉬는 시간입니다.'),
            array('type' => 'items', 'title' => '회원권과 소품', 'class' => 'is_soft', 'count' => 4, 'more' => '모두 보기'),
        )),
        'first' => array('title' => '처음 오시는 날', 'lead' => '십 분만 일찍 오세요.', 'sections' => array(
            array('type' => 'steps', 'items' => array(array('이야기', '아픈 곳과 하기 싫은 동작을 묻습니다.'), array('숨', '누워서 열 번 쉽니다. 들숨과 날숨이 몇 초인지 재어 적어 둡니다.'), array('움직임', '숨에 맞춰 세 동작만 합니다. 더 하고 싶을 때 멈춥니다.'))),
            array('type' => 'checks', 'title' => '챙겨 오실 것', 'class' => 'is_soft', 'items' => array('무릎이 굽혀지는 옷', '물 한 병', '머리끈')),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'join' => array('title' => '자리 잡기', 'lead' => '첫 수업은 만 오천 원입니다. 오셔서 내세요.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
