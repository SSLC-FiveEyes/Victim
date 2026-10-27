<?php
function site_content(): array {
    static $content=null;
    return $content??=json_decode(file_get_contents(dirname(__DIR__).'/database/content.json'),true,512,JSON_THROW_ON_ERROR);
}
function site_sections(): array { return site_content()['sections']; }
function public_categories(): array { return ['입찰','채용','정보공개','보도자료','경영공시','ESG','안전알리미','공공데이터','사규']; }
function reservation_kinds(): array { return ['항공권','주차','면세품','호텔','렌터카','교통약자','문화활동','공간대관','여행상품']; }
function contextual_links(array $topic): array {
    $title=$topic['title']; $links=[];
    if(in_array($title,['공공데이터소개','Open API','파일데이터','항공통계','ESG DATA'],true)) { $links[]=['통계 데이터 보기','/data.php']; }
    if(str_contains($title,'입찰')||$title==='구매규격사전공개') { $links[]=['입찰 공고 검색','/information.php?category='.urlencode('입찰')]; }
    if(str_contains($title,'채용')) { $links[]=['채용 공고 검색','/information.php?category='.urlencode('채용')]; }
    if($topic['section']==='support') { $links[]=['협력업무 포털','/portal/']; }
    if($topic['section']==='esg') { $links[]=['ESG 공개자료','/information.php?category=ESG']; }
    if($topic['section']==='participation'||$title==='HAC 신문고') { $links[]=['고객 문의 안내','/customer/']; }
    if($topic['section']==='news') { $links[]=['보도자료 목록','/information.php?category='.urlencode('보도자료')]; }
    if($title==='공지사항') { $links[]=['공지 목록','/notices.php']; }
    if($title==='개인정보처리방침') { $links[]=['실습 데이터 안내','/resources.php#privacy']; }
    return $links;
}

function offer_image(string $kind): string {
 return ['항공권'=>'airport-hero.png','주차'=>'airport-parking.png','렌터카'=>'airport-parking.png','호텔'=>'airport-hotel.png','문화활동'=>'airport-culture.png','여행상품'=>'airport-coast.png','공간대관'=>'airport-interior.png','교통약자'=>'airport-interior.png','면세품'=>'airport-interior.png'][$kind]??'airport-hero.png';
}
