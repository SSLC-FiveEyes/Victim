<?php
function site_content(): array {
    static $content=null;
    return $content??=json_decode(file_get_contents(dirname(__DIR__).'/database/content.json'),true,512,JSON_THROW_ON_ERROR);
}
require_once __DIR__.'/site-guides.php';
/** Prefer persisted guide content after an explicit import. */
function site_enrichments(): array {
    static $items=null;
    return $items??=site_guide_overlay(site_guide_sources());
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

/** Public image metadata. Unknown or unfinished assets deliberately have no image. */
function site_media(string $assetId): array {
    $assets = [
        'E01' => ['airport-hero.png', '터미널과 관제탑, 항공기가 어우러진 가상 하늘공항 전경', 1672, 941],
        'E02' => ['airport-interior.png', '나무 좌석과 큰 창, 보행 통로가 있는 가상 하늘공항 대합실', 1672, 941],
        'E03' => ['airport-parking.png', '가상 하늘공항 터미널 앞 주차장과 분리된 보행 통로', 1672, 941],
        'E04' => ['airport-culture.png', '가상 하늘공항 공용 문화공간에서 현악 연주를 듣는 방문객', 1672, 941],
        'E05' => ['airport-hotel.png', '침대 두 개와 창가 의자가 있는 가상의 트윈 객실', 1672, 941],
        'E06' => ['airport-coast.png', '소나무와 바다가 이어지는 가상의 해안 산책길', 1672, 940],
        'N01' => ['haneul-family-lounge-v1.webp', '나무 좌석과 낮은 테이블, 유모차 대기 구역이 있는 가상 가족휴게공간', 1280, 720],
        'N02' => ['haneul-airport-classroom-v1.webp', '가상 공항교육실에서 모형 비행기로 공항 서비스를 배우는 강사와 어린이들', 1280, 720],
        'N03' => ['haneul-meeting-a-v1.webp', '8인용 회의 테이블과 의자를 갖춘 가상 하늘 회의실 A', 1280, 720],
    ];
    if (!isset($assets[$assetId])) { return []; }
    [$file, $alt, $width, $height] = $assets[$assetId];
    $directory = dirname(__DIR__) . '/public/assets/images/';
    if (!is_file($directory . $file)) { return []; }
    $stem = pathinfo($file, PATHINFO_FILENAME);
    $card = $stem . '-card.webp';
    $mobile = $stem . '-mobile.webp';
    return [
        'id' => $assetId, 'file' => $file, 'src' => '/assets/images/' . $file,
        'alt' => $alt, 'width' => $width, 'height' => $height,
        'card_src' => is_file($directory . $card) ? '/assets/images/' . $card : null,
        'mobile_src' => is_file($directory . $mobile) ? '/assets/images/' . $mobile : null,
        'caption' => 'AI 생성 가상 이미지',
    ];
}

function site_media_image(string $assetId, string $class = '', bool $priority = false, string $sizes = '(max-width: 640px) 100vw, 50vw'): string {
    $media = site_media($assetId);
    if (!$media) { return ''; }
    $picture = '<picture class="' . e(trim('site-media ' . $class)) . '" data-media-id="' . e($assetId) . '">';
    if ($media['mobile_src']) {
        $picture .= '<source media="(max-width: 640px)" srcset="' . e($media['mobile_src']) . '" width="768" height="576">';
    }
    $picture .= '<img class="site-media-image" src="' . e($media['src']) . '"';
    if ($media['card_src']) {
        $picture .= ' srcset="' . e($media['card_src']) . ' 640w, ' . e($media['src']) . ' 1280w" sizes="' . e($sizes) . '"';
    }
    $picture .= ' alt="' . e($media['alt']) . '" width="' . $media['width'] . '" height="' . $media['height'] . '" loading="' . ($priority ? 'eager' : 'lazy') . '" decoding="async"';
    if ($priority) { $picture .= ' fetchpriority="high"'; }
    return $picture . '></picture>';
}

function offer_media_id(int $offerId): ?string {
    return [27 => 'N02', 29 => 'N03'][$offerId] ?? null;
}

function offer_image(string $kind, ?int $offerId = null, ?string $title = null): string {
    $parkingImages=['하늘공항 단기주차'=>'haneul-parking-short-v1.png','하늘공항 장기주차'=>'haneul-parking-long-v1.png','가람공항 주차'=>'haneul-parking-coast-v1.png'];
    if ($kind==='주차' && isset($parkingImages[$title]) && is_file(APP_ROOT.'/public/assets/images/'.$parkingImages[$title])) { return $parkingImages[$title]; }
    $assetId = offer_media_id($offerId ?? 0);
    if ($assetId && ($media = site_media($assetId))) { return $media['file']; }
 return ['항공권'=>'airport-hero.png','주차'=>'airport-parking.png','렌터카'=>'airport-parking.png','호텔'=>'airport-hotel.png','문화활동'=>'airport-culture.png','여행상품'=>'airport-coast.png','공간대관'=>'airport-interior.png','교통약자'=>'airport-interior.png','면세품'=>'airport-interior.png'][$kind]??'airport-hero.png';
}
