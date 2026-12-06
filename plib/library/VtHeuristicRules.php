<?php
/**
 * Heuristic Malware Detection (Stingy File scanner): the YARA rules StingyScan knows, the sensitivity profiles,
 * the settings and how matched rules become one finding per file. Pure logic, used by the root helper and the panel.
 *
 * YARA always evaluates the complete rule set, so rules that depend on other rules (HiddenInAFile uses
 * PasswordProtection, ObfuscatedPhp, DodgyPhp and DangerousPhp; SuspiciousEncoding uses private rules) keep
 * working when those rules are switched off here: switching a rule off only hides its matches.
 * Confidence is a ranking for review, not a calibrated probability.
 */
final class VtHeuristicRules
{
    public const LEVELS = ['conservative', 'balanced', 'aggressive'];
    public const MAX_MB = [1, 2, 5];          // the upstream rule set itself ignores files of 5 MB and larger
    public const TIMEOUTS = [5, 10, 30, 60];   // seconds per file
    public const CONFIDENCE_RANK = ['low' => 1, 'medium' => 2, 'high' => 3];

    /** rule => [category label, confidence, lowest profile, description, depends on] */
    public const RULES = [
        'PasswordProtection' => ['Password-protected backdoor', 'high', 'conservative', 'Compares an MD5 or SHA-1 hash of request data with a fixed value: the typical password check of a backdoor.', []],
        'HiddenInAFile' => ['Hidden PHP payload', 'high', 'conservative', 'Starts like a GIF, PNG or JPEG image but contains suspicious PHP code.', ['PasswordProtection', 'ObfuscatedPhp', 'DodgyPhp', 'DangerousPhp']],
        'CloudFlareBypass' => ['Known webshell characteristic', 'medium', 'conservative', 'Contains the fields of a Cloudflare challenge solver, used by attack tools to get past Cloudflare.', []],
        'ObfuscatedPhp' => ['Obfuscated PHP', 'medium', 'balanced', 'Code execution hidden by obfuscation: eval or system behind comments or concatenation, variable functions or long chr() chains.', []],
        'DodgyPhp' => ['Suspicious function combination', 'medium', 'balanced', 'Executes request data or decoded data, bypasses PHP restrictions or changes how PHP handles files.', []],
        'SuspiciousEncoding' => ['Suspicious encoding', 'medium', 'balanced', 'Contains names such as eval, exec or base64_decode in base64, hexadecimal or reversed form.', []],
        'NonPrintableChars' => ['Obfuscated PHP', 'medium', 'balanced', 'Binary bytes right after PHP keywords: often encrypted or packed code.', []],
        'DangerousPhp' => ['Dangerous functions', 'low', 'aggressive', 'Uses five or more functions that run commands, open sockets or inspect the server. Common in admin tools too.', []],
        'DodgyStrings' => ['Suspicious strings', 'low', 'aggressive', 'Names sensitive system files, shell commands or hacking terms.', []],
        'Websites' => ['Hacking-related website reference', 'low', 'aggressive', 'Mentions a website associated with exploits, hash cracking or PHP obfuscation.', []],
    ];
    /** Rules that only help other rules; never reported on their own */
    public const PRIVATE_RULES = ['IsPhp', 'IsWhitelisted', 'IRC', 'b64', 'hex', 'Hpack', 'strrev', 'Magento', 'Roundcube', 'Concrete5', 'Dotclear', 'Owncloud', 'Misc', 'Symfony', 'Wordpress', 'Prestashop', 'Magento1Ce', 'Magento2', 'Drupal', 'Phpmyadmin', 'Custom'];
    public const SENTINEL = 'StingyScanSentinel';

    public const DEFAULTS = [
        'heur_enabled' => false,
        'heur_sensitivity' => 'conservative', // conservative | balanced | aggressive | custom; Conservative by default: plugin and theme code often uses the patterns Balanced looks for
        'heur_rules' => [],                 // custom profile: rule => bool
        'heur_hidden_php' => true,          // also files without a PHP extension whose content has a PHP open tag
        'heur_checksum_whitelist' => true,  // PHP Malware Finder's known-safe file checksums
        'heur_respect_exclusions' => true,  // the scanner's ignore list
        'heur_max_mb' => 5,
        'heur_timeout' => 10,
        'heur_auto_remediation' => 'off',   // heuristic findings are never remediated automatically
    ];

    public static function names(): array { return array_keys(self::RULES); }

    /** Description of an unknown (custom) rule */
    public static function info(string $rule): array
    {
        $r = self::RULES[$rule] ?? ['Custom', 'medium', 'balanced', 'A StingyScan rule matched.', []];
        return ['rule' => $rule, 'category' => $r[0], 'confidence' => $r[1], 'level' => $r[2], 'description' => $r[3], 'depends' => $r[4]];
    }

    /** Rules a profile enables: rule => bool */
    public static function preset(string $level): array
    {
        $rank = array_flip(self::LEVELS); $want = $rank[$level] ?? 1; $out = [];
        foreach (self::RULES as $rule => $r) $out[$rule] = $rank[$r[2]] <= $want;
        return $out;
    }

    /** Clean settings from whatever is stored */
    public static function settings(array $raw): array
    {
        $s = [];
        foreach (self::DEFAULTS as $k => $d) $s[$k] = array_key_exists($k, $raw) ? $raw[$k] : $d;
        $s['heur_enabled'] = filter_var($s['heur_enabled'], FILTER_VALIDATE_BOOLEAN);
        foreach (['heur_hidden_php', 'heur_checksum_whitelist', 'heur_respect_exclusions'] as $k) $s[$k] = filter_var($s[$k], FILTER_VALIDATE_BOOLEAN);
        $s['heur_sensitivity'] = in_array($s['heur_sensitivity'], array_merge(self::LEVELS, ['custom']), true) ? $s['heur_sensitivity'] : 'conservative';
        $s['heur_max_mb'] = in_array((int)$s['heur_max_mb'], self::MAX_MB, true) ? (int)$s['heur_max_mb'] : 5;
        $s['heur_timeout'] = in_array((int)$s['heur_timeout'], self::TIMEOUTS, true) ? (int)$s['heur_timeout'] : 10;
        $s['heur_auto_remediation'] = 'off';
        $rules = [];
        foreach (self::RULES as $rule => $r) if (is_array($s['heur_rules']) && array_key_exists($rule, $s['heur_rules'])) $rules[$rule] = filter_var($s['heur_rules'][$rule], FILTER_VALIDATE_BOOLEAN);
        $s['heur_rules'] = $rules;
        return $s;
    }

    /** Settings from a form: individual rule choices that differ from the chosen profile make it a Custom profile */
    public static function fromInput(array $in, array $current): array
    {
        $s = self::settings($in + $current);
        if (isset($in['heur_rules']) && is_array($in['heur_rules'])) {
            // Individual rule switches on top of what is active now
            $chosen = array_merge(self::enabled(self::settings($current)), self::settings(['heur_rules' => $in['heur_rules']])['heur_rules']);
            $s['heur_sensitivity'] = 'custom'; $s['heur_rules'] = $chosen;
            foreach (self::LEVELS as $level) if ($chosen == self::preset($level)) { $s['heur_sensitivity'] = $level; $s['heur_rules'] = []; }
        } elseif ($s['heur_sensitivity'] !== 'custom') $s['heur_rules'] = []; // choosing a profile resets individual choices
        else $s['heur_rules'] = self::enabled(self::settings($current));
        return $s;
    }

    /** The rules that count: rule => bool */
    public static function enabled(array $settings): array
    {
        $s = self::settings($settings);
        if ($s['heur_sensitivity'] !== 'custom') return self::preset($s['heur_sensitivity']);
        return array_merge(self::preset('balanced'), $s['heur_rules']);
    }

    /**
     * One file's matched rules (all rules YARA reported) => what is shown: the enabled rules only, the file's
     * confidence (highest rule; several independent rules raise it one step) and a sort score.
     */
    public static function classify(array $matched, array $enabled): ?array
    {
        $rules = [];
        foreach ($matched as $rule) {
            $rule = (string)$rule;
            if ($rule === '' || in_array($rule, self::PRIVATE_RULES, true) || $rule === self::SENTINEL) continue;
            if (isset(self::RULES[$rule]) ? empty($enabled[$rule]) : false) continue;
            $rules[$rule] = true;
        }
        if (!$rules) return null;
        $best = 0; $score = 0;
        foreach (array_keys($rules) as $rule) { $c = self::CONFIDENCE_RANK[self::info($rule)['confidence']]; $best = max($best, $c); $score += $c; }
        $n = count($rules);
        if (($best === 2 && $n >= 3) || ($best === 1 && $n >= 3)) $best++;
        $confidence = array_search(min(3, $best), self::CONFIDENCE_RANK, true);
        return ['rules' => array_keys($rules), 'confidence' => $confidence, 'score' => $best * 100 + $score];
    }

    /** Category of a file: of its strongest rule */
    public static function category(array $rules): string
    {
        $best = ''; $rank = -1;
        foreach ($rules as $rule) { $i = self::info($rule); $r = self::CONFIDENCE_RANK[$i['confidence']]; if ($r > $rank) { $rank = $r; $best = $i['category']; } }
        return $best;
    }
}
