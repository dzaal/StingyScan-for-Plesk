<?php
// Database cleanup: selection rules (one source for scan, preview and recheck), overlap counted once, protected
// revisions, renewed transients, byte-exact duplicate meta, the size estimate, and the job: several batches,
// a batch error with retry, an item that keeps failing, no double deletion or counting, stop and resume.
require_once __DIR__ . '/../plib/library/VtDataDir.php';
require_once __DIR__ . '/../plib/library/VtDbTidyJob.php';
$fail = static function (string $m) { fwrite(STDERR, "FAIL: $m\n"); exit(1); };
$check = static function (bool $ok, string $m) use ($fail) { if (!$ok) $fail($m); };
$dir = sys_get_temp_dir() . '/stingy-dbtidy-' . bin2hex(random_bytes(4)); mkdir($dir); VtDataDir::useBase($dir);
$now = 1800000000; $old = gmdate('Y-m-d H:i:s', $now - 90 * 86400); $recent = gmdate('Y-m-d H:i:s', $now - 86400);

function fixture(): PDO
{
    $pdo = new PDO('sqlite::memory:'); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE wp_posts (ID INTEGER PRIMARY KEY, post_author INT DEFAULT 1, post_date TEXT, post_date_gmt TEXT, post_content TEXT DEFAULT "", post_title TEXT DEFAULT "", post_excerpt TEXT DEFAULT "",
        post_status TEXT, comment_status TEXT DEFAULT "open", ping_status TEXT DEFAULT "open", post_password TEXT DEFAULT "", post_name TEXT DEFAULT "", to_ping TEXT DEFAULT "", pinged TEXT DEFAULT "",
        post_modified TEXT DEFAULT "", post_modified_gmt TEXT DEFAULT "", post_content_filtered TEXT DEFAULT "", post_parent INT DEFAULT 0, guid TEXT DEFAULT "", menu_order INT DEFAULT 0, post_type TEXT,
        post_mime_type TEXT DEFAULT "", comment_count INT DEFAULT 0)');
    $pdo->exec('CREATE TABLE wp_comments (comment_ID INTEGER PRIMARY KEY, comment_post_ID INT, comment_author TEXT DEFAULT "", comment_author_email TEXT DEFAULT "", comment_author_url TEXT DEFAULT "",
        comment_author_IP TEXT DEFAULT "", comment_date TEXT DEFAULT "", comment_date_gmt TEXT DEFAULT "", comment_content TEXT DEFAULT "", comment_karma INT DEFAULT 0, comment_approved TEXT,
        comment_agent TEXT DEFAULT "", comment_type TEXT, comment_parent INT DEFAULT 0, user_id INT DEFAULT 0)');
    foreach (['postmeta' => 'meta_id INTEGER PRIMARY KEY, post_id INT', 'commentmeta' => 'meta_id INTEGER PRIMARY KEY, comment_id INT', 'usermeta' => 'umeta_id INTEGER PRIMARY KEY, user_id INT',
        'termmeta' => 'meta_id INTEGER PRIMARY KEY, term_id INT'] as $t => $cols) $pdo->exec("CREATE TABLE wp_$t ($cols, meta_key TEXT, meta_value BLOB)");
    $pdo->exec('CREATE TABLE wp_users (ID INTEGER PRIMARY KEY, user_login TEXT)');
    $pdo->exec('CREATE TABLE wp_terms (term_id INTEGER PRIMARY KEY, name TEXT, slug TEXT, term_group INT DEFAULT 0)');
    $pdo->exec('CREATE TABLE wp_term_taxonomy (term_taxonomy_id INTEGER PRIMARY KEY, term_id INT, taxonomy TEXT, description TEXT DEFAULT "", parent INT DEFAULT 0, count INT DEFAULT 0)');
    $pdo->exec('CREATE TABLE wp_term_relationships (object_id INT, term_taxonomy_id INT, term_order INT DEFAULT 0, PRIMARY KEY (object_id, term_taxonomy_id))');
    $pdo->exec('CREATE TABLE wp_options (option_id INTEGER PRIMARY KEY, option_name TEXT UNIQUE, option_value TEXT, autoload TEXT DEFAULT "yes")');
    return $pdo;
}
$pdo = fixture();
$ins = static function (string $table, array $row) use ($pdo) { $st = $pdo->prepare("INSERT INTO wp_$table (" . implode(',', array_keys($row)) . ') VALUES (' . implode(',', array_fill(0, count($row), '?')) . ')'); $st->execute(array_values($row)); return (int)$pdo->lastInsertId(); };
// Posts: page 1 with 7 old revisions (5 newest kept), page 2 with 3 old revisions (all kept), recent revisions of page 1
$ins('posts', ['ID' => 1, 'post_date' => $old, 'post_status' => 'publish', 'post_type' => 'page', 'post_title' => 'Home']);
$ins('posts', ['ID' => 2, 'post_date' => $old, 'post_status' => 'publish', 'post_type' => 'post']);
for ($i = 0; $i < 7; $i++) $ins('posts', ['ID' => 10 + $i, 'post_date' => gmdate('Y-m-d H:i:s', $now - (200 - $i) * 86400), 'post_status' => 'inherit', 'post_type' => 'revision', 'post_parent' => 1, 'post_content' => str_repeat('x', 100)]);
for ($i = 0; $i < 3; $i++) $ins('posts', ['ID' => 20 + $i, 'post_date' => $old, 'post_status' => 'inherit', 'post_type' => 'revision', 'post_parent' => 2]);
$ins('posts', ['ID' => 30, 'post_date' => $old, 'post_status' => 'auto-draft', 'post_type' => 'post']);
$ins('posts', ['ID' => 31, 'post_date' => $recent, 'post_status' => 'auto-draft', 'post_type' => 'post']);
$ins('posts', ['ID' => 40, 'post_date' => $old, 'post_status' => 'trash', 'post_type' => 'post']);
$ins('posts', ['ID' => 41, 'post_date' => $old, 'post_status' => 'trash', 'post_type' => 'shop_order']);
// Comments: spam comment, spam pingback (in two categories), approved trackback, pending comment, order note (out of scope)
$ins('comments', ['comment_ID' => 1, 'comment_post_ID' => 2, 'comment_approved' => 'spam', 'comment_type' => 'comment', 'comment_content' => 'buy']);
$ins('comments', ['comment_ID' => 2, 'comment_post_ID' => 2, 'comment_approved' => 'spam', 'comment_type' => 'pingback']);
$ins('comments', ['comment_ID' => 3, 'comment_post_ID' => 2, 'comment_approved' => '1', 'comment_type' => 'trackback']);
$ins('comments', ['comment_ID' => 4, 'comment_post_ID' => 2, 'comment_approved' => '0', 'comment_type' => 'comment']);
$ins('comments', ['comment_ID' => 5, 'comment_post_ID' => 2, 'comment_approved' => 'trash', 'comment_type' => 'order_note']);
// Meta: orphan post meta, duplicates, near duplicates, oEmbed caches
$ins('postmeta', ['meta_id' => 1, 'post_id' => 999, 'meta_key' => '_gone', 'meta_value' => 'x']);
$ins('postmeta', ['meta_id' => 2, 'post_id' => 2, 'meta_key' => 'colour', 'meta_value' => 'blue']);
$ins('postmeta', ['meta_id' => 3, 'post_id' => 2, 'meta_key' => 'colour', 'meta_value' => 'blue']);
$ins('postmeta', ['meta_id' => 4, 'post_id' => 2, 'meta_key' => 'colour', 'meta_value' => 'Blue']);   // differs in one byte
$ins('postmeta', ['meta_id' => 5, 'post_id' => 2, 'meta_key' => 'colour', 'meta_value' => 'blue ']);  // differs in length
$ins('postmeta', ['meta_id' => 6, 'post_id' => 2, 'meta_key' => '_oembed_abc', 'meta_value' => '<iframe>']);
$ins('postmeta', ['meta_id' => 7, 'post_id' => 2, 'meta_key' => '_oembed_time_abc', 'meta_value' => '123']);
$ins('commentmeta', ['meta_id' => 1, 'comment_id' => 77, 'meta_key' => 'akismet', 'meta_value' => '1']);
$ins('users', ['ID' => 1, 'user_login' => 'admin']);
$ins('usermeta', ['umeta_id' => 1, 'user_id' => 5, 'meta_key' => 'nickname', 'meta_value' => 'ghost']);
$ins('terms', ['term_id' => 1, 'name' => 'News', 'slug' => 'news']);
$ins('termmeta', ['meta_id' => 1, 'term_id' => 9, 'meta_key' => 'order', 'meta_value' => '1']);
$ins('term_taxonomy', ['term_taxonomy_id' => 1, 'term_id' => 1, 'taxonomy' => 'category']);
$ins('term_taxonomy', ['term_taxonomy_id' => 2, 'term_id' => 1, 'taxonomy' => 'product_cat']);
$ins('term_relationships', ['object_id' => 2, 'term_taxonomy_id' => 1]);
$ins('term_relationships', ['object_id' => 500, 'term_taxonomy_id' => 1]);  // post is gone
$ins('term_relationships', ['object_id' => 501, 'term_taxonomy_id' => 2]);  // product_cat: object type not certain, kept
$ins('term_relationships', ['object_id' => 2, 'term_taxonomy_id' => 99]);   // term is gone
// Transients: one expired, one still valid, one expired site transient
foreach ([['a', $now - 10], ['b', $now + 3600]] as [$n, $t]) { $ins('options', ['option_name' => '_transient_timeout_' . $n, 'option_value' => (string)$t]); $ins('options', ['option_name' => '_transient_' . $n, 'option_value' => str_repeat('v', 50)]); }
$ins('options', ['option_name' => '_site_transient_timeout_s', 'option_value' => (string)($now - 5)]); $ins('options', ['option_name' => '_site_transient_s', 'option_value' => 'z']);

$q = VtDbTidyJob::pdoQuery($pdo);
$tidy = new VtDbTidy($q, 'wp_', null, [], $now);
$ids = static fn(array $items) => array_map(static fn($i) => $i['id'], $items);
$check($ids($tidy->candidates('revisions')) === [10, 11], 'two oldest revisions of page 1; the newest 5 and all of page 2 kept: ' . json_encode($ids($tidy->candidates('revisions'))));
$check($ids((new VtDbTidy($q, 'wp_', null, ['revisions_keep' => 0, 'revisions_days' => 30], $now))->candidates('revisions')) === [10, 11, 12, 13, 14, 15, 16, 20, 21, 22], 'keep 0: every old revision');
$check($ids((new VtDbTidy($q, 'wp_', null, ['revisions_keep' => 5, 'revisions_days' => 160], $now))->candidates('revisions')) === [10, 11], 'age and keep-N both protect');
$check($ids((new VtDbTidy($q, 'wp_', null, ['revisions_keep' => 5, 'revisions_days' => 199], $now))->candidates('revisions')) === [10], 'a revision newer than the age limit stays');
$check($ids($tidy->candidates('autodrafts')) === [30], 'only the old auto-draft');
$check($ids($tidy->candidates('trash_posts')) === [40], 'trashed orders are out of scope');
$check($ids($tidy->candidates('comments_spam')) === [1, 2] && $ids($tidy->candidates('pingbacks')) === [2] && $ids($tidy->candidates('trackbacks')) === [3], 'comment categories');
$check($ids($tidy->candidates('comments_trash')) === [], 'order notes are not comments');
$orphan = $tidy->candidates('orphan_postmeta');
$check($ids($orphan) === [1] && $orphan[0]['miss'] === 999, 'orphan post meta shows the missing post ID');
$check($ids($tidy->candidates('orphan_commentmeta')) === [1] && $ids($tidy->candidates('orphan_usermeta')) === [1] && $ids($tidy->candidates('orphan_termmeta')) === [1], 'orphan meta of every type');
$rel = $tidy->candidates('orphan_relationships');
$check(array_column($rel, 'id', 'why') === ['term' => '2:99', 'object' => '500:1'], 'orphan relationships: missing term, missing post of a post taxonomy; product_cat untouched ' . json_encode($rel));
$dup = $tidy->candidates('dup_postmeta');
$check($ids($dup) === [3] && $dup[0]['keep'] === 2, 'byte-exact duplicate only, lowest ID kept: ' . json_encode($dup));
$check($ids($tidy->candidates('oembed')) === [6, 7], 'oEmbed cache meta');
$tr = $tidy->candidates('expired_transients');
$check(array_column($tr, 'n') === ['a', 's'] && $tr[0]['b'] > 50, 'expired transients with their value row');
// A renewed transient no longer matches on recheck
$pdo->exec("UPDATE wp_options SET option_value='" . ($now + 999) . "' WHERE option_name='_transient_timeout_a'");
$check($ids($tidy->candidates('expired_transients', [$tr[0]['id']])) === [], 'renewed transient is skipped on recheck');
$pdo->exec("UPDATE wp_options SET option_value='" . ($now - 10) . "' WHERE option_name='_transient_timeout_a'");
// Analysis: overlap counted once, denominator with the same measure
[$summary, $lists] = $tidy->analyse();
$check($summary['categories']['comments_spam']['count'] === 2 && $summary['categories']['pingbacks']['count'] === 1, 'per category counts');
$union = static function (array $summary, array $cats) { $n = 0; $b = 0; foreach ($summary['atoms'] as $a) if (array_intersect($a['cats'], $cats)) { $n += $a['count']; $b += $a['bytes']; } return [$n, $b]; };
[$n, $b] = $union($summary, ['comments_spam', 'pingbacks']);
$check($n === 2 && $b === $summary['categories']['comments_spam']['bytes'], 'spam pingback counted once in a selection');
$check($union($summary, [])[0] === 0, 'empty selection is nothing');
$total = 0; foreach (['posts', 'comments', 'postmeta', 'commentmeta', 'usermeta', 'termmeta', 'term_relationships', 'options'] as $t) $total += (int)$pdo->query('SELECT SUM(' . VtDbTidy::bytes($t, 'x') . ") FROM wp_$t x")->fetchColumn();
$check($summary['denominator'] === $total && $summary['denominator'] > $b, 'denominator: same measure over the checked tables');
[$items, $counts] = VtDbTidy::confirm($lists, ['pingbacks', 'comments_spam']);
$check(count($items) === 2 && $counts['comments_spam']['candidates'] === 2 && $counts['pingbacks']['candidates'] === 0, 'confirmed: each row once, in category order ' . json_encode($counts));
$check(VtDbTidy::confirm($lists, [])[0] === [], 'empty confirmation');

// The job with a fake helper on a second database: 230 spam comments (3 batches) and 30 old auto-drafts (2 batches)
$db = fixture(); $q2 = VtDbTidyJob::pdoQuery($db);
for ($i = 1; $i <= 230; $i++) { $db->exec("INSERT INTO wp_comments (comment_ID, comment_post_ID, comment_approved, comment_type, comment_content) VALUES ($i, 1, 'spam', 'comment', 'spam $i')"); $db->exec("INSERT INTO wp_commentmeta (comment_id, meta_key, meta_value) VALUES ($i, 'k', 'v')"); }
for ($i = 1; $i <= 30; $i++) $db->exec("INSERT INTO wp_posts (ID, post_date, post_status, post_type) VALUES (" . (1000 + $i) . ", '$old', 'auto-draft', 'post')");
$summary = VtDbTidyJob::analyse('site.test', $db, 'main', 'wp_', []);
// the analysis ran with the real clock; recompute with the same rules
$check($summary['categories']['comments_spam']['count'] === 230 && $summary['categories']['autodrafts']['count'] === 30, 'job fixture analysed');
try { VtDbTidyJob::start('site.test', ['db' => 'main', 'prefix' => 'wp_', 'wp_path' => 'x/wp-config.php'], 'admin', str_repeat('0', 64), ['comments_spam'], static fn() => null); $fail('a stale token must be refused'); }
catch (RuntimeException $e) { $check(str_contains($e->getMessage(), 'preview changed'), 'stale token message'); }
try { VtDbTidyJob::start('site.test', ['db' => 'main', 'prefix' => 'wp_', 'wp_path' => 'x/wp-config.php'], 'admin', $summary['token'], ['comments_pending'], static fn() => null); $fail('nothing selected must be refused'); }
catch (RuntimeException $e) { $check(str_contains($e->getMessage(), 'Nothing selected'), 'empty selection refused'); }
$s = VtDbTidyJob::start('site.test', ['db' => 'main', 'prefix' => 'wp_', 'wp_path' => 'x/wp-config.php'], 'admin', $summary['token'], ['autodrafts', 'comments_spam'], static fn() => null);
$check($s['total'] === 260 && $s['state'] === 'queued', 'confirmed selection fixed in the job');
try { VtDbTidyJob::start('site.test', ['db' => 'main', 'prefix' => 'wp_', 'wp_path' => 'x/wp-config.php'], 'admin', $summary['token'], ['autodrafts'], static fn() => null); $fail('second job for the same site'); }
catch (RuntimeException $e) { $check(str_contains($e->getMessage(), 'already running'), 'no concurrent jobs'); }
// New candidates after confirmation are not taken along
$db->exec("INSERT INTO wp_comments (comment_ID, comment_post_ID, comment_approved, comment_type) VALUES (999, 1, 'spam', 'comment')");
$calls = 0; $pcts = []; $crashOnce = true;
$helper = static function (array $args) use ($db, $q2, &$calls, &$crashOnce) {
    $calls++; $p = json_decode(base64_decode($args[3]), true); $t = new VtDbTidy($q2, 'wp_', null, $p['settings'], time());
    $found = []; foreach ($t->candidates($p['cat'], array_column($p['items'], 'id')) as $it) $found[(string)$it['id']] = $it;
    $out = [];
    foreach ($p['items'] as $item) {
        $k = (string)$item['id'];
        if (!isset($found[$k])) { $out[$k] = ['skipped', 'No longer matches the cleanup rule', 0, null]; continue; }
        if ($k === '150') { $out[$k] = ['failed', 'WordPress refused the deletion', 0, null]; continue; } // keeps failing
        if ($p['cat'] === 'comments_spam') { $n = $db->exec("DELETE FROM wp_commentmeta WHERE comment_id=$k"); $db->exec("DELETE FROM wp_comments WHERE comment_ID=$k"); $out[$k] = ['deleted', '', $found[$k]['b'], $n]; }
        else { $db->exec("DELETE FROM wp_posts WHERE ID=$k"); $out[$k] = ['deleted', '', $found[$k]['b'], 0]; }
    }
    // The second spam batch: the helper deletes, then the answer is lost; the retry must not count those twice
    if ($p['cat'] === 'comments_spam' && $crashOnce && in_array(150, array_column($p['items'], 'id'), true)) { $crashOnce = false; return ['stdout' => json_encode(['error' => 'Cleanup batch interrupted'])]; }
    return ['stdout' => json_encode(['ok' => true, 'outcomes' => $out, 'backup' => '/var/lib/stingyscan/dbtidy-x.json'])];
};
VtDbTidyJob::run('site.test', $helper, static function ($pct) use (&$pcts) { $pcts[] = $pct; }, static fn() => ['token' => 'after'], 0);
$job = VtDbTidyJob::read('site.test'); $pub = VtDbTidyJob::publicState($job);
$st = $job['stats'];
$check($job['state'] === 'done_errors' && $pub['processed'] === 260 && $pub['total'] === 260, 'all processed; finished with errors ' . $job['state']);
$check($st['autodrafts']['deleted'] === 30 && $st['autodrafts']['processed'] === 30, 'two batches of auto-drafts');
$sp = $st['comments_spam'];
$check($sp['candidates'] === 230 && $sp['processed'] === 230 && $sp['deleted'] + $sp['skipped'] + $sp['failed'] === 230, 'spam counts add up ' . json_encode($sp));
$check($sp['failed'] === 1 && ($sp['reasons']['WordPress refused the deletion'] ?? 0) === 1, 'the refused comment failed after one retry with its reason');
$check($sp['skipped'] === 99 && ($sp['reasons']['No longer matches the cleanup rule'] ?? 0) === 99, 'the lost batch: already removed items are skipped, not counted twice');
$check($sp['deleted'] === 130 && $sp['linked'] === 130 && $sp['bytes'] > 0, 'deleted with their meta rows');
$check((int)$db->query("SELECT COUNT(*) FROM wp_comments WHERE comment_ID=999")->fetchColumn() === 1, 'a comment added after confirmation stays');
$check($pcts === array_values(array_unique($pcts)) || $pcts == array_values($pcts), 'progress reported');
$sorted = $pcts; sort($sorted); $check($sorted === $pcts && end($pcts) === 100, 'progress only goes up: ' . json_encode($pcts));
$check($job['after'] === ['token' => 'after'] && count($job['backups']) >= 3, 'fresh analysis and backups recorded');
// Stop and resume
$db->exec("DELETE FROM wp_comments"); for ($i = 1; $i <= 250; $i++) $db->exec("INSERT INTO wp_comments (comment_ID, comment_post_ID, comment_approved, comment_type) VALUES ($i, 1, 'spam', 'pingback')");
$summary = VtDbTidyJob::analyse('site.test', $db, 'main', 'wp_', []);
VtDbTidyJob::start('site.test', ['db' => 'main', 'prefix' => 'wp_', 'wp_path' => 'x/wp-config.php'], 'admin', $summary['token'], ['pingbacks'], static fn() => null);
$n = 0;
VtDbTidyJob::run('site.test', static function (array $a) use ($helper, &$n) { if (++$n === 2) VtDbTidyJob::stop('site.test'); return $helper($a); }, null, static fn() => null, 0);
$job = VtDbTidyJob::read('site.test');
$check($job['state'] === 'stopped' && $job['cursor'] === 200 && $job['stats']['pingbacks']['deleted'] === 199 && $job['stats']['pingbacks']['failed'] === 1, 'stop after the running batch ' . $job['state'] . ' ' . $job['cursor']);
VtDbTidyJob::update('site.test', static fn(array $s) => ['state' => 'failed'] + $s);
VtDbTidyJob::resume('site.test', static fn() => null);
VtDbTidyJob::run('site.test', $helper, null, static fn() => null, 0);
$job = VtDbTidyJob::read('site.test');
$check($job['state'] === 'done_errors' && $job['stats']['pingbacks']['deleted'] === 249 && $job['stats']['pingbacks']['processed'] === 250, 'resumed from the cursor');
array_map('unlink', glob("$dir/*")); rmdir($dir);
echo "Database cleanup: rules, protected revisions, overlap, renewed transient, exact duplicates, size estimate, batches, retry, stop and resume passed\n";
