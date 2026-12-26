<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 동물병원 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'name'      => '다정동물병원',
    'slogan'    => '말 못 하는 아이의 말을 듣습니다',
    'tel'       => '02-000-7979',
    'email'     => 'hello@example.com',
    'address'   => '서울 성동구 강변로 000, 1 – 2층',
    'near'      => '뚝섬역 8번 출구에서 걸어서 4분',
    'map'       => array('query' => '뚝섬역', 'station' => '뚝섬역 8번 출구', 'marks' => array('서울숲', '빵집', '어린이집'), 'roads' => array('강변로', '왕십리로')),
    'ways'      => array('지하철' => '2호선 뚝섬역 8번 출구에서 서울숲 방향으로 직진', '주차' => '건물 앞 네 자리. 고양이는 전화 주시면 차에서 기다리시게 해 드립니다', '택시' => '이동장이 없으면 담요로 감싸 오세요'),
    'owner_word'=> '대표원장', 'owner' => '서다정', 'biz_no' => '000-00-00000', 'open_word' => '일반 진료',
    'hours'     => array(array('평일', array(1, 2, 3, 4, 5), '10:00', '20:00'), array('주말 · 공휴일', array(0, 6), '10:00', '17:00')),
    'hours_note'=> '그 밖의 시간에는 응급 진료를 합니다. 오시기 전에 꼭 전화해 주세요.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('병원 소개' => 'about', '비용' => 'price', '응급' => 'emergency'),
    'form'      => array(
        'page' => 'reserve', 'board' => 'inquiry', 'button' => '진료 예약', 'send' => '예약 신청하기', 'subject' => '진료 예약',
        'note' => '토하거나 숨쉬기 힘들어하면 예약하지 말고 바로 전화해 주세요.',
        'fields' => array(
            array('누가 오나요', 'pick', array('강아지', '고양이', '토끼', '그 밖의 친구'), true),
            array('무엇 때문에', 'pick', array('예방접종', '건강검진', '중성화', '피부·귀', '소화', '절뚝거림', '치아', '상담')),
            array('아이 이름과 나이', 'text', '예) 콩이, 3살'), array('원하는 날짜', 'date', '', true), array('원하는 시간', 'time', array('10시 – 13시', '13시 – 17시', '17시 – 20시')),
            array('증상', 'area', '언제부터 어떤 모습을 보였는지, 먹는 약이 있는지 적어 주세요.'),
        ),
    ),
    'home'      => array(
        'title' => '콩이가 오늘<br>밥을 남겼다고요?',
        'text'  => '작은 변화가 가장 정확한 증상입니다. 이상하다 싶으면 물어보세요. 괜찮다는 말을 들으러 오셔도 됩니다.',
        // 종류마다: 이름, 사진, 접종 시기 array(나이, 할 일, 설명), 알아두면 좋은 증상
        'kinds' => array(
            'dog' => array('강아지', 'shiba', array(
                array('6 – 8주', '첫 접종', '종합백신 1차와 코로나 장염'), array('10 – 14주', '이어서 접종', '2주마다 종합백신, 켄넬코프, 인플루엔자'), array('16주', '접종 마무리', '광견병과 항체 검사'),
                array('6 – 8개월', '중성화 상담', '몸무게와 첫 생리를 보고 정합니다'), array('해마다', '추가 접종과 검진', '종합백신, 심장사상충 검사, 혈액 검사')),
                array('산책을 싫어한다', '한쪽 다리를 살짝 든다', '귀를 계속 턴다', '물을 갑자기 많이 마신다')),
            'cat' => array('고양이', 'tabby', array(
                array('8주', '첫 접종', '종합백신 1차'), array('12주', '두 번째', '종합백신 2차와 백혈병 검사'), array('16주', '접종 마무리', '종합백신 3차와 광견병'),
                array('5 – 6개월', '중성화', '발정이 오기 전에 하면 좋습니다'), array('해마다', '추가 접종과 검진', '3년마다 종합백신, 해마다 콩팥 검사')),
                array('화장실을 자주 들락거린다', '구석에 숨어 나오지 않는다', '그루밍을 하지 않는다', '이틀 넘게 밥을 안 먹는다')),
        ),
        'care' => array(
            array('syringe', '예방접종', '접종 수첩을 휴대폰으로도 보내 드립니다', 'price'), array('stethoscope', '건강검진', '나이에 맞춰 다섯 가지로 나눴습니다', 'checkup'), array('scissors', '중성화와 수술', '마취 담당 수의사가 따로 있습니다', 'surgery'),
            array('cat', '고양이 전용 진료실', '강아지와 마주치지 않는 2층 진료실', 'about'), array('bone', '정형외과', '슬개골과 십자인대 수술을 합니다', 'surgery'), array('smile', '치과', '치석 제거와 발치, 치과 엑스레이', 'price'),
        ),
        'pets' => array('golden', 'nap', 'fluffy', 'tuxedo', 'beagle', 'cat'),
    ),
    'faq'       => array(
        array('예약 없이 가도 되나요?', '됩니다. 예약한 아이 다음에 봐 드리며 평일 오후 2 – 4시가 가장 한가합니다.'),
        array('고양이가 이동장에 안 들어가요', '사흘 전부터 이동장을 열어 두고 안에서 간식을 주세요. 그래도 어려우면 미리 먹는 안정제를 처방해 드립니다.'),
        array('펫보험이 되나요?', '대부분 됩니다. 진료비 영수증과 진료 기록을 바로 떼어 드립니다.'),
        array('수술할 때 보호자가 볼 수 있나요?', '수술실 화면을 대기실에서 보실 수 있습니다. 원하지 않으시면 끄고 기다리셔도 됩니다.'),
    ),
    'menus' => array(
        array('병원 소개', 'about', array(array('병원 소개', 'about'), array('수의사', 'vets'), array('오시는 길', 'location'))),
        array('진료', 'checkup', array(array('건강검진', 'checkup'), array('수술', 'surgery'), array('응급', 'emergency'))),
        array('비용', 'price'),
        array('다정한 이야기', 'board:friends', array(array('우리 친구들', 'board:friends'), array('돌보기 수첩', 'board:tips'), array('알림', 'board:notice'))),
        array('예약', 'reserve', array(array('진료 예약', 'reserve'), array('예약 확인', 'board:inquiry'), array('자주 묻는 질문', 'faq'))),
    ),
    'boards' => array('notice' => array('알림', 'list'), 'friends' => array('우리 친구들', 'gallery'), 'tips' => array('돌보기 수첩', 'list'), 'inquiry' => array('예약 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '무서운 곳이 아니게', 'lead' => '진료대에 올리기 전에 바닥에 같이 앉아 냄새부터 맡게 합니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'sofa', 'title' => '처음 오는 날', 'text' => array('아이가 병원을 싫어하면 보호자도 자꾸 미루게 됩니다. 그래서 첫날은 간식을 먹고 몸무게만 재고 가셔도 됩니다. 비용은 받지 않습니다.', '진료실이 익숙해진 아이는 심장 소리도 더 정확하게 들립니다.'), 'sign' => '대표원장 서다정'),
            array('type' => 'cards', 'title' => '이렇게 나눴습니다', 'class' => 'is_soft', 'items' => array(array('icon' => 'dog', 'title' => '1층 강아지', 'text' => '미끄럽지 않은 바닥과 넓은 대기실, 큰 아이용 체중계가 있습니다.'), array('icon' => 'cat', 'title' => '2층 고양이', 'text' => '계단이 따로 있습니다. 이동장을 올려 둘 높은 선반을 두었습니다.'), array('icon' => 'moon', 'title' => '입원실', 'text' => '밤에도 수의사가 있고, 두 시간마다 사진을 보내 드립니다.'))),
        )),
        'vets' => array('title' => '수의사', 'lead' => '네 명이 돌아가며 24시간을 지킵니다.', 'sections' => array(array('type' => 'people', 'items' => array(
            array('img' => '', 'name' => '서다정', 'role' => '대표원장 · 내과', 'text' => '고양이 두 마리, 강아지 한 마리와 삽니다.', 'list' => array('수의내과학 석사', '한국고양이수의사회 회원')),
            array('img' => '', 'name' => '강한결', 'role' => '외과 원장', 'text' => '수술 전날에는 커피를 마시지 않습니다.', 'list' => array('수의외과학 박사', '정형외과 수술 담당')),
            array('img' => '', 'name' => '오보리', 'role' => '응급 · 야간', 'text' => '밤에 전화하셔도 됩니다. 깨어 있습니다.', 'list' => array('응급중환자 진료 담당')))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '진료 시간', 'class' => 'is_soft'))),
        'checkup' => array('title' => '건강검진', 'lead' => '일곱 살부터는 사람의 마흔다섯 살과 같습니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('', '기본', '일곱 살부터', '열 살부터'), 'rows' => array(array('신체검사·혈액', '포함', '포함', '포함'), array('엑스레이', '포함', '포함', '포함'), array('복부 초음파', '–', '포함', '포함'), array('심장 초음파', '–', '–', '포함'), array('호르몬 검사', '–', '–', '포함'), array('걸리는 시간', '1시간', '2시간', '3시간'), array('비용', '12만원', '28만원', '45만원')), 'note' => '검사 전 8시간은 굶고, 물은 먹여도 됩니다.'),
            array('type' => 'text', 'img' => 'fluffy', 'title' => '결과는 앉아서 듣습니다', 'class' => 'is_soft', 'text' => array('수치만 적힌 종이를 드리지 않습니다. 사진을 같이 보면서 지금 할 일과 다음에 볼 것을 한 장으로 정리해 드립니다.')),
        )),
        'surgery' => array('title' => '수술', 'sections' => array(
            array('type' => 'steps', 'title' => '수술하는 날', 'items' => array(array('아침 검사', '마취해도 되는 상태인지 확인합니다.', '1시간'), array('마취', '담당 수의사가 끝까지 곁에 있습니다.', '20분'), array('수술', '대기실 화면으로 보실 수 있습니다.', '40분 – 2시간'), array('깨어나기', '눈을 뜰 때 보호자가 보이게 합니다.', '1 – 2시간'))),
            array('type' => 'price', 'title' => '많이 하는 수술', 'class' => 'is_soft', 'groups' => array('중성화' => array(array('수컷 고양이', '15만원'), array('암컷 고양이', '35만원'), array('수컷 강아지', '20만원부터'), array('암컷 강아지', '40만원부터')), '정형·치과' => array(array('슬개골 한쪽', '150만원부터'), array('십자인대', '250만원부터'), array('스케일링', '18만원부터', '마취 포함')))),
        )),
        'emergency' => array('title' => '응급', 'lead' => '아래에 하나라도 해당하면 지금 전화하세요.', 'sections' => array(
            array('type' => 'checks', 'items' => array('숨을 헐떡이거나 잇몸이 파랗다', '초콜릿, 포도, 양파, 백합을 먹었다', '한 시간에 세 번 넘게 토한다', '배가 갑자기 부풀었다', '소변을 하루 넘게 못 본다', '경련을 한다')),
            array('type' => 'steps', 'title' => '오시는 동안', 'class' => 'is_soft', 'items' => array(array('전화', '무엇을 언제 먹었는지 알려 주세요. 억지로 토하게 하지 마세요.'), array('감싸기', '담요로 몸을 감싸 움직임을 줄입니다.'), array('챙기기', '먹은 것의 포장지나 토한 것을 사진으로 찍어 오세요.'))),
            array('type' => 'cta', 'text' => '밤에는 이 번호로 전화하세요', 'sub' => '야간 진료비는 기본 6만원입니다.'),
        )),
        'price' => array('title' => '비용', 'lead' => '몸무게 5kg 기준입니다. 진료 전에 예상 비용을 적어 드립니다.', 'sections' => array(array('type' => 'price', 'groups' => array(
            '진료' => array(array('초진', '1만원'), array('재진', '7천원'), array('야간·응급', '6만원', '20시부터 다음 날 10시')),
            '예방접종' => array(array('종합백신', '3만원'), array('광견병', '2만 5천원'), array('켄넬코프·코로나', '각 2만원'), array('심장사상충 약 한 달', '1만 5천원')),
            '검사' => array(array('혈액 검사', '6만원부터'), array('엑스레이 두 장', '4만원'), array('초음파', '6만원')), '돌봄' => array(array('입원 하루', '8만원'), array('발톱·항문낭', '1만원'), array('귀 청소', '1만 5천원'))), 'note' => '구조한 길고양이는 진료비의 30%를 빼 드립니다.'))),
        'reserve' => array('title' => '진료 예약', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '그래도 걱정되면 전화 주세요'))),
    ),
);
