<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 인테리어 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'icon_color'=> array('#2340c9', '#ffffff'),
    'name'      => '반듯한집',
    'slogan'    => '도면대로, 날짜대로 고치는 집',
    'tel'       => '02-000-4545',
    'email'     => 'hello@example.com',
    'address'   => '서울 마포구 월드컵로 000, 1층',
    'near'      => '망원역 1번 출구에서 걸어서 8분',
    'map'       => array('query' => '망원역', 'station' => '망원역 1번 출구', 'marks' => array('망원시장', '성산초등학교', '우체국'), 'roads' => array('월드컵로', '포은로')),
    'ways'      => array('지하철' => '6호선 망원역 1번 출구에서 걸어서 8분', '버스' => '성산2교 정류장에서 2분', '주차' => '가게 앞 한 대, 오시기 전에 전화 주세요'),
    'owner_word'=> '대표', 'owner' => '반듯한', 'biz_no' => '000-00-00000', 'extra_no' => '실내건축공사업 서울 00-00-00', 'open_word' => '여는',
    'hours'     => array(array('평일', array(1, 2, 3, 4, 5), '09:00', '18:30'), array('토요일', array(6), '10:00', '16:00'), array('일요일', array(0), '', '')),
    'hours_note'=> '집을 보러 가는 일은 저녁 여덟 시까지 됩니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '블로그' => 'https://blog.naver.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('반듯한집' => 'about', '공사 순서' => 'steps', '오시는 길' => 'location'),
    'shop_name' => '자재 가게', 'shop_lead' => '현장에서 쓰는 것과 같은 자재입니다. 시공 없이 물건만 사셔도 됩니다.',
    'form'      => array(
        'page' => 'estimate', 'board' => 'inquiry', 'button' => '견적 받기', 'send' => '견적 신청하기', 'subject' => '견적 신청',
        'note' => '이틀 안에 전화드리고, 집을 본 뒤에 견적서를 드립니다.',
        'fields' => array(
            array('집 넓이', 'text', '예) 32평 아파트', true), array('고칠 곳', 'text', '예) 도배, 바닥, 욕실'), array('들어가실 날', 'date'), array('지금 상태', 'pick', array('비어 있음', '살고 있음', '계약 전')),
            array('집 주소', 'text', '동까지만 적으셔도 됩니다'), array('하고 싶은 말', 'area', '예) 아이 방에 해가 더 들어왔으면 좋겠어요.'),
        ),
    ),
    'home'      => array(
        'title'  => '도면이<br>방이 되는<br>스물여덟 날', 'lead' => '내려 보세요. 바닥부터 깔아 드립니다.',
        // 스크롤하면 차례로 채워지는 것: 이름, 설명, 상품 분류 번호. 분류에서 여분필드1에 모양과 색을 적은 상품이 나온다.
        // 모양은 바닥 board(마루) tile(타일), 벽 paint(페인트) stripe(줄무늬), 가구 sofa, 조명 cone(갓) globe(유리공) paper(종이). 적는 법: board,#d8b488
        'rooms'  => array('floor' => array('바닥을 깔고', '먼저 수평을 맞춥니다. 구슬이 구르지 않을 때까지요.', '10'), 'wall' => array('벽을 바르고', '두 번 칠하고 하루 말린 뒤 한 번 더 칠합니다.', '20'), 'sofa' => array('가구를 놓고', '문으로 들어오는 크기인지부터 봅니다.', '40'), 'lamp' => array('불을 켭니다', '저녁에 다시 가서 밝기를 맞춰 드립니다.', '30')),
        'wall'   => array('벽에는 손님들의 집', '고친 집 게시판에 새로 올라온 사진이 액자에 걸립니다.'),
        // 비용 어림: 이름, 값을 매기는 법(평 또는 곳), 값(만 원), 처음에 고른 것인지
        'cost'   => array('from' => 12, 'to' => 60, 'now' => 32, 'items' => array(array('도배', '평', 4, true), array('바닥', '평', 13, true), array('조명', '평', 3, true), array('욕실', '곳', 420, false), array('주방', '곳', 680, false), array('새시', '평', 32, false)), 'note' => '자재는 가운데 등급, 부가세를 뺀 어림값입니다.'),
        // 공사 날짜: 이름, 시작 날, 끝 날, 하는 일
        'days'   => array(array('철거', 1, 3, '먼지는 그날 치웁니다'), array('전기·설비', 3, 7, '콘센트 자리를 함께 정합니다'), array('목공', 6, 12, '벽과 문틀을 세웁니다'), array('타일', 10, 15, '욕실과 현관'), array('도장·도배', 15, 20, '사흘은 창을 엽니다'), array('바닥', 19, 23, '마지막에 깔아 긁히지 않게'), array('가구·조명', 22, 26, '저녁에 밝기를 맞춥니다'), array('청소·점검', 26, 28, '함께 돌아보고 열쇠를 드립니다')),
        'story'  => array('고친 집', '손님이 직접 찍어 올려 주셨습니다.'),
        'ask'    => '고치기 전에<br>물어보세요',
        'last'   => array('집을 보러 가겠습니다', '줄자만 들고 갑니다. 보는 값은 없습니다.'),
    ),
    'faq'       => array(
        array('살면서 고칠 수 있나요?', '도배와 조명은 됩니다. 바닥과 욕실은 며칠 비워 주셔야 합니다. 짐은 저희가 옮겨 드립니다.'),
        array('견적보다 더 나올 수 있나요?', '철거한 뒤에 물이 새는 곳이 나오면 그때 한 번 말씀드립니다. 그 밖에는 더 받지 않습니다.'),
        array('날짜를 못 맞추면요?', '하루에 공사비의 0.1%를 돌려드립니다. 계약서에 적혀 있습니다.'),
        array('고친 뒤에 고장 나면요?', '2년 동안 그냥 고쳐 드립니다.'),
        array('자재만 살 수 있나요?', '네. 자재 가게에서 사시면 현장으로 보내 드립니다.'),
    ),
    'menus' => array(
        array('반듯한집', 'about', array(array('반듯한집', 'about'), array('오시는 길', 'location'), array('소식', 'board:notice'))), array('공사 순서', 'steps', array(array('공사 순서', 'steps'), array('자주 묻는 질문', 'faq'))),
        array('고친 집', 'board:story'), array('물어보기', 'board:ask'), array('견적', 'estimate', array(array('견적 받기', 'estimate'), array('견적 확인', 'board:inquiry'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'story' => array('고친 집', 'photo', '10평대|20평대|30평대|40평대'), 'ask' => array('물어보기', 'talk', '도배|바닥|욕실|주방|비용'), 'inquiry' => array('견적 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '줄자부터 꺼냅니다', 'lead' => '눈대중으로 자르지 않습니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'plan', 'side' => 'top', 'text' => array('오래된 집은 벽이 곧지 않습니다. 한쪽 끝과 다른 끝이 3cm씩 다릅니다. 그래서 벽마다 세 군데를 잽니다.', '도면을 그려 드리면 손님은 가구를 어디에 둘지 먼저 정하십니다. 콘센트는 그다음에 자리를 잡습니다.')),
            array('type' => 'people', 'title' => '현장에 가는 사람', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '반듯한', 'role' => '대표, 도면', 'text' => '같은 곳을 세 번 잽니다.'), array('img' => '', 'name' => '나무결', 'role' => '목공 21년', 'text' => '문이 소리 없이 닫혀야 끝입니다.'), array('img' => '', 'name' => '고른빛', 'role' => '도장, 조명', 'text' => '색은 저녁에 한 번 더 봅니다.'))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '여는 시간', 'class' => 'is_soft'))),
        'steps' => array('title' => '공사 순서', 'lead' => '32평을 모두 고칠 때 스물여덟 날이 걸립니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('공사', '날짜', '하는 일'), 'rows' => array(array('철거', '1–3일', '먼지는 그날 치웁니다'), array('전기·설비', '3–7일', '콘센트 자리를 함께 정합니다'), array('목공', '6–12일', '벽과 문틀을 세웁니다'), array('타일', '10–15일', '욕실과 현관'), array('도장·도배', '15–20일', '사흘은 창을 엽니다'), array('바닥', '19–23일', '마지막에 깔아 긁히지 않게'), array('가구·조명', '22–26일', '저녁에 밝기를 맞춥니다'), array('청소·점검', '26–28일', '함께 돌아보고 열쇠를 드립니다')), 'note' => '비가 오면 새시 공사만 하루 미뤄집니다.'),
            array('type' => 'items', 'title' => '자재 가게', 'class' => 'is_soft', 'count' => 4, 'more' => '모두 보기'),
        )),
        'estimate' => array('title' => '견적 받기', 'lead' => '이틀 안에 전화드립니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '더 궁금한 것이 있으세요?'))),
    ),
);
