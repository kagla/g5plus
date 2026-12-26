<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// IT회사 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'icon_color'=> array('#2746f0', '#c9f24d'),
    'name'      => '모어랩스',
    'slogan'    => '번거로운 일을 덜어 내는 소프트웨어',
    'tel'       => '02-000-6060',
    'email'     => 'hello@example.com',
    'address'   => '서울 성동구 뚝섬로 000, 5층',
    'near'      => '뚝섬역 5번 출구에서 걸어서 4분',
    'map'       => array('query' => '뚝섬역', 'station' => '뚝섬역 5번 출구', 'marks' => array('서울숲', '우체국', '성수중학교'), 'roads' => array('뚝섬로', '아차산로')),
    'ways'      => array('지하철' => '2호선 뚝섬역 5번 출구에서 곧장 걸어서 4분', '주차' => '건물 지하, 두 시간까지 무료', '만날 때' => '오시기 전에 메일을 주시면 회의실을 잡아 둡니다'),
    'owner_word'=> '대표', 'owner' => '모하나', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매업신고 0000-서울성동-0000', 'open_word' => '업무',
    'hours'     => array(array('평일', array(1, 2, 3, 4, 5), '10:00', '18:00'), array('주말', array(0, 6), '', '')),
    'lunch'     => array('12:30', '13:30'),
    'hours_note'=> '서버가 멈췄을 때는 밤에도 받습니다.',
    'sns'       => array('깃허브' => 'https://github.com/', '유튜브' => 'https://www.youtube.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('회사' => 'about', '하는 일' => 'service', '오시는 길' => 'location'),
    'shop_name' => '상점', 'shop_lead' => '요금제와 바로 쓰는 양식을 팝니다. 결제하면 메일로 바로 보내 드립니다.',
    'form'      => array(
        'page' => 'contact', 'board' => 'inquiry', 'button' => '문의하기', 'send' => '보내기', 'subject' => '프로젝트 문의',
        'note' => '하루 안에 개발자가 직접 답을 드립니다.',
        'fields' => array(
            array('무엇이 필요하세요', 'pick', array('홈페이지', '업무 프로그램', '앱', '고치고 돌보기', '아직 모르겠어요'), true), array('회사 이름', 'text', '예) 모어상사'), array('언제까지', 'pick', array('한 달 안', '석 달 안', '올해 안', '정하지 않음')),
            array('생각하는 비용', 'pick', array('500만원 안쪽', '1,000만원 안팎', '3,000만원 넘게', '모르겠어요')), array('지금 번거로운 일', 'area', '예) 매일 아침 엑셀 세 개를 하나로 합칩니다.', true),
        ),
    ),
    'home'      => array(
        // 맨 위 도형 칸 위의 글, 도형이 모여 글자가 될 때의 글
        'title'  => '엑셀 세 개를<br>하나로 합치던<br>아침이 사라집니다',
        'word'   => array('MO', 'RE'), // 도형으로 쓰는 영어 글자(대문자). 폰에서는 두 줄, 넓은 화면에서는 한 줄로 쓴다
        'under'  => '하던 일은 그대로 두고, 번거로움만 덜어 냅니다.',
        // 하는 일: 이름, 설명, 사진
        'works'  => array(
            array('업무 프로그램', '엑셀과 단체 대화방으로 하던 일을 화면 하나로 옮깁니다. 2주마다 써 보면서 만듭니다.', 'talk'),
            array('홈페이지와 쇼핑몰', '직원이 직접 고칠 수 있게 만듭니다. 글자 하나 바꾸려고 전화하지 않으셔도 됩니다.', 'desk'),
            array('앱', '하나의 코드로 아이폰과 안드로이드를 함께 만들고, 심사까지 맡습니다.', 'type'),
            array('고치고 돌보기', '다른 회사가 만든 것도 이어받습니다. 멈추면 한 시간 안에 들여다봅니다.', 'code'),
        ),
        'board'  => array('숨기지 않고<br>묻고 답합니다', '고객이 아니어도 물어보세요.'),
        'plan'   => array('요금은 화면에 적힌 그대로', '언제든 그만두실 수 있고, 자료는 모두 내려받으실 수 있습니다.'),
        'last'   => '무엇이<br>번거로우세요?',
    ),
    'faq'       => array(
        array('얼마쯤 드나요?', '작은 홈페이지는 300만원부터, 업무 프로그램은 1,000만원부터입니다. 첫 이야기는 무료이고, 견적에는 화면 수와 날짜를 모두 적어 드립니다.'),
        array('얼마나 걸리나요?', '홈페이지는 4주, 업무 프로그램은 8주쯤입니다. 2주마다 써 볼 수 있는 것을 드립니다.'),
        array('소스코드도 주시나요?', '네. 만든 것은 모두 고객의 것입니다. 저장소를 통째로 넘겨 드립니다.'),
        array('다른 회사가 만든 것도 봐 주시나요?', '네. 먼저 일주일 동안 들여다보고 고칠 것과 버릴 것을 적어 드립니다.'),
        array('요금제를 바꾸면 어떻게 되나요?', '남은 날을 하루 단위로 계산해 다음 달 요금에서 빼 드립니다.'),
    ),
    'menus' => array(
        array('하는 일', 'service', array(array('하는 일', 'service'), array('일하는 순서', 'process'), array('자주 묻는 질문', 'faq'))), array('만든 것', 'board:works'),
        array('묻고 답하기', 'board:ask', array(array('묻고 답하기', 'board:ask'), array('개발 노트', 'board:note'), array('소식', 'board:notice'))),
        array('회사', 'about', array(array('모어랩스', 'about'), array('오시는 길', 'location'))), array('문의', 'contact', array(array('문의하기', 'contact'), array('문의 확인', 'board:inquiry'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'works' => array('만든 것', 'gallery', '업무 프로그램|홈페이지|앱'), 'ask' => array('묻고 답하기', 'talk', '쓰는 법|요금|고장|바라는 것'), 'note' => array('개발 노트', 'gallery', '만드는 이야기|도구|사고 기록'), 'inquiry' => array('문의 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '여덟 명이 만듭니다', 'lead' => '영업하는 사람이 없습니다. 만드는 사람이 직접 만납니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'team', 'side' => 'top', 'text' => array('2016년, 작은 공장의 재고 장부를 프로그램으로 바꾸면서 시작했습니다. 사장님이 한 시간 일찍 퇴근하시게 된 것이 첫 성과였습니다.', '그 뒤로 번거로운 일을 찾아다닙니다. 새 기술보다 사라진 일을 자랑합니다.')),
            array('type' => 'people', 'title' => '만나게 될 사람', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '모하나', 'role' => '대표, 기획', 'text' => '엑셀을 보여 주세요. 거기에 답이 있습니다.'), array('img' => '', 'name' => '서버리', 'role' => '서버 개발', 'text' => '멈추지 않는 것이 가장 좋은 기능입니다.'), array('img' => '', 'name' => '한화면', 'role' => '화면 디자인', 'text' => '설명서가 필요 없으면 잘 만든 화면입니다.'))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '업무 시간', 'class' => 'is_soft'))),
        'service' => array('title' => '하는 일', 'lead' => '크게 네 가지입니다. 어디에 드는지 몰라도 괜찮습니다.', 'sections' => array(
            array('type' => 'cards', 'cols' => 2, 'items' => array(array('img' => 'talk', 'title' => '업무 프로그램', 'text' => '재고, 예약, 근무표, 견적, 정산. 엑셀로 하던 일을 옮깁니다.', 'meta' => '1,000만원부터 · 8주'), array('img' => 'desk', 'title' => '홈페이지와 쇼핑몰', 'text' => '그누보드5와 영카트로 만들고, 직접 고칠 수 있게 알려 드립니다.', 'meta' => '300만원부터 · 4주'), array('img' => 'type', 'title' => '앱', 'text' => '아이폰과 안드로이드를 함께 만들고 심사까지 맡습니다.', 'meta' => '1,500만원부터 · 10주'), array('img' => 'code', 'title' => '고치고 돌보기', 'text' => '다른 회사가 만든 것도 이어받아 돌봅니다.', 'meta' => '한 달 29만원부터'))),
            array('type' => 'items', 'title' => '바로 쓰는 양식', 'class' => 'is_soft', 'count' => 4, 'cate' => '30', 'more' => '상점 가기'),
        )),
        'process' => array('title' => '일하는 순서', 'sections' => array(array('type' => 'steps', 'items' => array(array('듣기', '지금 쓰는 엑셀과 종이를 그대로 보여 주세요.', '무료, 한 시간'), array('그리기', '화면을 그려 눌러 볼 수 있게 드립니다.', '1주'), array('만들기', '2주마다 써 보고 고칩니다.', '4–8주'), array('옮기기', '예전 자료를 옮기고 직원분들께 알려 드립니다.', '1주'))), array('type' => 'cta', 'text' => '첫 이야기는 무료입니다', 'sub' => '쓰시는 엑셀 파일 하나면 충분합니다.'))),
        'contact' => array('title' => '무엇이 번거로우세요?', 'lead' => '하루 안에 개발자가 직접 답을 드립니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
