<?php
/**
 * Folder placeholders ("Silence is golden" index.php and the like): recognised by their characteristics, not by
 * their wording. A file is a placeholder when it is small (at most MAX bytes) and PHP's own tokenizer finds no code
 * other than what such files do: nothing at all, stop (exit/die), the ABSPATH/WPINC guard, or a 403/404 status.
 * Comments and whitespace may say anything. Plain text outside PHP is allowed when it holds no HTML tags.
 * Every other function call, variable, include, echo or eval makes it a normal file. Pure logic, no file access.
 */
final class VtPlaceholder
{
    public const MAX = 512;
    private const CALLS = ['defined', 'header', 'http_response_code'];
    private const GUARDS = ['ABSPATH', 'WPINC'];

    public static function is(string $source): bool
    {
        $len = strlen($source);
        if ($len === 0) return true;
        if ($len > self::MAX || strpos($source, "\0") !== false) return false;
        if (!function_exists('token_get_all')) return false;
        try { $tokens = token_get_all($source); } catch (\Throwable $e) { return false; }
        $code = [];
        foreach ($tokens as $t) {
            if (is_array($t)) {
                [$id, $text] = $t;
                if (in_array($id, [T_OPEN_TAG, T_CLOSE_TAG, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) continue;
                if ($id === T_INLINE_HTML) { if (strpos($text, '<') !== false || strpos($text, '>') !== false) return false; continue; }
                if ($id === T_OPEN_TAG_WITH_ECHO) return false;
                $code[] = [$id, $text];
            } else {
                $code[] = [0, $t];
            }
        }
        $call = null; // the function whose arguments we are in
        foreach ($code as $i => [$id, $text]) {
            if ($id === 0) {
                if (!in_array($text, ['(', ')', ';', '!', '{', '}', '.', '[', ']', ','], true)) return false;
                if ($text === ';' || $text === '{' || $text === '}') $call = null;
                continue;
            }
            switch ($id) {
                case T_EXIT: case T_IF: case T_BOOLEAN_OR: case T_LOGICAL_OR: case T_LNUMBER:
                    break;
                case T_STRING:
                    $name = strtolower($text);
                    if (!in_array($name, self::CALLS, true)) return false;
                    if (($code[$i + 1][1] ?? '') !== '(') return false;
                    $call = $name;
                    break;
                case T_CONSTANT_ENCAPSED_STRING:
                    $value = substr($text, 1, -1);
                    if ($call === 'defined' && !in_array($value, self::GUARDS, true)) return false;
                    if ($call === 'header' && !self::statusHeader($value)) return false;
                    if ($call === null && !preg_match('~^[\w\s.,!?\'-]{0,120}$~u', $value)) return false; // exit('message')
                    break;
                case T_VARIABLE:
                    // header($_SERVER['SERVER_PROTOCOL'] . ' 404 Not Found') only
                    if ($call !== 'header' || $text !== '$_SERVER' || ($code[$i + 1][1] ?? '') !== '[' || ($code[$i + 2][1] ?? '') !== "'SERVER_PROTOCOL'" && ($code[$i + 2][1] ?? '') !== '"SERVER_PROTOCOL"') return false;
                    break;
                default:
                    return false;
            }
        }
        return true;
    }

    /** A status line or status header without a redirect target */
    private static function statusHeader(string $v): bool
    {
        $v = trim($v);
        if ($v === 'SERVER_PROTOCOL') return true;
        return (bool)preg_match('~^(?:(?:HTTP/[\d.]+\s+)?(?:403|404|410)\b[\w\s]*|Status:\s*(?:403|404|410)\b[\w\s]*|\s*(?:403|404|410)\b[\w\s]*)$~i', $v);
    }
}
