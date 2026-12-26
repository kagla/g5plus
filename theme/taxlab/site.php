<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 세무회계 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'name'      => '든든세무회계',
    'slogan'    => '사장님은 장사만 하세요',
    'tel'       => '02-000-1031',
    'fax'       => '02-000-1032',
    'email'     => 'hello@example.com',
    'address'   => '서울 영등포구 당산로 000, 4층',
    'near'      => '당산역 12번 출구에서 걸어서 2분',
    'map'       => array('query' => '당산역', 'station' => '당산역 12번 출구', 'marks' => array('은행', '세무서', '시장'), 'roads' => array('당산로', '양평로')),
    'ways'      => array('지하철' => '2·9호선 당산역 12번 출구로 나와 바로 오른쪽', '주차' => '건물 주차장 1시간 무료'),
    'owner_word'=> '대표세무사', 'owner' => '최든든', 'biz_no' => '000-00-00000', 'open_word' => '상담',
    'hours'     => array(array('평일', array(1, 2, 3, 4, 5), '09:00', '18:00'), array('주말 · 공휴일', array(0, 6), '', '')),
    'lunch'     => array('12:00', '13:00'), 'hours_note' => '1월, 5월, 7월은 신고 기간이라 토요일에도 문을 엽니다.',
    'sns'       => array('네이버 블로그' => 'https://blog.naver.com/'), 'sns_chat' => 'https://pf.kakao.com/',
    'foot_links'=> array('소개' => 'about', '업무' => 'service', '비용' => 'price'),
    'form'      => array(
        'page' => 'reserve', 'board' => 'inquiry', 'button' => '무료 상담', 'send' => '상담 신청하기', 'subject' => '세무 상담',
        'note' => '영업일 하루 안에 담당 세무사가 직접 전화드립니다.',
        'fields' => array(
            array('무엇이 필요하세요', 'pick', array('기장 맡기기', '종합소득세', '부가세', '양도·상속·증여', '법인 만들기', '세무조사', '물어볼 것이 있어요'), true),
            array('사업 형태', 'pick', array('개인', '법인', '준비 중', '사업자 아님')), array('업종', 'text', '예) 음식점, 온라인 쇼핑몰'), array('한 해 매출', 'text', '대략이어도 됩니다. 예) 2억쯤'), array('궁금한 것', 'area', '지금 가장 걱정되는 것을 적어 주세요.'),
        ),
    ),
    'home'      => array(
        'title' => '이번 달에<br>낼 세금, 여기 있습니다',
        'text'  => '놓치면 가산세가 붙는 날짜만 모았습니다. 맡기시면 사흘 전에 문자로 한 번 더 알려 드립니다.',
        // 해마다 돌아오는 세금 날짜: 달(0 이면 매달), 날, 이름, 누가
        'days' => array(
            array(0, 10, '원천세', '직원이 있는 사업장'), array(0, 15, '4대보험 신고', '직원이 들어오거나 나간 사업장'), array(1, 25, '부가세 확정', '개인·법인 사업자'), array(2, 10, '사업장 현황신고', '병원, 학원 등 면세 사업자'), array(3, 10, '지급명세서', '급여와 외주비를 준 사업장'), array(3, 31, '법인세', '12월 결산 법인'),
            array(4, 25, '부가세 예정', '법인 사업자'), array(5, 31, '종합소득세', '개인사업자, 프리랜서, 부업 있는 직장인'), array(6, 30, '성실신고', '매출이 큰 개인사업자'), array(7, 25, '부가세 확정', '개인·법인 사업자'), array(8, 31, '법인세 중간예납', '법인 사업자'),
            array(10, 25, '부가세 예정', '법인 사업자'), array(11, 30, '종소세 중간예납', '개인사업자'), array(12, 31, '연말정산 준비', '직원이 있는 사업장'),
        ),
        'types' => array(
            array('store', '가게 사장님', '카드와 배달앱 매출을 알아서 모읍니다', array('배달앱 세 곳 매출 자동 수집', '인건비와 4대보험 신고', '재료비 공제 챙기기')),
            array('laptop', '프리랜서', '3.3% 떼인 돈을 돌려받습니다', array('지난 5년치 환급 확인', '경비로 인정되는 것 알려 드리기', '종합소득세 신고')),
            array('building-2', '법인 대표', '숫자로 회사를 봅니다', array('달마다 손익 보고서', '대표 급여와 배당 설계', '세무조사 대응')),
            array('house', '집을 파는 분', '팔기 전에 물어보세요', array('양도세 미리 계산', '일시적 2주택 확인', '상속과 증여 비교')),
        ),
    ),
    // 달마다 내는 비용: 한 해 매출 상한(만원), 개인, 법인. 마지막 줄은 그보다 큰 매출
    'fees'      => array(array(10000, 80000, 110000), array(30000, 100000, 140000), array(50000, 130000, 180000), array(100000, 180000, 240000), array(200000, 250000, 330000), array(300000, 330000, 430000)),
    'faq'       => array(
        array('세무사를 바꾸고 싶은데 복잡한가요?', '이전 사무실에는 저희가 연락합니다. 장부와 신고서를 넘겨받는 데 일주일쯤 걸리고, 사장님은 동의서 한 장만 쓰시면 됩니다.'),
        array('영수증은 어떻게 보내나요?', '카드와 현금영수증은 자동으로 모입니다. 종이 영수증은 사진을 찍어 톡으로 보내 주세요.'),
        array('매출이 적어도 기장을 맡겨야 하나요?', '한 해 매출이 4천 8백만원 아래면 직접 하셔도 됩니다. 상담에서 솔직하게 말씀드립니다.'),
        array('이미 기한을 넘겼어요', '한 달 안에 신고하면 가산세가 절반으로 줄어듭니다. 지금 바로 전화 주세요.'),
    ),
    'menus' => array(
        array('소개', 'about', array(array('든든한 사람들', 'about'), array('오시는 길', 'location'))), array('업무', 'service', array(array('하는 일', 'service'), array('처음 맡기실 때', 'start'))), array('비용', 'price'),
        array('세금 달력', 'calendar'), array('소식', 'board:tips', array(array('절세 노트', 'board:tips'), array('알림', 'board:notice'))), array('상담', 'reserve', array(array('무료 상담', 'reserve'), array('상담 확인', 'board:inquiry'), array('자주 묻는 질문', 'faq'))),
    ),
    'boards' => array('notice' => array('알림', 'list'), 'tips' => array('절세 노트', 'list', '가게|프리랜서|법인|부동산'), 'inquiry' => array('상담 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '든든한 사람들', 'lead' => '세무사 두 명과 담당자 여섯 명이 가게 210곳의 장부를 맡고 있습니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'work', 'title' => '전화를 바로 받는 사무실', 'text' => array('세무 사무실에 전화하면 늘 담당자가 자리를 비웠다는 말을 들으셨을 겁니다. 그래서 담당자 한 명이 맡는 가게를 서른다섯 곳으로 정했습니다.', '모르는 것은 모른다고 말하고, 확인해서 그날 안에 다시 전화드립니다.'), 'sign' => '대표세무사 최든든'),
            array('type' => 'people', 'title' => '세무사', 'class' => 'is_soft', 'items' => array(array('img' => 'man', 'name' => '최든든', 'role' => '대표세무사', 'text' => '부모님도 시장에서 가게를 하셨습니다.', 'list' => array('세무사', '전 국세청 조사국', '가게와 음식점 담당')), array('img' => 'woman', 'name' => '박가람', 'role' => '세무사', 'text' => '집과 관련된 세금은 저에게 물어보세요.', 'list' => array('세무사, 공인중개사', '양도·상속·증여 담당')))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '상담 시간', 'class' => 'is_soft'))),
        'service' => array('title' => '하는 일', 'sections' => array(
            array('type' => 'cards', 'items' => array(array('icon' => 'notebook-pen', 'title' => '기장', 'text' => '매출과 비용을 달마다 정리하고 손익을 한 장으로 보내 드립니다.', 'to' => 'price'), array('icon' => 'file-check', 'title' => '세금 신고', 'text' => '부가세, 종합소득세, 법인세를 기한 닷새 전까지 끝냅니다.', 'to' => 'calendar'), array('icon' => 'users', 'title' => '급여와 4대보험', 'text' => '급여명세서를 만들고 들어오고 나가는 직원을 신고합니다.'), array('icon' => 'house', 'title' => '양도·상속·증여', 'text' => '팔기 전, 주기 전에 세금을 먼저 계산해 드립니다.'), array('icon' => 'rocket', 'title' => '법인 만들기', 'text' => '개인으로 남는 것이 나은지부터 따져 봅니다.'), array('icon' => 'shield-check', 'title' => '세무조사', 'text' => '통지서를 받은 날부터 끝날 때까지 곁에 있습니다.'))),
            array('type' => 'text', 'img' => 'paper', 'side' => 'left', 'title' => '달마다 받아 보시는 한 장', 'class' => 'is_soft', 'text' => array('이번 달에 얼마를 벌고 얼마를 썼는지, 지난달보다 무엇이 늘었는지, 다음에 낼 세금이 얼마쯤인지 한 장에 적습니다. 어려운 회계 용어는 쓰지 않습니다.')),
        )),
        'start' => array('title' => '처음 맡기실 때', 'sections' => array(array('type' => 'steps', 'items' => array(array('무료 상담', '업종과 매출을 듣고 비용을 알려 드립니다.', '30분'), array('자료 넘겨받기', '이전 사무실에는 저희가 연락합니다.', '1주'), array('자동 연결', '카드, 통장, 배달앱을 한 번만 연결합니다.', '20분'), array('첫 보고서', '다음 달 10일에 받아 보십니다.', '매달'))), array('type' => 'checks', 'title' => '준비하실 것', 'class' => 'is_soft', 'items' => array('사업자등록증 사진', '대표자 신분증', '홈택스 아이디', '지난 신고서가 있으면 함께')))),
        'price' => array('title' => '비용', 'lead' => '매출을 움직이면 달마다 낼 비용이 나옵니다.', 'sections' => array(array('type' => 'fee'), array('type' => 'price', 'title' => '한 번만 맡기실 때', 'class' => 'is_soft', 'groups' => array('신고' => array(array('종합소득세', '15만원부터'), array('부가세', '10만원부터'), array('양도세', '40만원부터'), array('상속세', '200만원부터')), '그 밖에' => array(array('법인 만들기', '30만원', '등기 비용 별도'), array('지난 세금 돌려받기', '환급액의 20%', '돌려받지 못하면 받지 않습니다'), array('세무조사', '상담 뒤 정함')))))),
        'calendar' => array('title' => '세금 달력', 'lead' => '날짜가 쉬는 날이면 다음 평일까지입니다.', 'sections' => array(array('type' => 'year'), array('type' => 'cta', 'text' => '날짜를 외우지 않으셔도 됩니다', 'sub' => '맡기시면 사흘 전에 문자로 알려 드립니다.'))),
        'reserve' => array('title' => '무료 상담', 'lead' => '30분 동안 비용 없이 상담합니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '전화가 빠를 때도 있습니다'))),
    ),
);
