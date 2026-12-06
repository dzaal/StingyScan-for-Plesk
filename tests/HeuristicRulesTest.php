<?php
/** Heuristic Malware Detection settings: defaults, profiles, custom profile, dependencies, confidence. */
require __DIR__ . '/../plib/library/VtHeuristicRules.php';
function ok($v, $why) { if (!$v) { fwrite(STDERR, "FAIL: $why\n"); exit(1); } }
$d = VtHeuristicRules::settings([]);
ok($d['heur_enabled'] === false && $d['heur_sensitivity'] === 'conservative' && $d['heur_hidden_php'] && $d['heur_checksum_whitelist'] && $d['heur_respect_exclusions'], 'Defaults');
ok($d['heur_max_mb'] === 5 && $d['heur_timeout'] === 10 && $d['heur_auto_remediation'] === 'off', 'Default limits, remediation off');
ok(VtHeuristicRules::settings(['heur_max_mb' => 50, 'heur_timeout' => 999, 'heur_auto_remediation' => 'delete', 'heur_sensitivity' => 'x'])['heur_max_mb'] === 5, 'Size limit never above the 5 MB of the upstream rules');
ok(VtHeuristicRules::settings(['heur_auto_remediation' => 'delete'])['heur_auto_remediation'] === 'off', 'Automatic remediation cannot be switched on');
$on = fn($level) => array_keys(array_filter(VtHeuristicRules::preset($level)));
ok($on('conservative') === ['PasswordProtection', 'HiddenInAFile', 'CloudFlareBypass'], 'Conservative profile');
ok(count($on('balanced')) === 7 && in_array('ObfuscatedPhp', $on('balanced'), true) && !in_array('DangerousPhp', $on('balanced'), true), 'Balanced profile');
ok(count($on('aggressive')) === 10, 'Aggressive: all ten categories');
ok(array_keys(VtHeuristicRules::RULES) === ['PasswordProtection', 'HiddenInAFile', 'CloudFlareBypass', 'ObfuscatedPhp', 'DodgyPhp', 'SuspiciousEncoding', 'NonPrintableChars', 'DangerousPhp', 'DodgyStrings', 'Websites'], 'All upstream categories described');
// Individual rule switches: a Custom profile; back to a preset when they match one
$c = VtHeuristicRules::fromInput(['heur_rules' => ['DangerousPhp' => true]], ['heur_sensitivity' => 'balanced'] + $d);
ok($c['heur_sensitivity'] === 'custom' && VtHeuristicRules::enabled($c)['DangerousPhp'] && VtHeuristicRules::enabled($c)['ObfuscatedPhp'], 'Rule switch makes a Custom profile');
$c2 = VtHeuristicRules::fromInput(['heur_rules' => ['DodgyStrings' => true, 'Websites' => true]], $c);
ok($c2['heur_sensitivity'] === 'aggressive' && $c2['heur_rules'] === [], 'Matching a preset again selects it');
$c3 = VtHeuristicRules::fromInput(['heur_sensitivity' => 'conservative'], $c);
ok($c3['heur_sensitivity'] === 'conservative' && $c3['heur_rules'] === [], 'Choosing a profile resets individual choices');
$c4 = VtHeuristicRules::fromInput(['heur_enabled' => 'true'], $c);
ok($c4['heur_sensitivity'] === 'custom' && VtHeuristicRules::enabled($c4)['DangerousPhp'], 'Other changes keep the Custom profile');
// Dependencies: HiddenInAFile still reported with its helper rules switched off (YARA evaluates them anyway)
$e = VtHeuristicRules::fromInput(['heur_rules' => ['ObfuscatedPhp' => false, 'DodgyPhp' => false]], $d);
$x = VtHeuristicRules::classify(['HiddenInAFile', 'ObfuscatedPhp'], VtHeuristicRules::enabled($e));
ok($x['rules'] === ['HiddenInAFile'] && $x['confidence'] === 'high', 'Dependent rule kept when its helpers are hidden');
ok(VtHeuristicRules::info('HiddenInAFile')['depends'] === ['PasswordProtection', 'ObfuscatedPhp', 'DodgyPhp', 'DangerousPhp'], 'Dependencies documented');
// Confidence
$all = VtHeuristicRules::preset('aggressive');
ok(VtHeuristicRules::classify(['DangerousPhp'], $all)['confidence'] === 'low', 'Weak indicator: low');
ok(VtHeuristicRules::classify(['DangerousPhp', 'DodgyStrings', 'Websites'], $all)['confidence'] === 'medium', 'Several weak indicators: medium');
ok(VtHeuristicRules::classify(['ObfuscatedPhp', 'DodgyPhp', 'SuspiciousEncoding'], $all)['confidence'] === 'high', 'Several medium indicators: high');
ok(VtHeuristicRules::classify(['IsPhp', 'b64', 'StingyScanSentinel'], $all) === null, 'Private rules never reported');
ok(VtHeuristicRules::classify(['DangerousPhp'], VtHeuristicRules::preset('balanced')) === null, 'Disabled rule hidden');
ok(VtHeuristicRules::classify(['MyOwnRule'], VtHeuristicRules::preset('balanced'))['confidence'] === 'medium', 'Custom StingyScan rule: medium');
echo "Heuristic settings: defaults, profiles, custom profile, dependencies and confidence passed\n";
