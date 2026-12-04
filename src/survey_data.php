<?php
/** Battles Family Reunion 2027 - the interest survey.
 *
 *  William, 4 Dec 2026: before committing to a reunion he wants to know whether
 *  there is enough interest, participation and volunteer help. He wrote nine
 *  questions to run as Facebook polls over two weeks. Facebook polls cannot be
 *  added up across posts and nobody can answer one they never saw, so the
 *  questions live here, one page, open to anyone with the link - most of the
 *  family has no account on this site - and the posts all point at it.
 *
 *  The questions and answers below are his, word for word. Change them here
 *  and the form, the results page and the CSV all follow.
 *
 *  Answers carry the names of living relatives, so the results are for admins
 *  only. The public page never shows anyone else's answer. */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function rs_questions() {
    return [
        'q1' => ['Are you interested in attending a Battles Family Reunion in 2027?', false, [
            'Yes, absolutely!', 'Yes, depending on the date and location', 'Possibly, but undecided', 'No, unable to attend']],
        'q2' => ['What month would you prefer?', true, [
            'April', 'May', 'June', 'July', 'August', 'September', 'October']],
        'q3' => ['Would you support a potluck-style reunion, with each family contributing food?', false, [
            'Yes', 'No', 'Yes, but I would prefer to contribute financially']],
        'q4' => ['Would you be interested in serving on the reunion planning committee?', false, [
            'Yes, I would chair a committee', 'Yes, I would serve on a committee', 'I would volunteer on reunion day', 'Not at this time']],
        'q5' => ['Where would you prefer to have the reunion?', false, [
            'East Texas — Tyler and surrounding areas', 'Dallas–Fort Worth area', 'Either location']],
        'q6' => ['Including yourself, how many people in your household would likely attend?', false, [
            '1 person', '2–3 people', '4–5 people', '6 or more people']],
        'q7' => ['What day would work best for you?', false, [
            'Saturday', 'Sunday', 'Either day']],
        'q8' => ['Would you be willing to pay a reasonable reunion registration fee to cover facility rental and activities?', false, [
            'Yes, up to $15 per adult', 'Yes, up to $25 per adult', 'Yes, up to $35 per adult', 'Prefer a household or family rate', 'Unable to contribute financially']],
        'q9' => ['What activities would you like to see at the reunion?', true, [
            'Family history and genealogy', 'Memorial tribute to deceased family members', "Children's games and activities",
            'Music and dancing', 'Family talent show', 'Family games and competitions', 'Family group photographs', 'Prayer and fellowship']],
    ];
}

/** Rough head count for each household answer. "6 or more" counts as 6, so the
 *  total is a floor, and the results page says so. */
function rs_people($answer) {
    $map = ['1 person' => 1, '2–3 people' => 2.5, '4–5 people' => 4.5, '6 or more people' => 6];
    return $map[$answer] ?? 0;
}

function rs_migrate() {
    static $done = false;
    if ($done) return; $done = true;
    $driver = db_driver();
    $AI  = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $ENG = $driver === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    $cols = '';
    foreach (array_keys(rs_questions()) as $k) $cols .= "$k VARCHAR(400) DEFAULT '',\n";
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS reunion_survey (
          id $AI, name VARCHAR(160) NOT NULL, name_key VARCHAR(160) NOT NULL DEFAULT '',
          relation VARCHAR(300) DEFAULT '', contact VARCHAR(190) DEFAULT '',
          $cols comments VARCHAR(2000) DEFAULT '', ip_hash VARCHAR(64) DEFAULT '',
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )$ENG");
        db()->exec("CREATE INDEX idx_rs_name ON reunion_survey(name_key)");
    } catch (\Throwable $e) { /* the index exists on every run after the first */ }
}

/** "  mary   ann  BATTLES " and "Mary Ann Battles" are the same person. */
function rs_name_key($name) {
    return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)));
}

function rs_ip_hash() {
    return hash('sha256', 'rs|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
}

/** Keeps only answers that are on the list - a forged form cannot put new
 *  options into the results. Returns [answers, missing question keys]. */
function rs_clean_answers($post) {
    $out = []; $missing = [];
    foreach (rs_questions() as $k => list($text, $multi, $opts)) {
        $given = $post[$k] ?? ($multi ? [] : '');
        if ($multi) {
            $pick = array_values(array_intersect($opts, is_array($given) ? $given : []));
            $out[$k] = $pick;
            if (!$pick) $missing[] = $k;
        } else {
            $out[$k] = in_array($given, $opts, true) ? $given : '';
            if ($out[$k] === '') $missing[] = $k;
        }
    }
    return [$out, $missing];
}

/** Multi-select answers are stored joined with " | " - none of the options
 *  contains that, so splitting them back is exact. */
function rs_add($name, $relation, $contact, $answers, $comments) {
    rs_migrate();
    $row = ['name' => mb_substr(preg_replace('/\s+/u', ' ', trim($name)), 0, 160), 'name_key' => mb_substr(rs_name_key($name), 0, 160),
            'relation' => mb_substr(trim($relation), 0, 300), 'contact' => mb_substr(trim($contact), 0, 190)];
    foreach ($answers as $k => $v) $row[$k] = mb_substr(is_array($v) ? implode(' | ', $v) : $v, 0, 400);
    $row['comments'] = mb_substr(trim($comments), 0, 2000);
    $row['ip_hash'] = rs_ip_hash();
    $names = array_keys($row);
    q("INSERT INTO reunion_survey (" . implode(',', $names) . ") VALUES ("
      . implode(',', array_fill(0, count($names), '?')) . ")", array_values($row));
    return (int)insert_id();
}

/** Far more than any real household sends in an hour. Past it the page still
 *  says thank you; it just stops saving. */
function rs_flooding() {
    rs_migrate();
    $r = one("SELECT COUNT(*) c FROM reunion_survey WHERE ip_hash=? AND created_at >= ?",
             [rs_ip_hash(), date('Y-m-d H:i:s', time() - 3600)]);
    return $r && (int)$r['c'] >= 12;
}

/** Every response, newest first, with a flag on the ones that count: somebody
 *  who answers twice (to change their mind, or because they forgot) is counted
 *  once, by their latest answers. */
function rs_all() {
    rs_migrate();
    $rows = all("SELECT * FROM reunion_survey ORDER BY id DESC");
    $seen = [];
    foreach ($rows as &$r) {
        $r['counts'] = !isset($seen[$r['name_key']]);
        $seen[$r['name_key']] = true;
    }
    unset($r);
    return $rows;
}

function rs_split($v) {
    return $v === '' ? [] : explode(' | ', $v);
}

/** Tallies over the responses that count: [qkey => [option => n]]. */
function rs_tally($rows) {
    $t = [];
    foreach (rs_questions() as $k => list(, , $opts)) $t[$k] = array_fill_keys($opts, 0);
    foreach ($rows as $r) {
        if (!$r['counts']) continue;
        foreach (array_keys($t) as $k) {
            foreach (rs_split($r[$k]) as $a) if (isset($t[$k][$a])) $t[$k][$a]++;
        }
    }
    return $t;
}

function rs_count() {
    try {
        rs_migrate();
        $r = one("SELECT COUNT(DISTINCT name_key) c FROM reunion_survey");
        return $r ? (int)$r['c'] : 0;
    } catch (\Throwable $e) { return 0; }
}
