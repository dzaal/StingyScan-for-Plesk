/*
    StingyScan's own YARA rules for Heuristic Malware Detection.

    Kept apart from the upstream PHP Malware Finder rules (../upstream). This file is loaded in its own
    namespace, so the upstream global rule IsPhp (PHP open tag, files under 5 MB) does not apply here:
    add such conditions to each rule yourself. Rule names must not repeat upstream names.

    Describe each rule in plib/library/VtHeuristicRules.php (category, confidence, sensitivity, text);
    unknown rule names are shown as "Custom" with medium confidence from the Balanced profile up.

    No rules yet.
*/
