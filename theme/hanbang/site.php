<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 한의원 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'name'      => '솔담한의원',
    'slogan'    => '몸이 스스로 낫도록 돕습니다',
    'tel'       => '031-000-7582',
    'fax'       => '031-000-7583',
    'email'     => 'hello@example.com',
    'address'   => '경기 성남시 분당구 솔밭로 000, 1층',
    'near'      => '서현역 5번 출구에서 걸어서 7분',
    'map'       => array('query' => '서현역', 'station' => '서현역 5번 출구', 'marks' => array('도서관', '솔밭공원', '초등학교'), 'roads' => array('솔밭로', '중앙로')),
    'ways'      => array('지하철' => '수인분당선 서현역 5번 출구, 솔밭공원을 지나 왼쪽', '버스' => '솔밭공원 앞에서 내리면 바로 건너편', '주차' => '한의원 앞 여섯 자리, 꽉 차면 공원 주차장 1시간 지원'),
    'owner_word'=> '원장', 'owner' => '윤솔담', 'biz_no' => '000-00-00000', 'open_word' => '진료',
    'hours'     => array(array('평일', array(1, 2, 3, 5), '09:00', '19:00'), array('목요일', array(4), '09:00', '13:00'), array('토요일', array(6), '09:00', '15:00'), array('일 · 공휴일', array(0), '', '')),
    'lunch'     => array('13:00', '14:00'),
    'hours_note'=> '침 치료는 끝나는 시간 40분 전까지 오셔야 받으실 수 있습니다.',
    'sns'       => array('네이버 블로그' => 'https://blog.naver.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('솔담 이야기' => 'about', '진료' => 'care', '비용' => 'price'),
    'form'      => array(
        'page' => 'reserve', 'board' => 'inquiry', 'button' => '진료 예약', 'send' => '예약 신청하기', 'subject' => '진료 예약',
        'note' => '문자로 확인 답장을 드립니다. 당일 예약은 전화가 빠릅니다.',
        'fields' => array(
            array('오시는 까닭', 'pick', array('허리·목', '소화', '잠', '감기·비염', '산후 조리', '어린이', '교통사고', '보약'), true),
            array('원하는 날짜', 'date', '', true), array('원하는 시간', 'time', array('오전', '오후', '저녁')),
            array('드시는 약', 'text', '예) 혈압약, 없으면 비워 두세요'), array('더 하실 말씀', 'area', '언제부터 불편했는지, 병원에서 들은 이야기가 있으면 적어 주세요.'),
        ),
    ),
    'home'      => array(
        'title' => array('천천히', '깊게', '낫습니다'), // 세로로 쓰는 글. 한 줄에 하나씩
        'text'  => '맥을 짚고 배를 눌러 보고 혀를 봅니다. 아픈 곳만이 아니라 아프게 된 까닭을 찾는 데 시간을 씁니다.',
        // 약장: 이름, 한자, 설명, 하는 치료, 횟수, 비용
        'drawers' => array(
            array('허리·목', '腰', '오래 앉아 굳은 근육과 틀어진 관절을 함께 봅니다. 급성으로 삐끗한 허리는 그날부터 치료합니다.', '침, 추나, 부항', '주 2회, 3 – 6주', '건강보험 적용'),
            array('소화', '脾', '늘 더부룩하고 자주 체하는 분은 위장의 힘부터 기릅니다. 먹는 시간과 양도 같이 조절합니다.', '침, 뜸, 한약', '주 1회, 4 – 8주', '건강보험 적용, 한약 별도'),
            array('잠', '眠', '잠들지 못하는지, 자주 깨는지, 자도 피곤한지에 따라 처방이 다릅니다.', '한약, 침, 귀침', '주 1회, 4주', '한약 15일 18만원부터'),
            array('감기·비염', '鼻', '찬바람만 불면 코가 막히는 분은 몸을 덥히는 치료를 합니다. 열이 높으면 먼저 병원으로 보내 드립니다.', '침, 보험 한약', '2 – 3회', '건강보험 적용'),
            array('산후 조리', '産', '늘어난 관절을 보호하고 부기를 내립니다. 젖을 먹이는 동안 쓸 수 있는 약재만 씁니다.', '한약, 뜸, 약한 침', '6 – 8주', '첩약 20일 26만원부터'),
            array('어린이', '兒', '자주 아픈 아이, 밥을 안 먹는 아이. 아프지 않은 스티커 침부터 시작합니다.', '스티커 침, 한약', '주 1회', '건강보험 적용, 한약 별도'),
            array('교통사고', '車', '사고 뒤 며칠 지나 아픈 경우가 많습니다. 자동차보험으로 본인 부담 없이 치료합니다.', '침, 추나, 한약', '주 2 – 3회', '자동차보험 적용'),
            array('보약', '補', '체질과 맥에 맞추지 않은 보약은 권하지 않습니다. 필요 없으면 그렇게 말씀드립니다.', '한약', '15 – 30일', '15일 20만원부터'),
        ),
    ),
    'faq'       => array(
        array('한약은 얼마나 걸려 받나요?', '진료받은 다음 날 달여서 그다음 날 받으십니다. 택배로도 보내 드립니다.'),
        array('한약이 간에 나쁘지 않나요?', '식약처 기준을 통과한 약재만 씁니다. 간 수치가 높은 분은 피검사 결과를 보고 처방을 바꾸거나 쓰지 않습니다.'),
        array('침이 무서운데요', '머리카락 굵기의 일회용 침을 씁니다. 그래도 무서우면 뜸과 부항으로 시작하셔도 됩니다.'),
        array('실손보험이 되나요?', '침과 추나처럼 건강보험이 되는 치료는 대부분 됩니다. 보약과 비급여 한약은 되지 않습니다.'),
    ),
    'menus' => array(
        array('솔담 이야기', 'about', array(array('솔담 이야기', 'about'), array('원장', 'doctor'), array('약재', 'herbs'), array('오시는 길', 'location'))),
        array('진료', 'care', array(array('진료 안내', 'care'), array('추나와 침', 'therapy'), array('한약', 'decoction'))),
        array('비용', 'price'),
        array('절기 편지', 'board:letter', array(array('절기 편지', 'board:letter'), array('알림', 'board:notice'))),
        array('예약', 'reserve', array(array('진료 예약', 'reserve'), array('예약 확인', 'board:inquiry'), array('자주 묻는 질문', 'faq'))),
    ),
    'boards' => array('notice' => array('알림', 'list'), 'letter' => array('절기 편지', 'gallery'), 'inquiry' => array('예약 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '소나무처럼 오래', 'lead' => '솔밭 옆에서 2009년부터 진료하고 있습니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'pot', 'title' => '진료실 문을 열면', 'text' => array('먼저 차를 한 잔 드립니다. 급히 걸어온 맥은 제 모습이 아니기 때문입니다. 차를 다 마실 때쯤이면 맥도 말도 느긋해집니다.', '처음 오신 분은 30분, 다시 오신 분은 15분을 비워 둡니다. 한 시간에 네 분을 넘기지 않습니다.'), 'sign' => '원장 윤솔담'),
            array('type' => 'text', 'img' => 'roof', 'side' => 'left', 'title' => '솔담이라는 이름', 'text' => array('솔은 소나무, 담은 맑은 못입니다. 소나무처럼 변하지 않고 못처럼 가라앉은 자리였으면 해서 지었습니다.')),
            array('type' => 'cards', 'title' => '세 가지 약속', 'class' => 'is_soft', 'items' => array(array('icon' => 'hand-heart', 'title' => '맥부터 짚습니다', 'text' => '검사지를 보기 전에 손으로 먼저 살핍니다.'), array('icon' => 'leaf', 'title' => '약재를 보여 드립니다', 'text' => '무엇이 왜 들어갔는지 처방전에 풀어 적습니다.'), array('icon' => 'hospital', 'title' => '필요하면 병원으로', 'text' => '한의원에서 할 일이 아니면 바로 말씀드립니다.'))),
        )),
        'doctor' => array('title' => '원장', 'sections' => array(array('type' => 'people', 'items' => array(array('img' => '', 'name' => '윤솔담', 'role' => '원장 · 한의사', 'text' => '빨리 낫게 해 드리겠다는 말은 하지 않습니다. 대신 덜 다시 아프게 하겠습니다.', 'list' => array('한의학 박사', '한방내과 전문의', '척추신경추나의학회 정회원', '전 한방병원 내과 과장')))), array('type' => 'cta', 'text' => '첫 진료는 30분을 비워 둡니다'))),
        'herbs' => array('title' => '약재', 'lead' => '흙이 묻은 채로 들어와 씻고 말리고 써는 일까지 여기서 합니다.', 'sections' => array(
            array('type' => 'cards', 'cols' => 4, 'items' => array(array('img' => 'root', 'title' => '뿌리', 'text' => '인삼, 당귀, 도라지. 기운을 붙잡는 약재입니다.'), array('img' => 'leaf', 'title' => '잎', 'text' => '박하, 쑥, 자소엽. 겉의 열을 흩습니다.'), array('img' => 'spice', 'title' => '열매와 씨', 'text' => '산수유, 구기자, 오미자. 새는 것을 거둡니다.'), array('img' => 'pine', 'title' => '껍질과 가지', 'text' => '계피, 두충, 솔잎. 속을 덥히고 뼈를 돕습니다.'))),
            array('type' => 'checks', 'title' => '이렇게 관리합니다', 'class' => 'is_soft', 'items' => array('식약처 규격품만 들여옵니다', '받을 때마다 농약과 중금속 성적서를 확인합니다', '습도 55% 아래 약장에 보관합니다', '두 달이 지난 약재는 버립니다')),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '진료 시간', 'class' => 'is_soft'))),
        'care' => array('title' => '진료 안내', 'lead' => '서랍을 열면 어떻게 치료하는지 보입니다.', 'sections' => array(array('type' => 'drawers'), array('type' => 'faq', 'title' => '자주 묻는 질문', 'class' => 'is_soft'))),
        'therapy' => array('title' => '추나와 침', 'sections' => array(
            array('type' => 'text', 'title' => '추나', 'img' => 'pot', 'text' => array('손으로 밀고 당겨 틀어진 뼈와 관절을 제자리로 돌려놓습니다. 소리가 나게 꺾는 것이 전부는 아닙니다. 대부분은 천천히 늘리는 방법을 씁니다.'), 'list' => array('건강보험이 되고 1년에 20번까지 받으실 수 있습니다', '한 번에 20분쯤 걸립니다', '받은 날은 무거운 것을 들지 마세요')),
            array('type' => 'steps', 'title' => '치료 순서', 'class' => 'is_soft', 'items' => array(array('살피기', '자세와 움직임을 보고 눌러 봅니다.', '10분'), array('덥히기', '굳은 곳을 따뜻하게 풀어 둡니다.', '10분'), array('추나와 침', '순서는 상태에 따라 바꿉니다.', '30분'), array('숙제', '집에서 할 동작 하나를 알려 드립니다.', '5분'))),
        )),
        'decoction' => array('title' => '한약', 'lead' => '달이는 데 네 시간, 식히는 데 하룻밤이 걸립니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'mint', 'side' => 'left', 'title' => '한 사람의 약', 'text' => array('같은 불면이라도 처방은 다릅니다. 열이 많아 못 자는 분과 기운이 없어 못 자는 분에게 같은 약을 드릴 수 없습니다. 그래서 미리 달여 둔 약이 없습니다.')),
            array('type' => 'table', 'title' => '받아 보시기까지', 'class' => 'is_soft', 'head' => array('', '하는 일', '걸리는 시간'), 'rows' => array(array('첫째 날', '진료와 처방, 약재 고르기', '30분'), array('둘째 날', '물에 불려 두 번 달이고 섞기', '4시간'), array('셋째 날', '식혀서 봉지에 담기, 찾아가거나 택배', '1일')), 'note' => '냉장고에서 한 달 두고 드실 수 있습니다.'),
        )),
        'price' => array('title' => '비용', 'lead' => '건강보험이 되는 것은 본인 부담금으로 적었습니다.', 'sections' => array(array('type' => 'price', 'groups' => array(
            '건강보험 진료' => array(array('침·부항·뜸', '8천원쯤', '초진은 1만 2천원쯤'), array('추나', '1만원 – 2만원', '복잡한 추나는 조금 더 나옵니다'), array('보험 한약', '2천원부터')),
            '한약' => array(array('보약 15일', '20만원부터'), array('산후 조리 20일', '26만원부터'), array('어린이 보약 10일', '12만원부터'), array('환약 한 통', '6만원')),
            '비급여 치료' => array(array('약침', '1만 5천원'), array('온열 관리', '2만원', '30분')),
            '자동차보험' => array(array('사고 치료', '본인 부담 없음', '접수 번호만 알려 주세요'))), 'note' => '만 65세 이상은 침 치료비가 줄어듭니다.'))),
        'reserve' => array('title' => '진료 예약', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '전화로 물어보셔도 됩니다'))),
    ),
);
