<?php
/**
 * Failed logins that WHMCS recorded in its own activity log (tblactivitylog), read only; no WHMCS code is executed.
 * A failed WHMCS login is answered with a redirect, like a successful one, so the access log cannot tell them apart.
 * WHMCS logs failed admin logins ("Failed Admin Login Attempt - Username: …" or "- IP: …"); older versions also
 * logged failed client logins of existing accounts ("Failed Login Attempt - User ID: …").
 */
class VtWhmcsLogins
{
    public const DAYS = 30; // failures are rare on WHMCS: a day would nearly always be empty

    public static function inspect(PDO $pdo, string $db, ?int $now = null): array
    {
        if (!preg_match('/^[a-zA-Z0-9_.$-]+$/', $db)) throw new RuntimeException('Invalid database identifier');
        $now = $now ?? time();
        try {
            $q = $pdo->prepare("SELECT date, description, ipaddr FROM `$db`.`tblactivitylog`
                WHERE date >= ? AND (description LIKE 'Failed Admin Login Attempt%' OR description LIKE 'Failed Login Attempt%')
                ORDER BY id DESC LIMIT 2001");
            $q->execute([date('Y-m-d H:i:s', $now - self::DAYS * 86400)]);
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return ['available' => false];
        }
        $limited = count($rows) > 2000; $rows = array_slice($rows, 0, 2000);
        $users = []; $pairs = []; $admin = 0; $client = 0; $last = 0;
        foreach ($rows as $row) {
            $d = (string)$row['description'];
            $isAdmin = stripos($d, 'Failed Admin Login') === 0;
            $isAdmin ? $admin++ : $client++;
            $last = max($last, (int)strtotime((string)$row['date']));
            $name = '';
            if (preg_match('/Username:\s*(\S{1,64})/i', $d, $m)) $name = $m[1];
            elseif (preg_match('/User ID:\s*(\d+)/i', $d, $m)) $name = 'client #' . $m[1];
            if (preg_match('/[\x00-\x1f\x7f]/', $name)) $name = '';
            $ip = '';
            if (preg_match('/IP:\s*([0-9a-fA-F:.]{3,45})/', $d, $m) && filter_var($m[1], FILTER_VALIDATE_IP)) $ip = $m[1];
            elseif (filter_var((string)$row['ipaddr'], FILTER_VALIDATE_IP)) $ip = (string)$row['ipaddr'];
            if ($name !== '') $users[$name] = ($users[$name] ?? 0) + 1;
            if ($ip !== '') { $k = $name !== '' ? $name : '?'; $pairs[$ip][$k] = ($pairs[$ip][$k] ?? 0) + 1; }
        }
        arsort($users); $ips = [];
        foreach ($pairs as $ip => $names) {
            arsort($names);
            $ips[] = ['ip' => (string)$ip, 'count' => array_sum($names), 'users' => self::names(array_diff_key($names, ['?' => 0]), 5)];
        }
        usort($ips, fn($a, $b) => $b['count'] <=> $a['count']);
        return ['available' => true, 'days' => self::DAYS, 'checked' => count($rows), 'limited' => $limited, 'admin' => $admin, 'client' => $client,
                'last' => $last ?: null, 'top_users' => self::names($users, 20), 'top_ips' => array_slice($ips, 0, 10)];
    }

    /** The WHMCS database of a site: the installation (found by the root helper) in or above the site's web root */
    public static function dbFor(string $domain, ?array $cmsConfigs, PDO $pdo): string
    {
        $st = $pdo->prepare("SELECT h.www_root FROM psa.domains d JOIN psa.hosting h ON h.dom_id = d.id WHERE d.name = ? LIMIT 1");
        $st->execute([$domain]);
        $root = rtrim((string)$st->fetchColumn(), '/');
        if ($root === '' || !str_starts_with($root, '/var/www/vhosts/')) return '';
        $rel = substr($root, strlen('/var/www/vhosts/'));
        foreach ($cmsConfigs ?? [] as $c) {
            if (($c['type'] ?? '') !== 'whmcs' || !isset($c['root'], $c['db'])) continue;
            if (!in_array(strtolower((string)($c['host'] ?? 'localhost')), ['', 'localhost', '127.0.0.1', '::1'], true)) continue; // another database server
            $r = rtrim((string)$c['root'], '/');
            if ($r==='' || preg_match('~(?:^|/)\.\.(?:/|$)~',$r)) continue;
            if ($r === $rel || str_starts_with($rel, $r . '/')) return (string)$c['db'];
        }
        return '';
    }

    private static function names(array $names, int $limit): array
    {
        $out = [];
        foreach (array_slice($names, 0, $limit, true) as $user => $count) $out[] = ['user' => (string)$user, 'count' => $count];
        return $out;
    }
}
