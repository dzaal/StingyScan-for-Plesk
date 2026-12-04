<?php
/** Read-only spam totals and bounded recent-comment list. Content detection lives in VtDbScan. */
class VtCommentSpam
{
    public static function inspect(PDO $pdo, string $db, string $prefix,int $period=86400): array
    {
        // Identifiers originate in getWpInstall, but still reject unexpected characters.
        if (!preg_match('/^[a-zA-Z0-9_$.-]+$/', $db) || !preg_match('/^[a-zA-Z0-9_]+$/', $prefix)) {
            throw new RuntimeException('Invalid WordPress database identifier');
        }
        $table = "`$db`.`{$prefix}comments`";
        $since = gmdate('Y-m-d H:i:s', time()-$period);
        $until = gmdate('Y-m-d H:i:s');
        $q=$pdo->prepare("SELECT COUNT(*) AS total,COALESCE(SUM(comment_date_gmt BETWEEN ? AND ?),0) AS recent FROM $table WHERE comment_type IN ('','comment') AND comment_approved='spam'");
        $q->execute([$since,$until]);$counts=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        // Latest stored comments, including moderation states, for the collapsed comments list.
        $q=$pdo->prepare("SELECT comment_ID, comment_date_gmt, comment_approved, SUBSTR(comment_author,1,80) AS author, SUBSTR(comment_content,1,8192) AS content FROM $table WHERE comment_type IN ('','comment') AND comment_date_gmt BETWEEN ? AND ? ORDER BY comment_date_gmt DESC, comment_ID DESC LIMIT 10");
        $q->execute([$since,$until]);
        $recent=[];
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $recent[]=['id'=>(int)$row['comment_ID'],'date'=>$row['comment_date_gmt'],'author'=>$row['author'],
                'status'=>$row['comment_approved'],'excerpt'=>mb_substr(trim(strip_tags((string)$row['content'])),0,300)];
        }
        return ['marked_spam_total'=>(int)$counts['total'],'marked_spam_24h'=>(int)$counts['recent'],'recent_comments'=>$recent];
    }
}
