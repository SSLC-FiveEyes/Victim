<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
// Files are copied into the separate public storage volume only when a seed item is first created.
// Existing content, publication state and later administrator edits are never overwritten.
if(query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',['initial-public-content-2026-10-29'])->fetchColumn()) { echo "Initial public content already applied.\n"; exit; }
$seedDir=APP_ROOT.'/database/seed-assets/';
$imageDir=APP_ROOT.'/public/assets/images/';
$rows=[
 ['publication-magazine','publication','매거진','하늘이음 2026 가을호','공항의 하루를 만드는 사람들, 가족휴게공간과 지역 문화 이야기를 담은 계간 소식지입니다.','2026-10-22',[$seedDir.'magazine-cover.jpg','하늘이음 표지.jpg','image/jpeg'],[$seedDir.'magazine.pdf','하늘이음 2026 가을호.pdf','application/pdf']],
 ['publication-traveler','publication','브로슈어','공항이용 길잡이','출발 전 확인 사항과 교통·주차, 터미널 편의시설을 소개하는 이용 안내서입니다.','2026-10-18',[$seedDir.'traveler-cover.jpg','공항이용 길잡이 표지.jpg','image/jpeg'],[$seedDir.'traveler.pdf','공항이용 길잡이.pdf','application/pdf']],
 ['publication-partners','publication','브로슈어','협력업무 길잡이','업무 확인부터 작업보고, 검토와 인수인계까지 협력업무의 흐름을 소개합니다.','2026-10-13',[$seedDir.'partners-cover.jpg','협력업무 길잡이 표지.jpg','image/jpeg'],[$seedDir.'partners.pdf','협력업무 길잡이.pdf','application/pdf']],
 ['publication-sustainability','publication','브로슈어','지속가능경영 요약','환경, 지역협력, 책임경영을 살펴보는 하늘공항공사의 경영 자료입니다.','2026-10-08',[$seedDir.'sustainability-cover.jpg','지속가능경영 요약 표지.jpg','image/jpeg'],[$seedDir.'sustainability.pdf','지속가능경영 요약.pdf','application/pdf']],
 ['photo-terminal','photo','공항 풍경','하늘공항의 아침','터미널과 관제탑이 어우러진 하늘공항 전경입니다. AI로 생성한 이미지입니다.','2026-10-26',[$imageDir.'airport-hero.png','하늘공항 전경.png','image/png'],null],
 ['photo-interior','photo','시설','햇살이 머무는 대합실','창을 통해 햇살이 들어오는 여객 대합실입니다. AI로 생성한 이미지입니다.','2026-10-24',[$imageDir.'airport-interior.png','대합실.png','image/png'],null],
 ['photo-parking','photo','시설','보행 동선을 나눈 주차장','터미널 앞 보행 동선을 살펴볼 수 있는 주차장 이미지입니다. AI로 생성한 이미지입니다.','2026-10-22',[$imageDir.'airport-parking.png','주차장.png','image/png'],null],
 ['photo-culture','photo','주요 활동','공항에서 만나는 작은 공연','공항 문화공간에서 공연을 만나는 이용자들의 모습입니다. AI로 생성한 이미지입니다.','2026-10-20',[$imageDir.'airport-culture.png','문화공연.png','image/png'],null],
 ['photo-coast','photo','공항 풍경','공항 너머 지역의 풍경','바다와 소나무가 이어지는 지역 풍경입니다. AI로 생성한 이미지입니다.','2026-10-18',[$imageDir.'airport-coast.png','지역 풍경.png','image/png'],null],
 ['photo-lounge','photo','시설','가족휴게공간','가족 이용자를 위해 준비한 휴게공간입니다. AI로 생성한 이미지입니다.','2026-10-16',[$imageDir.'haneul-family-lounge-v1.webp','가족휴게공간.webp','image/webp'],null],
 ['photo-class','photo','주요 활동','어린이 공항교실','어린이들이 공항의 역할을 알아보는 공항교실입니다. AI로 생성한 이미지입니다.','2026-10-14',[$imageDir.'haneul-airport-classroom-v1.webp','어린이 공항교실.webp','image/webp'],null],
 ['photo-meeting','photo','시설','하늘 회의실 A','소규모 회의를 위한 하늘 회의실입니다. AI로 생성한 이미지입니다.','2026-10-12',[$imageDir.'haneul-meeting-a-v1.webp','하늘 회의실.webp','image/webp'],null],
 ['photo-inspection','photo','주요 활동','활주로 안전 점검','활주로 주변 시설의 안전 점검 장면입니다. AI로 생성한 이미지입니다.','2026-10-10',[$imageDir.'haneul-runway-inspection-v1.png','활주로 안전 점검.png','image/png'],null],
 ['notice-guide','notice','이용안내','공항이용 길잡이 배포 안내','방문 전 교통과 편의시설 안내를 살펴볼 수 있도록 공항이용 길잡이를 제공합니다. 첨부 안내문과 간행물 메뉴의 전체 안내서를 확인해 주세요.','2026-10-27',null,[$seedDir.'notice-guide.txt','공항이용 안내문.txt','text/plain']],
 ['press-lounge','press','보도자료','가족휴게공간 안내 개선 소식','가족 이용자를 위한 휴게공간 안내와 개선 방향을 소개합니다. 세부 내용은 첨부 보도자료에서 확인할 수 있습니다.','2026-10-23',null,[$seedDir.'press-lounge.txt','가족휴게공간 보도자료.txt','text/plain']],
 ['form-handover','form','업무서식','협력업무 인수인계 예시 서식','담당자 변경 시 업무 현황과 미완료 항목을 정리하기 위한 서식입니다. 실제 개인정보나 민감정보를 기입하지 마세요.','2026-10-20',null,[$seedDir.'form-handover.txt','협력업무 인수인계 예시.txt','text/plain']],
];
$destination=APP_ROOT.'/storage/public-content';
if(!is_dir($destination) && !mkdir($destination,0770,true) && !is_dir($destination)) { throw new RuntimeException('Unable to create public content storage'); }
foreach($rows as [$key,$kind,$category,$title,$body,$date,$cover,$attachment]) {
    if(query('SELECT 1 FROM public_content WHERE seed_key=?',[$key])->fetchColumn()) { continue; }
    db()->beginTransaction();
    try {
        query('INSERT INTO public_content(seed_key,kind,category,title,body,published_on,is_published) VALUES(?,?,?,?,?,?,1)',[$key,$kind,$category,$title,$body,$date]);
        $id=(int)db()->lastInsertId();
        foreach(['cover'=>$cover,'attachment'=>$attachment] as $purpose=>$asset) {
            if(!$asset) { continue; }
            [$source,$original,$mime]=$asset;
            if(!is_file($source)) { throw new RuntimeException('Missing initial public asset: '.$source); }
            $stored='seed-'.$key.'-'.$purpose.'.'.pathinfo($source,PATHINFO_EXTENSION);
            $target=$destination.'/'.$stored;
            if(!is_file($target) && !copy($source,$target)) { throw new RuntimeException('Unable to copy initial public asset'); }
            query('INSERT INTO public_content_files(content_id,purpose,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?,?)',[$id,$purpose,$original,$stored,$mime,filesize($target)]);
        }
        db()->commit();
    } catch(Throwable $e) { db()->rollBack(); throw $e; }
}
query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',['initial-public-content-2026-10-29']);
echo "Initial public content ready.\n";
