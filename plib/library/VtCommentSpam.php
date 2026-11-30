<?php
/** Read-only, bounded review of stored WordPress comments. Heuristics are review signals, not verdicts. */
class VtCommentSpam
{
    public static function inspect(PDO $pdo, string $db, string $prefix): array
    {
        // Identifiers originate in getWpInstall, but still reject unexpected characters.
        if (!preg_match('/^[a-zA-Z0-9_$.-]+$/', $db) || !preg_match('/^[a-zA-Z0-9_]+$/', $prefix)) {
            throw new RuntimeException('Invalid WordPress database identifier');
        }
        $table = "`$db`.`{$prefix}comments`";
        $since = gmdate('Y-m-d H:i:s', time()-86400);
        $until = gmdate('Y-m-d H:i:s');
        $q = $pdo->prepare("SELECT COUNT(*) AS total FROM $table WHERE comment_type IN ('','comment') AND comment_approved='spam' AND comment_date_gmt BETWEEN ? AND ?");
        $q->execute([$since,$until]);
        $marked = (int)$q->fetchColumn();
        $q = $pdo->prepare("SELECT comment_ID, comment_date_gmt, SUBSTR(comment_content,1,8192) AS content FROM $table WHERE comment_type IN ('','comment') AND comment_approved NOT IN ('spam','trash') AND comment_date_gmt BETWEEN ? AND ? ORDER BY comment_date_gmt DESC, comment_ID DESC LIMIT 501");
        $q->execute([$since,$until]);
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        $limited = count($rows)>500;
        $rows = array_slice($rows,0,500);
        $findings=[];
        foreach ($rows as $row) {
            $text=(string)$row['content'];
            $links=preg_match_all('~https?://|\[url[=\]]~i',$text);
            $reasons=[];
            if ($links>=3) $reasons[]='Many links ('.$links.')';
            if (preg_match('~(?:display\s*:\s*none|visibility\s*:\s*hidden|<script\b|<iframe\b)~i',$text)) $reasons[]='Hidden or active HTML';
            if ($links && preg_match('~\b(?:buy now|payday loan|online casino|free money|viagra|crypto giveaway)\b~i',$text)) $reasons[]='Promotional wording with a link';
            if ($reasons) $findings[]=['id'=>(int)$row['comment_ID'],'date'=>$row['comment_date_gmt'],'reasons'=>$reasons,'excerpt'=>mb_substr(trim(strip_tags($text)),0,180)];
        }
        // Latest stored comments, including moderation states, for the collapsed comments list.
        $q=$pdo->prepare("SELECT comment_ID, comment_date_gmt, comment_approved, SUBSTR(comment_author,1,80) AS author, SUBSTR(comment_content,1,8192) AS content FROM $table WHERE comment_type IN ('','comment') AND comment_date_gmt BETWEEN ? AND ? ORDER BY comment_date_gmt DESC, comment_ID DESC LIMIT 10");
        $q->execute([$since,$until]);
        $recent=[];
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $recent[]=['id'=>(int)$row['comment_ID'],'date'=>$row['comment_date_gmt'],'author'=>$row['author'],
                'status'=>$row['comment_approved'],'excerpt'=>mb_substr(trim(strip_tags((string)$row['content'])),0,300)];
        }
        return ['marked_spam_24h'=>$marked,'checked'=>count($rows),'limited'=>$limited,'suspected'=>count($findings),'findings'=>array_slice($findings,0,20),'recent_comments'=>$recent];
    }
}
