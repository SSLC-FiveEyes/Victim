<?php
declare(strict_types=1);
/** Topic-specific links to published ESG records, without exposing internal files. */
function render_esg_library(string $key): void {
    $topics = [
        'esg-1-1'=>['지속가능경영 활동요약 자료','환경지표 관리체계 안내 자료'],
        'esg-1-2'=>['고객 접근성 의견수렴 자료','중소기업 동반성장 간담회 자료'],
        'esg-1-3'=>['지속가능경영 활동요약 자료'],
        'esg-2-1'=>['에너지 효율 개선 추진 자료','공항 자원순환 캠페인 자료','환경지표 관리체계 안내 자료'],
        'esg-3-1'=>['협력업체 안전 소통회의 자료','가족 친화 편의시설 점검 자료'],
        'esg-3-2'=>['지역사회와 함께하는 환경정비 자료','공항 자원순환 캠페인 자료'],
        'esg-3-3'=>['지속가능경영 활동요약 자료'],
        'esg-3-4'=>['중소기업 동반성장 간담회 자료','협력업체 안전 소통회의 자료'],
        'esg-3-5'=>['인권 존중 실천주간 자료','고객 접근성 의견수렴 자료'],
        'esg-4-1'=>['윤리경영 실천 안내 자료','인권 존중 실천주간 자료'],
        'esg-4-2'=>['공정거래 교육 결과 자료','중소기업 동반성장 간담회 자료'],
        'esg-4-3'=>['윤리경영 실천 안내 자료'],
        'esg-5-1'=>['환경지표 관리체계 안내 자료','지속가능경영 활동요약 자료'],
    ];
    if (!isset($topics[$key])) { return; }
    $titles=$topics[$key];
    $placeholders=implode(',', array_fill(0,count($titles),'?'));
    $rows=query("SELECT p.id,p.title,p.published_on,COUNT(f.id) AS file_count FROM public_posts p LEFT JOIN public_post_files f ON f.post_id=p.id WHERE p.category='ESG' AND p.title IN ($placeholders) GROUP BY p.id,p.title,p.published_on ORDER BY p.published_on DESC,p.id DESC",$titles)->fetchAll();
    $report=null;
    if ($key==='esg-1-3') {
        $report=query("SELECT p.id,p.title,p.published_on,f.id AS file_id FROM public_content p LEFT JOIN public_content_files f ON f.content_id=p.id AND f.purpose='attachment' WHERE p.kind='publication' AND p.is_published=1 AND p.title=? ORDER BY p.id DESC,f.id LIMIT 1",['지속가능경영 요약'])->fetch();
    }
    ?>
<section class="guide-block esg-library" aria-labelledby="esg-library-title"><h3 id="esg-library-title">관련 자료</h3><p>관심 있는 자료를 선택하면 게시물 내용과 첨부파일을 확인할 수 있습니다.</p>
<?php if ($report): ?><div class="editorial-type-index"><strong><?=e($report['title'])?></strong><div><a href="/content.php?kind=publication&amp;id=<?=(int)$report['id']?>">간행물 상세 보기 →</a><?php if($report['file_id']): ?><a href="/content-file.php?id=<?=(int)$report['file_id']?>">보고서 PDF 다운로드 →</a><?php endif; ?></div></div><?php endif; ?>
<?php if ($rows): ?><div class="table-wrap guide-table"><table><caption class="sr-only">관련 ESG 공개자료</caption><thead><tr><th scope="col">자료명</th><th scope="col">게시일</th><th scope="col">첨부</th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><a class="table-title" href="/information.php?id=<?=(int)$row['id']?>"><?=e($row['title'])?></a></td><td class="nowrap"><?=e($row['published_on'])?></td><td><?=((int)$row['file_count']>0)?'있음':'—'?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p>관련 자료가 등록되면 이곳에서 확인할 수 있습니다.</p><?php endif; ?>
<p><a class="button button-outline" href="/information.php?category=ESG">ESG 자료 전체 보기 →</a><?php if($key==='esg-3-3'): ?> <a class="button button-outline" href="/information.php?category=<?=urlencode('채용')?>">채용 안내 보기 →</a><?php endif; ?></p></section>
<?php }
