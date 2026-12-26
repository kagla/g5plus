<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 사진관 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 사진은 img 폴더의 파일 이름(.webp 빼고)을 적고, 주소는 about 처럼 pages 의 아이디나 board:notice 처럼 게시판 아이디를 적는다.
return array(
    'motion'    => true, // 스크롤로 움직이는 첫 화면
    'name'      => '빛담사진관',
    'slogan'    => '오늘을 담아 둡니다',
    'tel'       => '02-000-3535',
    'email'     => 'hello@example.com',
    'address'   => '서울 마포구 연남로 000, 2층',
    'near'      => '홍대입구역 3번 출구에서 걸어서 9분',
    'map'       => array('query' => '연남동', 'station' => '홍대입구역 3번 출구', 'marks' => array('경의선숲길', '놀이터', '주민센터'), 'roads' => array('연남로', '동교로')),
    'ways'      => array('지하철' => '2호선 홍대입구역 3번 출구, 경의선숲길을 따라', '주차' => '건물 앞 한 대, 예약할 때 말씀해 주세요', '유모차' => '승강기가 있습니다'),
    'owner_word'=> '대표', 'owner' => '서빛담', 'biz_no' => '000-00-00000', 'open_word' => '촬영',
    'hours'     => array(array('평일', array(2, 3, 4, 5), '10:00', '19:00'), array('주말', array(0, 6), '09:00', '18:00'), array('월요일', array(1), '', '')),
    'hours_note'=> '모든 촬영은 예약하신 분만 모십니다. 한 시간에 한 팀입니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/', '네이버 블로그' => 'https://blog.naver.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('사진관' => 'about', '촬영과 비용' => 'price', '오시는 길' => 'location'),
    'form'      => array(
        'page' => 'reserve', 'board' => 'inquiry', 'button' => '촬영 예약', 'send' => '예약 신청하기', 'subject' => '촬영 예약',
        'note' => '하루 안에 전화로 시간을 확정해 드립니다. 확정 전에는 비용을 받지 않습니다.',
        'fields' => array(
            array('어떤 사진인가요', 'pick', array('증명·프로필', '가족', '아기', '커플', '장수 사진', '흑백 자화상'), true), array('몇 분이 오시나요', 'number', '예) 4', true), array('원하는 날', 'date', '', true),
            array('시간', 'time', array('9시', '10시', '11시', '13시', '14시', '15시', '16시', '17시')), array('알려 주실 것', 'area', '아기 개월 수, 휠체어, 함께 오는 반려동물 등을 적어 주세요.'),
        ),
    ),
    'shop_name' => '액자 가게', 'shop_lead' => '빛담에서 찍지 않은 사진도 액자와 앨범으로 만들어 드립니다.',
    'home'      => array(
        'titles' => array('오늘은<br>한 번뿐이라서', '담아 두면<br>다시 만납니다'),
        // 떠다니는 사진은 사진 게시판(works)에 올린 새 글 열여섯 개이다. 글이 모자라면 이 사진들로 채운다.
        'photos' => array('chair', 'cam', 'finder', 'retro', 'film', 'lace', 'hug', 'old', 'sea', 'kid', 'step', 'walk', 'couple', 'hands', 'dad', 'family'),
        'words'  => '사진 한 장은 그날의 날씨와 입고 있던 옷, 옆에서 웃던 소리까지 다시 데려옵니다. 우리는 그 한 장을 위해 한 시간에 한 팀만 만납니다.',
        // 촬영: 이름, 한마디, 비용, 시간, 사진, 들어 있는 것
        'shoots' => array(
            array('가족', '세 살도 여든도 편한 자세로', '180,000원', '60분', 'family', array('보정 5장', '액자 한 개', '원본 모두')),
            array('프로필', '웃지 않아도 괜찮습니다', '120,000원', '50분', 'profile', array('보정 3장', '옷 두 벌', '화면용과 인쇄용')),
            array('아기', '졸리면 재우고 기다립니다', '220,000원', '90분', 'hug', array('보정 7장', '소품과 옷', '작은 앨범')),
            array('커플', '둘만 두고 멀리서 찍습니다', '150,000원', '60분', 'sea', array('보정 5장', '바깥 촬영', '원본 모두')),
            array('장수 사진', '고운 날, 고운 옷으로', '90,000원', '40분', 'old', array('보정 2장', '한복과 정장', '댁으로 가기도 합니다')),
        ),
        'wall'   => array('벽에 걸면<br>이만합니다', '180cm 소파 위에 건 크기입니다.'), // 쇼핑몰의 액자(분류 10) 상품. 여분필드1 에 가로x세로 cm 를 적는다. 예) 90x60
        'light'  => array('빛을 움직여 보세요', '창으로 드는 빛을 가장 좋아합니다. 부족한 만큼만 등을 켭니다.'),
    ),
    'faq'       => array(
        array('무엇을 입고 가면 좋을까요?', '줄무늬나 큰 글자가 없는 옷이 좋습니다. 가족은 색을 두세 가지로 맞춰 오시면 예쁩니다. 옷걸이에 스무 벌쯤 준비해 두었습니다.'),
        array('사진은 언제 받나요?', '고르신 날부터 닷새 안에 보정본을 보내 드립니다. 액자와 앨범은 두 주 걸립니다.'),
        array('날짜를 바꿀 수 있나요?', '이틀 전까지는 언제든 바꿔 드립니다. 아이가 아프면 당일에도 괜찮습니다.'),
        array('반려동물과 함께 찍을 수 있나요?', '네. 물과 배변 패드를 준비해 두었습니다.'),
    ),
    'menus' => array(
        array('사진관', 'about', array(array('빛담', 'about'), array('오시는 길', 'location'))), array('사진', 'board:works'), array('촬영과 비용', 'price', array(array('비용', 'price'), array('준비하실 것', 'ready'))),
        array('이야기', 'board:review', array(array('촬영 후기', 'board:review'), array('소식', 'board:notice'))), array('예약', 'reserve', array(array('촬영 예약', 'reserve'), array('예약 확인', 'board:inquiry'), array('자주 묻는 질문', 'faq'))),
    ),
    'boards' => array('notice' => array('소식', 'list'), 'works' => array('사진', 'gallery', '가족|아기|프로필|커플|장수|사진관'), 'review' => array('촬영 후기', 'talk', '가족|아기|프로필|커플|장수'), 'inquiry' => array('예약 확인', 'inquiry')),
    'pages' => array(
        'about' => array('title' => '한 시간에 한 팀', 'lead' => '기다리는 사람이 없어야 표정이 풀립니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'chair', 'side' => 'top', 'text' => array('남쪽으로 난 큰 창이 하나, 등이 두 개, 의자가 여섯 개 있는 작은 사진관입니다. 2014년에 문을 열어 돌 사진을 찍은 아이가 이제 초등학교에 다닙니다.', '첫 20분은 사진을 찍지 않습니다. 차를 마시고, 아이는 바닥에서 놉니다. 카메라가 거기 있다는 것을 잊을 때쯤 찍기 시작합니다.')),
            array('type' => 'people', 'title' => '찍는 사람', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '서빛담', 'role' => '사진가', 'text' => '눈을 크게 뜨라고 하지 않습니다. 원래 눈이 가장 예쁩니다.', 'list' => array('사진학과 졸업', '잡지 인물 사진 8년', '2014년부터 빛담사진관')))),
        )),
        'location' => array('title' => '오시는 길', 'sections' => array(array('type' => 'map'), array('type' => 'hours', 'title' => '촬영 시간', 'class' => 'is_soft'))),
        'price' => array('title' => '촬영과 비용', 'lead' => '부가세가 들어 있는 금액입니다. 고르신 원본은 모두 드립니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('촬영', '시간', '인원', '보정', '비용'), 'rows' => array(array('증명·여권', '20분', '1명', '2장', '25,000원'), array('프로필', '50분', '1명', '3장', '120,000원'), array('가족', '60분', '4명까지', '5장', '180,000원'), array('아기', '90분', '4명까지', '7장', '220,000원'), array('커플', '60분', '2명', '5장', '150,000원'), array('장수 사진', '40분', '1명', '2장', '90,000원')), 'note' => '한 분이 늘 때마다 15,000원, 보정 한 장을 더 받으시면 10,000원입니다.'),
            array('type' => 'items', 'title' => '남기는 방법', 'class' => 'is_soft', 'count' => 8, 'more' => '액자 가게 가기'),
        )),
        'ready' => array('title' => '준비하실 것', 'sections' => array(array('type' => 'steps', 'items' => array(array('예약', '신청서를 보내시면 전화로 시간을 정합니다.', '하루 안'), array('도착', '차를 마시며 어떤 사진을 원하는지 이야기합니다.', '20분'), array('촬영', '자세를 정해 드리지 않고 말을 겁니다.', '40분'), array('고르기', '큰 화면으로 함께 보며 고릅니다.', '20분'))), array('type' => 'checks', 'title' => '챙겨 오시면 좋은 것', 'class' => 'is_soft', 'items' => array('평소에 신는 깨끗한 신발', '아이가 아끼는 인형이나 책', '돌아가신 분의 사진 (함께 찍어 드립니다)', '안경은 렌즈를 뺀 것으로 하나 더')))),
        'reserve' => array('title' => '촬영 예약', 'lead' => '한 시간에 한 팀만 모십니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '오늘이 가장 젊은 날입니다'))),
    ),
);
