<?php
/**
 * Database cleanup for WordPress: the one place that decides which rows are cleanup candidates.
 *
 * The same rules serve the analysis (database scan and preview, through PDO), and the execution: the root helper
 * (sbin/site-scan wpdbtidy) embeds this file in WP-CLI and rechecks every item with candidates(..., $only) right
 * before WordPress deletes it. The SQL uses ? placeholders only (no literal % or ?), so it runs through PDO and
 * through $wpdb->prepare alike, and on SQLite in the tests.
 *
 * Size estimate: per row the sum of LENGTH() of all its columns (bytes of the stored values). The denominator is the
 * same sum over every row of the tables the cleanup checks (tableBytes()). It is an estimate of removable data;
 * indexes and page overhead are not counted, and the database files do not shrink by themselves.
 */
final class VtDbTidy
{
    public const MAX_ITEMS = 50000; // per category and run; the next analysis shows what is left
    public const DEFAULTS = ['revisions_keep' => 5, 'revisions_days' => 30, 'autodraft_days' => 7];
    /** key => [table, selected by default] in execution order */
    public const CATEGORIES = [
        'revisions' => ['posts', true], 'autodrafts' => ['posts', true], 'trash_posts' => ['posts', true],
        'comments_pending' => ['comments', false], 'comments_spam' => ['comments', true], 'comments_trash' => ['comments', true],
        'pingbacks' => ['comments', true], 'trackbacks' => ['comments', true],
        'orphan_postmeta' => ['postmeta', true], 'orphan_commentmeta' => ['commentmeta', true], 'orphan_usermeta' => ['usermeta', true], 'orphan_termmeta' => ['termmeta', true],
        'orphan_relationships' => ['term_relationships', true], 'expired_transients' => ['options', true],
        'dup_postmeta' => ['postmeta', false], 'dup_commentmeta' => ['commentmeta', false], 'dup_usermeta' => ['usermeta', false], 'dup_termmeta' => ['termmeta', false],
        'oembed' => ['postmeta', false],
    ];
    /** Post types whose Trash is left alone: WordPress internals and shop orders */
    public const KEEP_TYPES = ['revision', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation',
        'wp_font_family', 'wp_font_face', 'shop_order', 'shop_order_refund', 'shop_order_placehold', 'shop_subscription'];
    private const COLUMNS = [
        'posts' => ['ID', 'post_author', 'post_date', 'post_date_gmt', 'post_content', 'post_title', 'post_excerpt', 'post_status', 'comment_status', 'ping_status', 'post_password',
            'post_name', 'to_ping', 'pinged', 'post_modified', 'post_modified_gmt', 'post_content_filtered', 'post_parent', 'guid', 'menu_order', 'post_type', 'post_mime_type', 'comment_count'],
        'comments' => ['comment_ID', 'comment_post_ID', 'comment_author', 'comment_author_email', 'comment_author_url', 'comment_author_IP', 'comment_date', 'comment_date_gmt',
            'comment_content', 'comment_karma', 'comment_approved', 'comment_agent', 'comment_type', 'comment_parent', 'user_id'],
        'postmeta' => ['meta_id', 'post_id', 'meta_key', 'meta_value'], 'commentmeta' => ['meta_id', 'comment_id', 'meta_key', 'meta_value'],
        'usermeta' => ['umeta_id', 'user_id', 'meta_key', 'meta_value'], 'termmeta' => ['meta_id', 'term_id', 'meta_key', 'meta_value'],
        'term_relationships' => ['object_id', 'term_taxonomy_id', 'term_order'], 'options' => ['option_id', 'option_name', 'option_value', 'autoload'],
        'sitemeta' => ['meta_id', 'site_id', 'meta_key', 'meta_value'],
    ];
    /** meta table => [id column, object column, object table, object id column] */
    private const META = ['postmeta' => ['meta_id', 'post_id', 'posts', 'ID'], 'commentmeta' => ['meta_id', 'comment_id', 'comments', 'comment_ID'],
        'usermeta' => ['umeta_id', 'user_id', 'users', 'ID'], 'termmeta' => ['meta_id', 'term_id', 'terms', 'term_id']];
    /** Taxonomies whose objects are certainly posts (or links); other taxonomies only get the missing-term check */
    private const POST_TAXONOMIES = ['category', 'post_tag', 'post_format', 'nav_menu'];

    /** @var callable(string,array):array */
    private $q;
    private array $exists = [];

    public function __construct(callable $query, private string $prefix, private ?string $db, private array $settings, private int $now)
    {
        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', $prefix) || ($db !== null && !preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/', $db))) throw new InvalidArgumentException('Invalid database or table prefix');
        $this->q = $query; $this->settings = self::settings($settings);
    }

    /** Settings within sane bounds */
    public static function settings(array $s): array
    {
        $n = static fn($v, int $def, int $min, int $max) => is_numeric($v) ? max($min, min($max, (int)$v)) : $def;
        return ['revisions_keep' => $n($s['revisions_keep'] ?? null, 5, 0, 100), 'revisions_days' => $n($s['revisions_days'] ?? null, 30, 0, 3650), 'autodraft_days' => $n($s['autodraft_days'] ?? null, 7, 1, 3650)];
    }

    public function table(string $name): string { return ($this->db !== null ? '`' . $this->db . '`.' : '') . '`' . $this->prefix . $name . '`'; }

    public function has(string $name): bool
    {
        if (!isset($this->exists[$name])) { try { ($this->q)('SELECT 1 FROM ' . $this->table($name) . ' LIMIT 1', []); $this->exists[$name] = true; } catch (Throwable $e) { $this->exists[$name] = false; } }
        return $this->exists[$name];
    }

    /** Bytes of one row: the same expression for candidates and for the denominator */
    public static function bytes(string $table, string $alias): string
    {
        return '(' . implode('+', array_map(static fn($c) => 'COALESCE(LENGTH(' . $alias . '.' . $c . '),0)', self::COLUMNS[$table])) . ')';
    }

    private function rows(string $sql, array $params = []): array { return ($this->q)($sql, $params); }

    private static function in(array $values): string { return implode(',', array_fill(0, count($values), '?')); }

    /** Whether the category can be checked on this database (its tables exist) */
    public function available(string $cat): bool
    {
        $table = self::CATEGORIES[$cat][0];
        if (isset(self::META[$table])) return $this->has($table) && $this->has(self::META[$table][2]);
        if ($cat === 'orphan_relationships') return $this->has('term_relationships') && $this->has('term_taxonomy') && $this->has('posts');
        return $this->has($table);
    }

    /**
     * Candidates of one category: [{k: unique row key, id, b: bytes, ...preview fields}], ordered, at most MAX_ITEMS + 1.
     * $only restricts to these item ids (the recheck right before deletion).
     */
    public function candidates(string $cat, ?array $only = null): array
    {
        if (!isset(self::CATEGORIES[$cat])) throw new InvalidArgumentException('Unknown cleanup category');
        if (!$this->available($cat) || ($only !== null && !$only)) return [];
        $limit = ' LIMIT ' . (self::MAX_ITEMS + 1);
        $ids = static fn(array $only) => array_values(array_map('intval', $only));
        if (in_array($cat, ['revisions', 'autodrafts', 'trash_posts'], true)) {
            $P = $this->table('posts'); $where = []; $params = [];
            if ($cat === 'revisions') {
                $where[] = "r.post_type='revision' AND r.post_date < ?"; $params[] = gmdate('Y-m-d H:i:s', $this->now - 86400 * $this->settings['revisions_days']);
                // Kept: the newest N revisions of every post or page (a revision protected by any rule stays)
                $where[] = "(SELECT COUNT(*) FROM $P n WHERE n.post_parent=r.post_parent AND n.post_type='revision' AND (n.post_date>r.post_date OR (n.post_date=r.post_date AND n.ID>r.ID))) >= " . (int)$this->settings['revisions_keep']; // an integer, inline: a bound string compares as text in SQLite
            } elseif ($cat === 'autodrafts') {
                $where[] = "r.post_status='auto-draft' AND r.post_date < ?"; $params[] = gmdate('Y-m-d H:i:s', $this->now - 86400 * $this->settings['autodraft_days']);
            } else {
                $where[] = "r.post_status='trash' AND r.post_type NOT IN (" . self::in(self::KEEP_TYPES) . ')'; $params = array_merge($params, self::KEEP_TYPES);
            }
            if ($only !== null) { $o = $ids($only); $where[] = 'r.ID IN (' . self::in($o) . ')'; $params = array_merge($params, $o); }
            $out = [];
            foreach ($this->rows('SELECT r.ID AS id, r.post_parent AS p, r.post_type AS ty, r.post_date AS d, SUBSTR(r.post_title,1,80) AS t, ' . self::bytes('posts', 'r') . " AS b FROM $P r WHERE " . implode(' AND ', $where) . ' ORDER BY r.ID' . $limit, $params) as $r)
                $out[] = ['k' => 'posts:' . $r['id'], 'id' => (int)$r['id'], 'b' => (int)$r['b'], 'p' => (int)$r['p'], 'ty' => (string)$r['ty'], 'd' => (string)$r['d'], 't' => (string)$r['t']];
            return $out;
        }
        if (self::CATEGORIES[$cat][0] === 'comments') {
            $C = $this->table('comments'); $where = ["c.comment_type IN ('','comment','pingback','trackback')"]; $params = [];
            $where[] = ['comments_pending' => "c.comment_approved='0'", 'comments_spam' => "c.comment_approved='spam'", 'comments_trash' => "c.comment_approved='trash'",
                'pingbacks' => "c.comment_type='pingback'", 'trackbacks' => "c.comment_type='trackback'"][$cat];
            if ($only !== null) { $o = $ids($only); $where[] = 'c.comment_ID IN (' . self::in($o) . ')'; $params = $o; }
            $out = [];
            foreach ($this->rows('SELECT c.comment_ID AS id, c.comment_post_ID AS p, c.comment_approved AS st, c.comment_type AS ty, c.comment_date AS d, SUBSTR(c.comment_author,1,60) AS t, '
                . self::bytes('comments', 'c') . " AS b FROM $C c WHERE " . implode(' AND ', $where) . ' ORDER BY c.comment_ID' . $limit, $params) as $r)
                $out[] = ['k' => 'comments:' . $r['id'], 'id' => (int)$r['id'], 'b' => (int)$r['b'], 'p' => (int)$r['p'], 'st' => (string)$r['st'], 'ty' => (string)$r['ty'], 'd' => (string)$r['d'], 't' => (string)$r['t']];
            return $out;
        }
        if (str_starts_with($cat, 'orphan_') && $cat !== 'orphan_relationships') {
            $table = substr($cat, 7); [$idc, $objc, $objt, $objid] = self::META[$table];
            $M = $this->table($table); $O = $this->table($objt); $params = [];
            $sql = "SELECT m.$idc AS id, m.$objc AS o, SUBSTR(m.meta_key,1,80) AS mk, " . self::bytes($table, 'm') . " AS b FROM $M m WHERE NOT EXISTS (SELECT 1 FROM $O x WHERE x.$objid=m.$objc)";
            if ($only !== null) { $o = $ids($only); $sql .= " AND m.$idc IN (" . self::in($o) . ')'; $params = $o; }
            $out = [];
            foreach ($this->rows($sql . " ORDER BY m.$idc" . $limit, $params) as $r) $out[] = ['k' => $table . ':' . $r['id'], 'id' => (int)$r['id'], 'b' => (int)$r['b'], 'miss' => (int)$r['o'], 'mk' => (string)$r['mk']];
            return $out;
        }
        if ($cat === 'orphan_relationships') return $this->orphanRelationships($only);
        if ($cat === 'expired_transients') return $this->expiredTransients($only);
        if (str_starts_with($cat, 'dup_')) return $this->duplicates(substr($cat, 4), $only);
        // oembed: post-bound oEmbed cache metadata (_oembed_<hash> and _oembed_time_<hash>)
        $M = $this->table('postmeta'); $params = ['!_oembed!_%'];
        $sql = 'SELECT m.meta_id AS id, m.post_id AS o, SUBSTR(m.meta_key,1,80) AS mk, ' . self::bytes('postmeta', 'm') . " AS b FROM $M m WHERE m.meta_key LIKE ? ESCAPE '!' AND m.post_id > 0";
        if ($only !== null) { $o = $ids($only); $sql .= ' AND m.meta_id IN (' . self::in($o) . ')'; $params = array_merge($params, $o); }
        $out = [];
        foreach ($this->rows($sql . ' ORDER BY m.post_id, m.meta_id' . $limit, $params) as $r) $out[] = ['k' => 'postmeta:' . $r['id'], 'id' => (int)$r['id'], 'b' => (int)$r['b'], 'o' => (int)$r['o'], 'mk' => (string)$r['mk']];
        return $out;
    }

    private function orphanRelationships(?array $only): array
    {
        $R = $this->table('term_relationships'); $T = $this->table('term_taxonomy'); $P = $this->table('posts');
        $filter = ''; $params = [];
        if ($only !== null) {
            $parts = [];
            foreach ($only as $id) { if (!preg_match('/^(\d+):(\d+)$/', (string)$id, $m)) continue; $parts[] = '(r.object_id=? AND r.term_taxonomy_id=?)'; $params[] = (int)$m[1]; $params[] = (int)$m[2]; }
            if (!$parts) return [];
            $filter = ' AND (' . implode(' OR ', $parts) . ')';
        }
        $b = self::bytes('term_relationships', 'r'); $out = []; $limit = ' LIMIT ' . (self::MAX_ITEMS + 1);
        // The term (term_taxonomy_id) no longer exists
        foreach ($this->rows("SELECT r.object_id AS o, r.term_taxonomy_id AS tt, $b AS b FROM $R r WHERE NOT EXISTS (SELECT 1 FROM $T x WHERE x.term_taxonomy_id=r.term_taxonomy_id)$filter ORDER BY r.object_id, r.term_taxonomy_id$limit", $params) as $r)
            $out[$r['o'] . ':' . $r['tt']] = ['k' => 'term_relationships:' . $r['o'] . ':' . $r['tt'], 'id' => $r['o'] . ':' . $r['tt'], 'b' => (int)$r['b'], 'o' => (int)$r['o'], 'tt' => (int)$r['tt'], 'why' => 'term', 'tx' => ''];
        // The object no longer exists, only for taxonomies whose objects are certainly posts (or links)
        $sets = [[self::POST_TAXONOMIES, $P]];
        if ($this->has('links')) $sets[] = [['link_category'], $this->table('links')];
        foreach ($sets as [$tax, $objects]) {
            $idc = str_ends_with($objects, 'links`') ? 'link_id' : 'ID';
            foreach ($this->rows("SELECT r.object_id AS o, r.term_taxonomy_id AS tt, x.taxonomy AS tx, $b AS b FROM $R r JOIN $T x ON x.term_taxonomy_id=r.term_taxonomy_id WHERE x.taxonomy IN (" . self::in($tax) . ") AND NOT EXISTS (SELECT 1 FROM $objects p WHERE p.$idc=r.object_id)$filter ORDER BY r.object_id, r.term_taxonomy_id$limit", array_merge($tax, $params)) as $r)
                $out[$r['o'] . ':' . $r['tt']] ??= ['k' => 'term_relationships:' . $r['o'] . ':' . $r['tt'], 'id' => $r['o'] . ':' . $r['tt'], 'b' => (int)$r['b'], 'o' => (int)$r['o'], 'tt' => (int)$r['tt'], 'why' => 'object', 'tx' => (string)$r['tx']];
        }
        return array_slice(array_values($out), 0, self::MAX_ITEMS + 1);
    }

    /** Expired transients: the stored timeout has passed. Site transients in options, network transients in sitemeta (main site). */
    private function expiredTransients(?array $only): array
    {
        $out = [];
        $scopes = [['options', 'option_id', 'option_name', 'option_value', '!_transient!_timeout!_%', '_transient_timeout_', '_transient_', 'blog'],
            ['options', 'option_id', 'option_name', 'option_value', '!_site!_transient!_timeout!_%', '_site_transient_timeout_', '_site_transient_', 'site']];
        if ($this->has('sitemeta')) $scopes[] = ['sitemeta', 'meta_id', 'meta_key', 'meta_value', '!_site!_transient!_timeout!_%', '_site_transient_timeout_', '_site_transient_', 'network'];
        foreach ($scopes as [$table, $idc, $namec, $valc, $like, $timeoutPrefix, $valuePrefix, $scope]) {
            $T = $this->table($table); $params = [$like]; $sql = "SELECT t.$idc AS id, t.$namec AS n, t.$valc AS v, " . self::bytes($table, 't') . " AS b FROM $T t WHERE t.$namec LIKE ? ESCAPE '!'";
            if ($only !== null) {
                $o = array_values(array_filter(array_map(static fn($id) => preg_match('/^' . $table . ':(\d+)$/', (string)$id, $m) ? (int)$m[1] : null, $only)));
                if (!$o) continue; $sql .= " AND t.$idc IN (" . self::in($o) . ')'; $params = array_merge($params, $o);
            }
            $found = [];
            foreach ($this->rows($sql . " ORDER BY t.$idc", $params) as $r) {
                $v = trim((string)$r['v']);
                if (!preg_match('/^\d{1,12}$/', $v) || (int)$v >= $this->now) continue; // not expired (or not a timestamp)
                $name = substr((string)$r['n'], strlen($timeoutPrefix));
                $found[$valuePrefix . $name] = ['k' => $table . ':' . $r['id'], 'id' => $table . ':' . $r['id'], 'b' => (int)$r['b'], 'n' => $name, 'sc' => $scope, 'exp' => (int)$v];
                if (count($out) + count($found) > self::MAX_ITEMS) break;
            }
            foreach (array_chunk(array_keys($found), 500) as $names)
                foreach ($this->rows("SELECT v.$namec AS n, " . self::bytes($table, 'v') . " AS b FROM $T v WHERE v.$namec IN (" . self::in($names) . ')', $names) as $r)
                    if (isset($found[$r['n']])) $found[$r['n']]['b'] += (int)$r['b'];
            $out = array_merge($out, array_values($found));
        }
        return array_slice($out, 0, self::MAX_ITEMS + 1);
    }

    /**
     * Duplicate metadata: the same object, meta key and value, byte for byte. The row with the lowest ID is kept.
     * The length is a pre-filter in SQL; PHP groups on the exact key and compares the values exactly.
     */
    private function duplicates(string $table, ?array $only): array
    {
        [$idc, $objc] = self::META[$table]; $M = $this->table($table); $params = []; $scope = '';
        if ($only !== null) { $o = array_values(array_map('intval', $only)); $scope = " WHERE m.$objc IN (SELECT s.$objc FROM $M s WHERE s.$idc IN (" . self::in($o) . '))'; $params = $o; }
        $groups = $this->rows("SELECT m.$objc AS o FROM $M m$scope GROUP BY m.$objc, m.meta_key, LENGTH(m.meta_value) HAVING COUNT(*) > 1", $params);
        $objects = array_values(array_unique(array_map(static fn($g) => (int)$g['o'], $groups))); sort($objects);
        $out = []; $wanted = $only !== null ? array_flip(array_map('intval', $only)) : null;
        foreach (array_chunk($objects, 200) as $chunk) {
            $rows = $this->rows("SELECT m.$idc AS id, m.$objc AS o, m.meta_key AS mk, m.meta_value AS v, " . self::bytes($table, 'm') . " AS b FROM $M m WHERE m.$objc IN (" . self::in($chunk) . ") ORDER BY m.$idc", $chunk);
            $kept = [];
            foreach ($rows as $r) {
                $v = (string)$r['v']; $g = $r['o'] . "\0" . $r['mk'] . "\0" . strlen($v) . "\0" . sha1($v);
                if (!isset($kept[$g])) { $kept[$g] = [(int)$r['id'], $v]; continue; }
                if ($kept[$g][1] !== $v) continue; // same hash, different bytes: not a duplicate
                if ($wanted !== null && !isset($wanted[(int)$r['id']])) continue;
                $out[] = ['k' => $table . ':' . $r['id'], 'id' => (int)$r['id'], 'b' => (int)$r['b'], 'keep' => $kept[$g][0], 'o' => (int)$r['o'], 'mk' => mb_substr((string)$r['mk'], 0, 80)];
                if (count($out) > self::MAX_ITEMS) break 2;
            }
        }
        return $out;
    }

    /** Bytes of all rows in the checked tables; null when a table could not be measured */
    public function tableBytes(): array
    {
        $tables = []; $complete = true;
        foreach (array_unique(array_merge(array_column(self::CATEGORIES, 0), ['sitemeta'])) as $t) {
            if (!$this->has($t)) continue;
            try { $tables[$t] = (int)($this->rows('SELECT SUM(' . self::bytes($t, 'x') . ') AS b FROM ' . $this->table($t) . ' x')[0]['b'] ?? 0); }
            catch (Throwable $e) { $complete = false; }
        }
        return ['tables' => $tables, 'total' => $complete ? array_sum($tables) : null];
    }

    /**
     * Analysis of all categories. Returns [summary, lists]: the summary is for the page (counts, bytes, samples and
     * overlap "atoms" so the page can add up any selection without counting a row twice); lists hold the candidates.
     */
    public function analyse(?callable $progress = null): array
    {
        $started = microtime(true); $lists = []; $summary = ['settings' => $this->settings, 'ts' => $this->now, 'categories' => []];
        $i = 0; $n = count(self::CATEGORIES);
        foreach (self::CATEGORIES as $cat => [$table, $default]) {
            if ($progress) $progress($cat, $i, $n);
            $entry = ['available' => $this->available($cat), 'default' => $default, 'count' => 0, 'bytes' => 0, 'limited' => false, 'samples' => []];
            try {
                $items = $entry['available'] ? $this->candidates($cat) : [];
                if (count($items) > self::MAX_ITEMS) { $items = array_slice($items, 0, self::MAX_ITEMS); $entry['limited'] = true; }
                $lists[$cat] = $items; $entry['count'] = count($items); $entry['bytes'] = array_sum(array_column($items, 'b'));
                $entry['samples'] = array_slice($items, 0, 8);
                if ($cat === 'trash_posts') { $types = []; foreach ($items as $it) $types[$it['ty']] = ($types[$it['ty']] ?? 0) + 1; arsort($types); $entry['types'] = $types; }
            } catch (Throwable $e) { $entry['error'] = 'This category could not be checked'; $entry['available'] = false; $lists[$cat] = []; }
            $summary['categories'][$cat] = $entry; $i++;
        }
        if ($progress) $progress('size', $n, $n);
        $size = $this->tableBytes(); $summary['tables'] = $size['tables']; $summary['denominator'] = $size['total'];
        // Atoms: every candidate row once, with the categories that contain it
        $rows = [];
        foreach ($lists as $cat => $items) foreach ($items as $it) { $rows[$it['k']]['c'][] = $cat; $rows[$it['k']]['b'] = $it['b']; }
        $atoms = [];
        foreach ($rows as $r) { $key = implode('+', $r['c']); $atoms[$key] ??= ['cats' => $r['c'], 'count' => 0, 'bytes' => 0]; $atoms[$key]['count']++; $atoms[$key]['bytes'] += $r['b']; }
        $summary['atoms'] = array_values($atoms);
        $summary['token'] = hash('sha256', json_encode([$this->settings, array_map(static fn($l) => array_column($l, 'k'), $lists)]));
        $summary['secs'] = round(microtime(true) - $started, 2);
        return [$summary, $lists];
    }

    /** The confirmed selection: every row once, attributed to the first selected category that contains it */
    public static function confirm(array $lists, array $cats): array
    {
        $seen = []; $items = []; $counts = [];
        foreach (array_keys(self::CATEGORIES) as $cat) {
            if (!in_array($cat, $cats, true)) continue;
            $counts[$cat] = ['candidates' => 0, 'bytes' => 0];
            foreach ($lists[$cat] ?? [] as $it) {
                if (isset($seen[$it['k']])) continue; $seen[$it['k']] = true;
                $items[] = ['c' => $cat] + $it; $counts[$cat]['candidates']++; $counts[$cat]['bytes'] += (int)$it['b'];
            }
        }
        return [$items, $counts];
    }

    /**
     * WordPress side (inside WP-CLI): delete one rechecked item with WordPress's own functions.
     * Returns [bool deleted, string reason, int linked rows removed (null when unknown)].
     */
    public static function wpDelete(string $cat, array $it): array
    {
        global $wpdb;
        $count = static fn(string $sql, ...$a) => (int)$wpdb->get_var($wpdb->prepare($sql, ...$a));
        switch (self::CATEGORIES[$cat][0]) {
            case 'posts':
                $id = (int)$it['id'];
                $linked = static fn() => $count("SELECT (SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id=%d)+(SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_post_ID=%d)+(SELECT COUNT(*) FROM {$wpdb->term_relationships} WHERE object_id=%d)", $id, $id, $id);
                $before = $linked();
                $ok = $cat === 'revisions' ? wp_delete_post_revision($id) : wp_delete_post($id, true);
                if (!$ok || is_wp_error($ok) || $count("SELECT COUNT(*) FROM {$wpdb->posts} WHERE ID=%d", $id)) return [false, 'WordPress refused the deletion', null];
                return [true, '', max(0, $before - $linked())];
            case 'comments':
                $id = (int)$it['id']; $before = $count("SELECT COUNT(*) FROM {$wpdb->commentmeta} WHERE comment_id=%d", $id);
                if (!wp_delete_comment($id, true) || $count("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_ID=%d", $id)) return [false, 'WordPress refused the deletion', null];
                return [true, '', max(0, $before - $count("SELECT COUNT(*) FROM {$wpdb->commentmeta} WHERE comment_id=%d", $id))];
            case 'postmeta': case 'commentmeta': case 'usermeta': case 'termmeta':
                $type = substr(self::CATEGORIES[$cat][0], 0, -4);
                if ($cat === 'oembed' && isset($GLOBALS['wp_embed']) && !empty($it['whole_post'])) { $GLOBALS['wp_embed']->delete_oembed_caches((int)$it['o']); return [true, '', 0]; }
                if (!delete_metadata_by_mid($type, (int)$it['id'])) return [false, 'WordPress refused the deletion', null];
                return [true, '', 0];
            case 'term_relationships':
                $n = $wpdb->delete($wpdb->term_relationships, ['object_id' => (int)$it['o'], 'term_taxonomy_id' => (int)$it['tt']], ['%d', '%d']);
                if (!$n) return [false, 'The relationship could not be deleted', null];
                clean_object_term_cache((int)$it['o'], (string)($it['tx'] ?? '') ?: 'category');
                if ($it['why'] === 'object' && !empty($it['tx']) && taxonomy_exists($it['tx'])) wp_update_term_count_now([(int)$it['tt']], $it['tx']);
                return [true, '', 0];
            case 'options':
                // Right before deleting: the stored timeout must still have passed (a renewed transient stays)
                $name = (string)$it['n'];
                if ($it['sc'] === 'network') {
                    $t = $wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$wpdb->sitemeta} WHERE meta_key=%s", '_site_transient_timeout_' . $name));
                    if ($t === null || (int)$t >= time()) return [false, 'skip:Renewed or already removed', null];
                    if (!is_multisite() || !is_main_site()) return [false, 'skip:Network transients are cleaned on the main site', null];
                    return delete_site_transient($name) ? [true, '', null] : [false, 'WordPress refused the deletion', null];
                }
                $timeout = ($it['sc'] === 'site' ? '_site_transient_timeout_' : '_transient_timeout_') . $name;
                $t = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", $timeout));
                if ($t === null || (int)$t >= time()) return [false, 'skip:Renewed or already removed', null];
                if ($it['sc'] === 'blog') $ok = delete_transient($name);
                elseif (!is_multisite()) $ok = delete_site_transient($name);
                else { $ok = delete_option($timeout); delete_option('_site_transient_' . $name); }
                return $ok ? [true, '', null] : [false, 'WordPress refused the deletion', null];
        }
        return [false, 'Unknown cleanup category', null];
    }
}
