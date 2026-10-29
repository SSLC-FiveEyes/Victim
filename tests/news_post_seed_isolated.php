<?php
declare(strict_types=1);
/* DESTRUCTIVE: run only against an independently verified disposable DB and
 * storage. This test edits and deletes posts and seed markers. It cannot prove
 * isolation; destroy the test environment afterwards.
 * docker compose ... exec -T -e AIRPORT_TEST_DISPOSABLE=1 web \
 *     php -- --confirm-isolated-test-db < tests/news_post_seed_isolated.php
 */
if (PHP_SAPI !== 'cli' || !in_array('--confirm-isolated-test-db',$argv??[],true)
    || getenv('AIRPORT_TEST_DISPOSABLE') !== '1') {
    fwrite(STDERR,"Refusing: isolated disposable DB/container/storage confirmation required.\n"); exit(2);
}
require_once '/var/www/airport/app/bootstrap.php';
function check_news_seed(bool $ok,string $message): void { if (!$ok) { throw new RuntimeException($message); } }
function run_news_seed(): string {
    $process=proc_open([PHP_BINARY,APP_ROOT.'/database/seed_news_posts.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,APP_ROOT);
    if (!is_resource($process)) { throw new RuntimeException('Could not run news post seed'); }
    fclose($pipes[0]); $out=stream_get_contents($pipes[1]); fclose($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exit=proc_close($process); check_news_seed($exit===0,'Seed failed: '.$err.' '.$out); return $out;
}
$records=json_decode((string)file_get_contents(APP_ROOT.'/database/news-posts-2026.json'),true,512,JSON_THROW_ON_ERROR);
check_news_seed(count($records)>=3,'Insufficient seed records');
run_news_seed();
$ids=[];
foreach (array_slice($records,0,3) as $record) {
    $found=query('SELECT id FROM public_posts WHERE BINARY title=BINARY ?',[$record['title']])->fetchAll();
    check_news_seed(count($found)===1,'Expected one seeded post'); $ids[]=(int)$found[0]['id'];
}
$before=(int)query('SELECT COUNT(*) FROM public_posts')->fetchColumn(); run_news_seed();
check_news_seed((int)query('SELECT COUNT(*) FROM public_posts')->fetchColumn()===$before,'Repeated import duplicated posts');
// A renamed edited post and a deleted seeded post remain as the operator left them.
$renamed=$records[0]['title'].' [운영자 수정]';
query('UPDATE public_posts SET title=?,body=? WHERE id=?',[$renamed,'운영자 변경 내용',$ids[0]]);
query('DELETE FROM public_posts WHERE id=?',[$ids[1]]);
run_news_seed();
check_news_seed((string)query('SELECT body FROM public_posts WHERE id=?',[$ids[0]])->fetchColumn()==='운영자 변경 내용','Edited post was overwritten');
check_news_seed(!(bool)query('SELECT 1 FROM public_posts WHERE BINARY title=BINARY ?',[$records[0]['title']])->fetchColumn(),'Renamed seed was recreated');
check_news_seed(!(bool)query('SELECT 1 FROM public_posts WHERE BINARY title=BINARY ?',[$records[1]['title']])->fetchColumn(),'Deleted seed was recreated');
// An independently owned post with the same title must never be claimed or changed.
query('DELETE FROM public_posts WHERE id=?',[$ids[2]]);
query('DELETE FROM public_content_seed_markers WHERE seed_key=?',['news-post-v1-'.$records[2]['seed_key']]);
query('INSERT INTO public_posts(category,title,body,published_on,closes_on) VALUES(?,?,?,?,NULL)',[$records[2]['category'],$records[2]['title'],'독립 작성 게시글',$records[2]['published_on']]);
run_news_seed();
$collision=query('SELECT body FROM public_posts WHERE BINARY title=BINARY ?',[$records[2]['title']])->fetchAll();
check_news_seed(count($collision)===1 && $collision[0]['body']==='독립 작성 게시글','Title collision was overwritten or duplicated');
check_news_seed(!(bool)query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',['news-post-v1-'.$records[2]['seed_key']])->fetchColumn(),'Unmanaged post was incorrectly claimed');
echo "PASS: news post repeat, operator edit, deletion and title collision preservation.\n";
echo "Disposable database remains modified; destroy the test environment and storage.\n";
