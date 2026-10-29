<?php
declare(strict_types=1);
require_once APP_ROOT.'/app/open-data-provenance.php';
/** Links to existing datasets referenced by specific public-data posts. */
function render_post_data_links(array $post): void {
    if (($post['category'] ?? '') !== '공공데이터') return;
    $links = [
        '월간 가상 여객 이용실적 자료' => ['statistics', '월간 여객·운항 통계'],
        '공항별 공개 편의시설 목록 자료' => ['facilities', '공항별 편의시설 목록'],
        '교통연계 안내 목록 자료' => ['transport', '공항 교통연계 목록'],
        '가상 주차장 안내정보 자료' => ['parking', '공항 주차장 기본현황'],
        '공항 문화행사 일정 자료' => ['events', '공항 문화행사 일정'],
        '시설 사용 안내항목 자료' => ['spaces', '공항 공개 공간 안내'],
        '데이터 갱신 이력 자료' => ['updates', '공개데이터 갱신 이력'],
        '지역공항 서비스 분류 자료' => ['airport-service-categories', '지역공항 서비스 분류'],
        '공개자료 분류코드 자료' => ['public-resource-codes', '공개자료 분류코드'],
        '고객 문의 분야별 통계 자료' => ['customer-inquiry-statistics', '고객 문의 분야별 통계'],
        '편의시설 점검주기 안내 자료' => ['facility-inspection-intervals', '편의시설 점검주기 안내'],
        '환경 캠페인 활동목록 자료' => ['environment-campaigns', '환경 캠페인 활동목록'],
    ];
    $link = $links[$post['title'] ?? ''] ?? null;
    if (!$link) return;
    [$slug,$label] = $link;
    if ($slug === 'statistics') {
        $detail='/data.php?year=2026'; $csv='/data.php?year=2026&format=csv'; $json='/api/statistics.php?year=2026';
    } else {
        $dataset=query('SELECT id,slug,title,fields FROM dataset_catalog WHERE slug=?',[$slug])->fetch();
        // A deleted dataset should not leave behind a broken or misleading link.
        if (!$dataset || $dataset['title'] !== $label) return;
        $newSlugs=['airport-service-categories','public-resource-codes','customer-inquiry-statistics','facility-inspection-intervals','environment-campaigns'];
        if (in_array($slug,$newSlugs,true)) {
            if (!new_open_dataset_matches($dataset,$slug,$label)) return;
        }
        $detail='/data.php?dataset='.rawurlencode($slug);
        $csv=$detail.'&format=csv'; $json='/api/data.php?dataset='.rawurlencode($slug);
    }
    ?>
    <section class="editorial-section" aria-labelledby="post-data-heading">
      <h3 id="post-data-heading">관련 데이터</h3>
      <p><?=e($label)?>의 제공 항목과 자료를 확인할 수 있습니다.<?=$slug==='statistics'?' 다른 연도는 통계 화면에서 선택하세요.':''?></p>
      <div class="data-widget-links"><a class="button button-outline" href="<?=e($detail)?>">자료 상세 보기 →</a> <a class="button button-outline" href="<?=e($csv)?>">CSV 다운로드</a> <a class="button button-outline" href="<?=e($json)?>">JSON 보기</a><?php if (in_array($slug, ['airport-service-categories','public-resource-codes','customer-inquiry-statistics','facility-inspection-intervals','environment-campaigns'], true)): ?> <a class="button button-outline" href="<?=e($json.'&download=1')?>">JSON 다운로드</a><?php endif; ?></div>
    </section>
    <?php
}
