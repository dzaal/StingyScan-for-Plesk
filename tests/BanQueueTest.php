<?php
// Log file scanner bulk banning as server jobs: one job per website, worked off in order, protected addresses skipped,
// bans recorded with the site, a duplicate job for a busy website refused, Stop honoured, and a summary in the log.
require_once __DIR__ . '/../plib/library/VtDataDir.php';
require_once __DIR__ . '/../plib/library/VtBanQueue.php';
$dir = sys_get_temp_dir() . '/stingy-banqueue-' . bin2hex(random_bytes(4)); mkdir($dir); VtDataDir::useBase($dir);
$log = $dir . '/user.log';
$fail = static function (string $m) { fwrite(STDERR, "FAIL: $m\n"); exit(1); };
$job = static fn(string $d, array $ips) => ['domain' => $d, 'period' => 86400, 'ips' => array_map(static fn($ip) => ['ip' => $ip, 'count' => 9], $ips),
    'protect' => ['192.0.2.9'], 'ban_period' => 'week', 'method' => 'auto', 'by' => 'admin', 'log' => $log];
$ids = VtBanQueue::enqueue([$job('a.test', ['198.51.100.1', '192.0.2.9', 'nonsense']), $job('b.test', ['198.51.100.2', '198.51.100.3'])]);
if (count($ids) !== 2) $fail('two jobs queued');
if (VtBanQueue::enqueue([$job('a.test', ['198.51.100.7'])])) $fail('a website with an active job gets no second one');
$called = [];
VtBanQueue::run(static function (string $ip, string $period, string $method) use (&$called) {
    $called[] = $ip; if ($ip === '198.51.100.3') return ['error' => 'firewall said no'];
    return ['ok' => true, 'banned' => true, 'tool' => 'fail2ban', 'jail' => 'plesk-one-week-ban'];
});
if ($called !== ['198.51.100.1', '198.51.100.2', '198.51.100.3']) $fail('banned in order, protected and invalid skipped: ' . implode(',', $called));
$jobs = array_column(VtBanQueue::publicJobs(), null, 'domain');
if ($jobs['a.test']['state'] !== 'done' || $jobs['a.test']['banned'] !== 1 || $jobs['a.test']['skipped'] !== 2) $fail('a.test counts ' . json_encode($jobs['a.test']));
if ($jobs['b.test']['banned'] !== 1 || $jobs['b.test']['failed'] !== 1 || $jobs['b.test']['done'] !== 2) $fail('b.test counts ' . json_encode($jobs['b.test']));
if (isset($jobs['a.test']['ips']) || isset($jobs['a.test']['protect'])) $fail('the page sees no address lists');
$bans = VtIpBans::all();
if (($bans['198.51.100.1']['site'] ?? '') !== 'a.test' || ($bans['198.51.100.1']['attempts'] ?? 0) !== 9 || isset($bans['198.51.100.3'])) $fail('bans recorded ' . json_encode($bans));
// Stop: a queued job stops at once; an already banned address is skipped, not banned twice
$ids = VtBanQueue::enqueue([$job('c.test', ['198.51.100.1', '198.51.100.4'])]);
VtBanQueue::stop($ids[0]);
VtBanQueue::run(static fn() => $fail('a stopped job bans nothing'));
$c = array_column(VtBanQueue::publicJobs(), null, 'domain')['c.test'];
if ($c['state'] !== 'stopped' || $c['done'] !== 0) $fail('stopped queued job ' . json_encode($c));
$ids = VtBanQueue::enqueue([$job('d.test', ['198.51.100.1', '198.51.100.5'])]);
VtBanQueue::run(static fn() => ['ok' => true, 'banned' => true, 'tool' => 'iptables']);
$d = array_column(VtBanQueue::publicJobs(), null, 'domain')['d.test'];
if ($d['skipped'] !== 1 || $d['banned'] !== 1) $fail('already banned address skipped ' . json_encode($d));
$text = (string)file_get_contents($log);
if (!str_contains($text, 'bulk job a.test done: banned 1, skipped 2') || !str_contains($text, '198.51.100.2 banned (week')) $fail("log\n$text");
array_map('unlink', glob("$dir/*")); rmdir($dir);
echo "Ban queue: order, protected addresses, per-site jobs, stop, duplicates and log passed\n";
