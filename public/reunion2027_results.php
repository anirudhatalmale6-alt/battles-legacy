<?php
/** Reunion 2027 survey - the results, for admins only (the answers carry the
 *  names and phone numbers of living relatives).
 *
 *  Somebody who answers twice is counted once, by their latest answers; the
 *  earlier one stays in the list, greyed, so nothing silently disappears. */
require __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/survey_data.php';
require_role('admin');

$Q = rs_questions();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete' && ctype_digit((string)($_POST['id'] ?? ''))) {
        rs_migrate();
        q("DELETE FROM reunion_survey WHERE id=?", [(int)$_POST['id']]);
        flash('Response removed.');
    }
    header('Location: reunion2027_results.php'); exit;
}

$rows = rs_all();
$live = array_values(array_filter($rows, function ($r) { return $r['counts']; }));

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reunion-2027-survey.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");                                   // so Excel reads the dashes and accents
    $head = ['Date', 'Name', 'Family line', 'Phone or email'];
    foreach ($Q as $k => list($text)) $head[] = $text;
    $head[] = 'Comments'; $head[] = 'Counted';
    fputcsv($out, $head);
    foreach ($rows as $r) {
        $line = [$r['created_at'], $r['name'], $r['relation'], $r['contact']];
        foreach (array_keys($Q) as $k) $line[] = str_replace(' | ', '; ', $r[$k]);
        $line[] = $r['comments']; $line[] = $r['counts'] ? 'yes' : 'no - answered again later';
        /* a cell starting with = + - @ is run as a formula by Excel */
        fputcsv($out, array_map(function ($v) { return preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v; }, $line));
    }
    exit;
}

$t = rs_tally($rows);
$n = count($live);
$coming = 0; $people = 0;
foreach ($live as $r) {
    if ($r['q1'] !== '' && $r['q1'] !== 'No, unable to attend') { $coming++; $people += rs_people($r['q6']); }
}
$vol = array_values(array_filter($live, function ($r) { return $r['q4'] !== '' && $r['q4'] !== 'Not at this time'; }));
$chairs = count(array_filter($vol, function ($r) { return $r['q4'] === 'Yes, I would chair a committee'; }));

page_head('Reunion 2027 Results');
?>
<h1>Reunion 2027 &mdash; survey results</h1>
<p class="lede">Answers to the <a href="reunion2027.php" style="text-decoration:underline">interest survey</a>.
  Only admins can see this page. &nbsp;<a href="reunion2027_posts.php" style="text-decoration:underline">Facebook posts and pictures &rarr;</a></p>

<div class="rr-stats">
  <div class="panel"><b><?= $n ?></b><span>households answered</span></div>
  <div class="panel"><b><?= $coming ?></b><span>would or might come</span></div>
  <div class="panel"><b><?= $people ? '~' . round($people) : 0 ?></b><span>people, roughly<?= $people ? '*' : '' ?></span></div>
  <div class="panel"><b><?= count($vol) ?></b><span>offered to help<?= $chairs ? ' (' . $chairs . ' to chair)' : '' ?></span></div>
</div>
<?php if ($people): ?><p class="muted" style="margin-top:8px">* From question 6, for households that would or might come. &ldquo;6 or more&rdquo; counts as 6, so the real number is a little higher.</p><?php endif; ?>

<?php if (!$n): ?>
  <div class="panel" style="margin-top:20px"><p>No answers yet. Once the survey link is on Facebook, answers appear here as they come in.</p></div>
<?php else: ?>
  <div class="rr-qs">
  <?php $i = 0; foreach ($Q as $k => list($text, $multi, $opts)): $i++;
        $answered = count(array_filter($live, function ($r) use ($k) { return $r[$k] !== ''; }));
        $max = max(1, max($t[$k])); ?>
    <div class="panel rr-q">
      <h2><span class="rs-n"><?= $i ?></span> <?= e($text) ?></h2>
      <p class="muted"><?= $answered ?> answered<?= $multi ? ' &middot; more than one choice allowed, so these add up to more than ' . $answered : '' ?></p>
      <?php foreach ($opts as $o): $c = $t[$k][$o]; $pct = $answered ? round(100 * $c / $answered) : 0; ?>
        <div class="rr-row">
          <div class="rr-lab"><span><?= e($o) ?></span><b><?= $c ?> &middot; <?= $pct ?>%</b></div>
          <div class="rr-bar"><i style="width:<?= round(100 * $c / $max) ?>%"></i></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  </div>

  <?php if ($vol): ?>
    <div class="panel" style="margin-top:22px">
      <h2 style="margin-top:0">Offered to help</h2>
      <table class="rr-t"><tr><th>Name</th><th>Offer</th><th>Phone or email</th></tr>
      <?php foreach ($vol as $r): ?>
        <tr><td><?= e($r['name']) ?></td><td><?= e($r['q4']) ?></td><td><?= $r['contact'] !== '' ? e($r['contact']) : '<span class="muted">not given</span>' ?></td></tr>
      <?php endforeach; ?>
      </table>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php if ($rows): ?>
  <div class="panel" style="margin-top:22px">
    <h2 style="margin-top:0">Every response <span class="muted" style="font-size:.6em">(<?= count($rows) ?>)</span></h2>
    <p class="muted">Newest first. Greyed rows were answered again later by the same name and are not counted.
      <a class="btn small" style="margin-left:8px" href="reunion2027_results.php?csv=1">Download as a spreadsheet</a></p>
    <div class="rr-list">
    <?php foreach ($rows as $r): ?>
      <details class="rr-item<?= $r['counts'] ? '' : ' rr-old' ?>">
        <summary><b><?= e($r['name']) ?></b> &middot; <?= e($r['q1'] ?: '-') ?> <span class="muted">&middot; <?= e(date('M j, g:ia', strtotime($r['created_at']))) ?></span></summary>
        <dl>
          <?php if ($r['relation'] !== ''): ?><dt>Family line</dt><dd><?= e($r['relation']) ?></dd><?php endif; ?>
          <?php if ($r['contact'] !== ''): ?><dt>Phone or email</dt><dd><?= e($r['contact']) ?></dd><?php endif; ?>
          <?php $j = 0; foreach ($Q as $k => list($text)): $j++; if ($r[$k] === '') continue; ?>
            <dt><?= $j ?>. <?= e($text) ?></dt><dd><?= e(str_replace(' | ', ', ', $r[$k])) ?></dd>
          <?php endforeach; ?>
          <?php if ($r['comments'] !== ''): ?><dt>Comments</dt><dd><?= nl2br(e($r['comments'])) ?></dd><?php endif; ?>
        </dl>
        <form method="post" onsubmit="return confirm('Remove this response?')">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn small danger" type="submit">Remove (spam or test)</button>
        </form>
      </details>
    <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<style>
.rr-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:18px}
.rr-stats .panel{padding:16px;text-align:center}
.rr-stats b{display:block;font-family:'Cormorant Garamond',Georgia,serif;font-size:40px;color:var(--gold2);line-height:1}
.rr-stats span{color:var(--gold-soft);font-size:14px}
@media(max-width:700px){.rr-stats{grid-template-columns:repeat(2,1fr)}}
.rr-qs{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px;margin-top:20px}
@media(max-width:400px){.rr-qs{grid-template-columns:1fr}}
.rr-q{padding:18px}
.rr-q h2{font-size:20px;margin:0 0 4px;line-height:1.25}
.rs-n{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;
  background:var(--gold);color:var(--maroon);font-size:15px;margin-right:4px;vertical-align:2px}
.rr-row{margin-top:10px}
.rr-lab{display:flex;justify-content:space-between;gap:10px;font-size:15px}
.rr-lab b{color:var(--gold2);white-space:nowrap}
.rr-bar{height:9px;background:#1c0608;border-radius:5px;margin-top:4px;overflow:hidden}
.rr-bar i{display:block;height:100%;background:linear-gradient(90deg,#c9a24b,#e0c074);border-radius:5px}
.rr-t{width:100%;border-collapse:collapse;margin-top:8px;font-size:15px}
.rr-t th,.rr-t td{text-align:left;padding:8px;border-bottom:1px solid rgba(201,162,75,.2);vertical-align:top}
.rr-t th{color:var(--gold);font-weight:normal;font-size:13px;letter-spacing:1px;text-transform:uppercase}
.rr-item{border-bottom:1px solid rgba(201,162,75,.2);padding:10px 0}
.rr-item summary{cursor:pointer}
.rr-old{opacity:.5}
.rr-item dl{margin:10px 0 0 4px;font-size:15px}
.rr-item dt{color:var(--gold);margin-top:8px}
.rr-item dd{margin-left:0}
.rr-item form{margin-top:10px}
</style>
<?php page_foot();
