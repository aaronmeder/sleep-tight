<?php
declare(strict_types=1);

// Activities get their own log, one row per calendar day and activity, so they can be logged without a night.
// What 004 stored with the nights moves over: a night's "day/evening before" is the previous calendar day.
return function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE activity_log (
        date       TEXT    NOT NULL,              -- YYYY-MM-DD, the day it happened
        activity   TEXT    NOT NULL,              -- activity id
        n          INTEGER NOT NULL,              -- times that day; 0 = cleared (kept so the removal syncs)
        parts      TEXT    NOT NULL DEFAULT '[]', -- JSON: day/evening ticks from the sleep screen, included in n
        updated_at INTEGER NOT NULL,
        PRIMARY KEY (date, activity)
    )");

    $ins = $pdo->prepare('INSERT OR IGNORE INTO activity_log (date, activity, n, parts, updated_at) VALUES (?, ?, ?, ?, ?)');
    $rows = $pdo->query("SELECT date, activities, updated_at FROM entries WHERE deleted = 0 AND activities != '{}'")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $day = date('Y-m-d', strtotime($r['date'] . ' -1 day'));
        foreach (json_decode($r['activities'], true) ?: [] as $id => $parts) {
            $parts = array_values(array_intersect(['day', 'evening'], (array) $parts));
            if ($parts) $ins->execute([$day, $id, count($parts), json_encode($parts), $r['updated_at']]);
        }
    }
    try {
        $pdo->exec('ALTER TABLE entries DROP COLUMN activities');
    } catch (Throwable $e) {
        // SQLite before 3.35 cannot drop columns; the unused column is harmless
    }

    // Sex keeps its place on the sleep screen; activities added later choose for themselves.
    $st = $pdo->query("SELECT value FROM settings WHERE key = 'activities'");
    $list = json_decode((string) $st->fetchColumn(), true) ?: [];
    foreach ($list as &$a) $a['sleep'] = $a['sleep'] ?? ($a['id'] === 'sex');
    unset($a);
    $pdo->prepare("UPDATE settings SET value = ? WHERE key = 'activities'")->execute([json_encode($list)]);
};
