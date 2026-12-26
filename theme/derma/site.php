<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 피부과 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.

// 프로그램: 이름, 한 줄 설명, 걸리는 시간, 비용, 사진, 맞는 고민(고민의 아이디를 띄어쓰기로)
$programs = array(
    array('수분 채움', '속이 당기는 피부에 물을 천천히 채웁니다', '50분', '12만원', 'serum', 'dry tone'),
    array('잡티 레이저', '색이 짙은 곳만 골라 여러 번에 나눠 옅게 합니다', '40분', '15만원부터', 'look', 'spot tone'),
    array('모공 결 정리', '늘어난 모공과 울퉁불퉁한 결을 다듬습니다', '60분', '18만원', 'cream', 'pore scar'),
    array('진정 관리', '붉고 예민해진 날 열을 내리고 장벽을 돌봅니다', '45분', '9만원', 'stone', 'red dry'),
    array('탄력 리프팅', '처진 선을 초음파로 당깁니다', '70분', '45만원부터', 'jar', 'line'),
    array('여드름 치료', '짜고 가라앉힌 뒤 다시 나지 않게 약을 맞춥니다', '40분', '7만원부터', 'oil', 'red scar pore'),
);

return array(
    'name'      => '온결피부과',
    'company'   => '온결피부과의원',
    'slogan'    => '결을 천천히 되돌리는 피부과',
    'tel'       => '02-000-3170',
    'email'     => 'hello@example.com',
    'address'   => '서울 강남구 은행나무길 000, 온결빌딩 5층',
    'near'      => '신사역 8번 출구에서 걸어서 5분',
    'map'       => array('query' => '신사역', 'station' => '신사역 8번 출구', 'marks' => array('은행', '가로수공원', '서점'), 'roads' => array('은행나무길', '도산대로')),
    'ways'      => array('지하철' => '3호선 신사역 8번 출구로 나와 서점 방향으로 직진', '주차' => '건물 뒤편 주차장, 진료받는 동안 무료'),
    'owner_word'=> '원장', 'owner' => '정온결', 'biz_no' => '000-00-00000', 'open_word' => '진료',
    'hours'     => array(array('월 – 목', array(1, 2, 3, 4), '10:30', '19:00'), array('금요일', array(5), '10:30', '21:00'), array('토요일', array(6), '10:00', '16:00'), array('일 · 공휴일', array(0), '', '')),
    'lunch'     => array('14:00', '15:00'),
    'hours_note'=> '금요일은 21시까지 합니다. 토요일은 점심시간 없이 진료합니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '네이버 블로그' => 'https://blog.naver.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('소개' => 'about', '프로그램' => 'program', '비용' => 'price'),
    'form'      => array(
        'page' => 'reserve', 'board' => 'inquiry', 'button' => '상담 예약', 'send' => '상담 신청하기', 'subject' => '상담 예약',
        'note' => '진료 시간 안에 전화나 문자로 시간을 확정해 드립니다.',
        'fields' => array(
            array('가장 큰 고민', 'pick', array('건조함', '잡티·기미', '모공', '붉은 기', '탄력', '흉터·여드름', '상담받고 정할래요'), true),
            array('원하는 날짜', 'date', '', true),
            array('원하는 시간', 'time', array('오전', '오후', '저녁')),
            array('요즘 쓰는 화장품과 약', 'text', '예) 레티놀 크림, 먹는 여드름 약'),
            array('더 알려 주실 것', 'area', '예전에 받은 시술이나 알레르기가 있으면 적어 주세요.'),
        ),
    ),
    'home'      => array(
        'title' => '피부는 서두르면<br>티가 납니다',
        'text'  => '한 번에 많이 바꾸지 않습니다. 오늘 피부가 견딜 수 있는 만큼만 하고, 다음에 이어서 합니다.',
        'needs' => array('' => '모두', 'dry' => '속이 당겨요', 'spot' => '잡티가 짙어졌어요', 'pore' => '모공이 넓어요', 'red' => '자주 붉어져요', 'line' => '선이 처졌어요', 'tone' => '칙칙해요', 'scar' => '흉터가 남았어요'),
        'rules' => array(array('재 봅니다', '여섯 가지 빛으로 피부를 찍어 겉과 속을 나눠 봅니다. 상담은 원장이 직접 합니다.'), array('덜어 냅니다', '필요 없는 프로그램은 권하지 않습니다. 쓰던 화장품을 줄이는 것부터 시작할 때도 있습니다.'), array('기록합니다', '올 때마다 같은 자리에서 찍어 얼마나 달라졌는지 숫자로 보여 드립니다.')),
    ),
    'programs'  => $programs,
    'faq'       => array(
        array('받고 나서 바로 화장해도 되나요?', '수분 채움과 진정 관리는 그날 저녁부터, 레이저는 2 – 3일 뒤부터 권합니다.'),
        array('몇 번 받아야 하나요?', '잡티는 5회쯤, 모공과 흉터는 3 – 5회쯤을 2 – 4주 간격으로 합니다. 첫 상담에서 횟수를 적어 드립니다.'),
        array('많이 아픈가요?', '레이저와 리프팅은 바르는 마취를 30분쯤 한 뒤 시작합니다. 따끔한 정도로 느끼는 분이 많습니다.'),
        array('임신 중에도 되나요?', '진정 관리와 수분 채움은 됩니다. 레이저와 바르는 약은 출산 뒤로 미루시길 권합니다.'),
    ),
    'menus' => array(
        array('온결', 'about', array(array('소개', 'about'), array('원장', 'doctor'), array('공간', 'space'), array('오시는 길', 'location'))),
        array('프로그램', 'program', array(array('프로그램', 'program'), array('받은 뒤 돌보기', 'aftercare'))),
        array('비용', 'price'),
        array('이야기', 'board:journal', array(array('피부 이야기', 'board:journal'), array('소식', 'board:notice'))),
        array('예약', 'reserve', array(array('상담 예약', 'reserve'), array('예약 확인', 'board:inquiry'), array('자주 묻는 질문', 'faq'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'journal' => array('피부 이야기', 'gallery'), 'inquiry' => array('예약 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '오래 두고 보는 피부과', 'lead' => '석 달 뒤, 일 년 뒤의 피부를 생각하고 오늘 할 일을 정합니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'towel', 'side' => 'left', 'title' => '온결이라는 이름', 'text' => array('온결은 온전한 결이라는 뜻입니다. 매끈하게 만드는 것보다 원래 가지고 있던 결을 되찾는 일이 먼저라고 생각해서 붙였습니다.', '그래서 첫날은 대개 아무것도 하지 않습니다. 피부를 찍고, 쓰는 화장품을 보고, 잠과 식사를 묻습니다. 치료는 그다음입니다.'), 'sign' => '원장 정온결'),
            array('type' => 'steps', 'title' => '처음 오시면', 'class' => 'is_soft', 'items' => array(array('세안과 촬영', '화장을 지우고 15분 쉰 뒤 찍습니다.', '20분'), array('원장 상담', '사진을 함께 보며 고민의 순서를 정합니다.', '20분'), array('계획서', '횟수와 비용을 종이에 적어 드립니다.', '5분'), array('첫 관리', '원하시면 그날 가벼운 관리부터 시작합니다.', '45분'))),
        )),
        'doctor' => array('title' => '원장', 'sections' => array(
            array('type' => 'people', 'items' => array(array('img' => '', 'name' => '정온결', 'role' => '원장 · 피부과 전문의', 'text' => '좋아지는 속도보다 나빠지지 않는 방법을 먼저 이야기합니다.', 'list' => array('피부과 전문의', '대학병원 피부과 임상강사', '대한피부과학회 정회원', '화·목요일 오후와 토요일 진료')))),
            array('type' => 'cta', 'text' => '상담은 원장이 직접 합니다', 'sub' => '상담만 받고 가셔도 됩니다.'),
        )),
        'space' => array('title' => '공간', 'lead' => '한 시간에 두 분만 모십니다.', 'sections' => array(array('type' => 'cards', 'cols' => 2, 'items' => array(
            array('img' => 'mirror', 'title' => '세안실', 'text' => '자리마다 문이 있고, 순한 세안제 세 가지를 두었습니다.'), array('img' => 'orchid', 'title' => '관리실', 'text' => '조명을 낮추고 음악을 끌 수 있습니다.'),
            array('img' => 'stone', 'title' => '쉬는 자리', 'text' => '끝나고 열이 내릴 때까지 누워 계셔도 됩니다.'), array('img' => 'soap', 'title' => '파우더룸', 'text' => '자외선 차단제와 가벼운 화장품을 준비했습니다.'))))),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '진료 시간', 'class' => 'is_soft'))),
        'program' => array('title' => '프로그램', 'lead' => '고민을 고르면 맞는 것만 남습니다.', 'sections' => array(array('type' => 'programs'), array('type' => 'faq', 'title' => '자주 묻는 질문', 'class' => 'is_soft'))),
        'aftercare' => array('title' => '받은 뒤 돌보기', 'lead' => '결과의 절반은 집에서 정해집니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('', '받은 날', '3일', '1주', '2주'), 'rows' => array(array('세안', '물로만', '순한 세안제', '평소대로', '평소대로'), array('화장', '쉬기', '파우더까지', '평소대로', '평소대로'), array('운동', '쉬기', '가볍게', '평소대로', '평소대로'), array('사우나', '쉬기', '쉬기', '쉬기', '가능'), array('레티놀', '쉬기', '쉬기', '격일', '평소대로')), 'note' => '레이저를 받은 분 기준입니다. 진정 관리는 다음 날부터 평소처럼 지내셔도 됩니다.'),
            array('type' => 'checks', 'title' => '이럴 때는 바로 전화 주세요', 'class' => 'is_soft', 'items' => array('이틀이 지나도 붓기가 줄지 않을 때', '물집이 잡히거나 진물이 날 때', '받은 자리만 색이 짙어질 때', '열이 나거나 욱신거릴 때')),
        )),
        'price' => array('title' => '비용', 'lead' => '1회 기준이며 부가세가 들어 있습니다.', 'sections' => array(
            array('type' => 'price', 'groups' => array(
                '관리' => array(array('수분 채움', '12만원', '50분, 진정 팩 포함'), array('진정 관리', '9만원', '45분'), array('모공 결 정리', '18만원', '60분')),
                '레이저' => array(array('잡티 레이저 부분', '15만원'), array('잡티 레이저 얼굴 전체', '28만원'), array('붉은 기 레이저', '17만원')),
                '리프팅' => array(array('턱선', '45만원'), array('얼굴 전체', '89만원'), array('눈가', '35만원')),
                '여드름' => array(array('압출과 진정', '7만원'), array('흉터 레이저', '20만원부터'), array('진료와 약', '건강보험 적용'))), 'note' => '5회를 함께 정하면 10%를 빼 드립니다. 남은 횟수는 언제든 돌려받으실 수 있습니다.'),
        )),
        'reserve' => array('title' => '상담 예약', 'lead' => '상담은 30분, 비용은 만원입니다. 그날 치료를 받으시면 상담 비용은 받지 않습니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으신가요'))),
    ),
);
