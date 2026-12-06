<?php
// Exercise the controller's real comment query against stored comments, independently of HTTP attempts.
$source = file_get_contents(__DIR__ . '/../plib/controllers/IndexController.php');
$start = strpos($source, '            // Actual stored WordPress comments');
$end = strpos($source, '            $this->respond($j);', $start);
$body = substr($source, $start, $end - $start);
class CommentsFixture {
    public static PDO $pdo;
    public static array $logs=[];
    protected function appendLog(string $message): void { self::$logs[]=$message; }
    protected static function getWpInstall($domain): array {
        return ['pdo' => self::$pdo, 'db' => 'main', 'prefix' => 'wp_', 'wp_path'=>'/var/www/vhosts/site.example/httpdocs/wp-config.php'];
    }
}
eval('class CountsController extends CommentsFixture { public function read() { $domain="site.example"; $period=86400; $j=[]; $report=static function($phase,$percent){}; '.$body.' return $j; } }');
CommentsFixture::$pdo = new PDO('sqlite::memory:');
CommentsFixture::$pdo->exec('CREATE TABLE wp_comments (comment_date_gmt TEXT, comment_type TEXT, comment_approved TEXT)');
$stmt = CommentsFixture::$pdo->prepare('INSERT INTO wp_comments VALUES (?, ?, ?)');
foreach ([[-3600, '', '1'],[-7200,'comment','spam'],[-90000,'comment','trash'],[-1000,'pingback','1'],[3600,'comment','1']] as [$offset,$type,$status]) {
    $stmt->execute([gmdate('Y-m-d H:i:s', time()+$offset),$type,$status]);
}
$r=(new CountsController)->read();
if (!CommentsFixture::$logs) throw new RuntimeException('Access-log scan was not recorded');
if ($r['comments_total']!==4 || $r['comments_added_24h']!==2) throw new RuntimeException(json_encode($r));
if ($r['comments_by_status']!==['approved'=>2,'pending'=>0,'spam'=>1,'trash'=>1]) throw new RuntimeException('Incorrect status totals');
CommentsFixture::$pdo->exec('DROP TABLE wp_comments');
$r=(new CountsController)->read();
if ($r['comments_total']!==null || empty($r['comments_note'])) throw new RuntimeException('Missing table must remain unavailable, not zero');
echo "Stored comment totals, UTC 24-hour window, moderation states, pingback exclusion and unavailable database passed\n";
