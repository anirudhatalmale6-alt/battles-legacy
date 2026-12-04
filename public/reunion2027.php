<?php
/** Battles Family Reunion 2027 - the interest survey, open to anyone with the
 *  link. Most of the family has no account here, and the link is shared on
 *  Facebook, so there is no sign-in.
 *
 *  No CSRF token, on purpose. The token lives in the session, sessions on this
 *  host expire after about 24 idle minutes, and a relative who opens the link,
 *  puts the phone down and comes back would press Send and lose every answer
 *  to "Bad request". Forging an anonymous survey answer from another site gets
 *  an attacker nothing that filling the form in would not. The guards here are
 *  aimed at bots instead: a hidden honeypot field, a signed time stamp that
 *  must be at least four seconds old, and a cap per connection per hour. */
require __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/survey_data.php';

$Q = rs_questions();
$SELF = 'reunion2027.php';

function rs_stamp_key() { return hash('sha256', 'rs-stamp|' . (string)config('db_name') . '|' . __DIR__); }
function rs_stamp() { $t = (string)time(); return $t . '.' . substr(hash_hmac('sha256', $t, rs_stamp_key()), 0, 20); }
function rs_stamp_ok($s) {
    $p = explode('.', (string)$s);
    if (count($p) !== 2 || !ctype_digit($p[0])) return false;
    if (!hash_equals(substr(hash_hmac('sha256', $p[0], rs_stamp_key()), 0, 20), $p[1])) return false;
    return time() - (int)$p[0] >= 4;
}

$done = ($_GET['thanks'] ?? '') === '1';
$err = ''; $missing = []; $ans = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['website']) || !rs_stamp_ok($_POST['ts'] ?? '')) {
        header('Location: ' . $SELF . '?thanks=1'); exit;          // a bot: same answer, nothing saved
    }
    $name = trim((string)($_POST['name'] ?? ''));
    list($ans, $missing) = rs_clean_answers($_POST);
    /* Somebody who cannot come does not need to pick a month or a menu. */
    if (($ans['q1'] ?? '') === 'No, unable to attend') $missing = array_values(array_diff($missing, array_diff(array_keys($Q), ['q1'])));
    if (mb_strlen($name) < 3)  $err = 'Please write your name, so we know who answered and don\'t count anyone twice.';
    elseif ($missing)          $err = 'Almost there - ' . (count($missing) === 1 ? 'one question still needs' : count($missing) . ' questions still need') . ' an answer. They are marked below.';
    else {
        if (!rs_flooding()) {
            rs_add($name, (string)($_POST['relation'] ?? ''), (string)($_POST['contact'] ?? ''), $ans, (string)($_POST['comments'] ?? ''));
        }
        header('Location: ' . $SELF . '?thanks=1'); exit;
    }
}

$base = rtrim(base_url(), '/');
page_head('Reunion 2027 Survey', ['body_class' => 'rs', 'og' => [
    'title' => 'Battles Family Reunion 2027 — Together Again',
    'description' => 'Are you ready to come together again? Tell us what you think — nine quick questions, about two minutes.',
    'image' => $base . '/assets/img/reunion2027-share.jpg?v=' . (@filemtime(__DIR__ . '/assets/img/reunion2027-share.jpg') ?: 1),
    'url' => $base . '/' . $SELF,
]]);

function rs_checked($ans, $k, $opt) {
    $v = $ans[$k] ?? null;
    return (is_array($v) ? in_array($opt, $v, true) : $v === $opt) ? ' checked' : '';
}
?>
<section class="rs-hero">
  <p class="rs-kicker">Celebrating Our Heritage</p>
  <h1>Battles Family<br>Reunion 2027</h1>
  <p class="rs-script">Together Again</p>
  <p class="rs-motto">Honoring Our Past &bull; Celebrating Our Present &bull; Building Our Future</p>
</section>

<div class="wrap rs-wrap">
<?php if ($done): ?>
  <div class="panel rs-thanks">
    <h2>Thank you!</h2>
    <p>Your answers are in. They will help us decide whether, when and where we come together again.</p>
    <p>Please share the survey with other Battles family members &mdash; every household counts.</p>
    <p class="rs-share"><a class="btn gold" href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($base . '/' . $SELF) ?>" target="_blank" rel="noopener">Share on Facebook</a></p>
    <p class="muted">Changed your mind? Just <a href="<?= e($SELF) ?>" style="text-decoration:underline">fill it in again</a> with the same name &mdash; we count your latest answers only.</p>
    <?php if (!logged_in()): ?>
      <hr class="rs-rule">
      <p class="muted">TheBattlesFamily.com is our private family site &mdash; the family tree, photographs, history and news.
        Not a member yet? <a href="request.php" style="text-decoration:underline">Ask to join</a>.</p>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="panel rs-intro">
    <p><b>Family, isn&rsquo;t it time we came together again?</b></p>
    <p>We are exploring a Battles Family Reunion in 2027, in East Texas or the Dallas&ndash;Fort Worth area.
      No date or location has been decided. Before going further, we would like to hear from <b>you</b>.</p>
    <p class="muted">Nine quick questions &mdash; about two minutes. One answer per household is plenty.</p>
  </div>

  <form method="post" action="<?= e($SELF) ?>" class="rs-form" novalidate>
    <?php if ($err): ?><div class="err rs-err"><?= e($err) ?></div><?php endif; ?>
    <input type="hidden" name="ts" value="<?= e(rs_stamp()) ?>">
    <div style="position:absolute;left:-9999px" aria-hidden="true">
      <label>Leave this empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

    <div class="panel rs-q">
      <label for="rs-name">Your name</label>
      <input id="rs-name" type="text" name="name" required maxlength="160" value="<?= e($_POST['name'] ?? '') ?>" placeholder="e.g. Dianne Battles Holmes" autocomplete="name">
      <label for="rs-rel">Your Battles family line <span class="rs-opt">(optional)</span></label>
      <input id="rs-rel" type="text" name="relation" maxlength="300" value="<?= e($_POST['relation'] ?? '') ?>" placeholder="e.g. whose child or grandchild you are">
    </div>

    <?php $n = 0; foreach ($Q as $k => list($text, $multi, $opts)): $n++; ?>
      <fieldset class="panel rs-q<?= in_array($k, $missing, true) ? ' rs-miss' : '' ?>" id="<?= e($k) ?>"<?= $k !== 'q1' ? ' data-skip-if-no' : '' ?>>
        <legend><span class="rs-n"><?= $n ?></span> <?= e($text) ?></legend>
        <?php if ($multi): ?><p class="rs-hint">Choose as many as you like.</p><?php endif; ?>
        <div class="rs-opts">
          <?php foreach ($opts as $o): ?>
            <label class="rs-opt-l"><input type="<?= $multi ? 'checkbox' : 'radio' ?>" name="<?= e($k) ?><?= $multi ? '[]' : '' ?>" value="<?= e($o) ?>"<?= rs_checked($ans, $k, $o) ?>><span><?= e($o) ?></span></label>
          <?php endforeach; ?>
        </div>
        <?php if ($k === 'q1'): ?><p class="rs-noted" hidden>Thank you for letting us know. You can skip to the end and press Send &mdash; and you are still welcome to answer the rest.</p><?php endif; ?>
        <?php if (in_array($k, $missing, true)): ?><p class="rs-need">Please choose an answer.</p><?php endif; ?>
      </fieldset>
    <?php endforeach; ?>

    <div class="panel rs-q">
      <label for="rs-contact">Phone or email <span class="rs-opt">(optional)</span></label>
      <input id="rs-contact" type="text" name="contact" maxlength="190" value="<?= e($_POST['contact'] ?? '') ?>" placeholder="Only if you'd like to help plan, or hear back from us">
      <label for="rs-com">Anything else you would like to say? <span class="rs-opt">(optional)</span></label>
      <textarea id="rs-com" name="comments" maxlength="2000"><?= e($_POST['comments'] ?? '') ?></textarea>
      <p class="muted" style="margin-top:10px">Your answers go only to the reunion organisers. Nobody else can see them.</p>
      <button class="btn gold rs-send" type="submit">Send my answers</button>
    </div>
  </form>
<?php endif; ?>
  <p class="rs-foot">One Family. Many Generations. One Legacy.</p>
</div>

<style>
.rs-hero{text-align:center;padding:38px 16px 18px}
.rs-kicker{letter-spacing:4px;text-transform:uppercase;color:var(--gold);font-size:13px}
.rs-hero h1{font-family:'Cormorant Garamond',Georgia,serif;font-weight:600;color:var(--cream);
  font-size:clamp(34px,7vw,58px);line-height:1.05;margin:10px 0 4px;letter-spacing:1px}
.rs-script{font-family:'Dancing Script',cursive;color:var(--gold2);font-size:clamp(30px,6vw,44px)}
.rs-motto{color:var(--gold-soft);font-size:15px;margin-top:8px}
.rs-wrap{max-width:720px;margin:0 auto;padding:0 16px 40px}
.rs-wrap .panel{margin-top:16px;padding:20px}
.rs-intro p+p{margin-top:10px}
.rs-intro,.rs-thanks{font-size:18px;line-height:1.5}
.rs-thanks{text-align:center}
.rs-thanks h2{font-family:'Cormorant Garamond',Georgia,serif;font-size:34px;color:var(--gold2);margin-bottom:8px}
.rs-thanks p+p{margin-top:12px}
.rs-rule{border:0;border-top:1px solid rgba(201,162,75,.3);margin:20px 0 14px}
fieldset.rs-q{border:1px solid rgba(201,162,75,.35);min-width:0}
.rs-q legend{float:left;width:100%;font-family:'Cormorant Garamond',Georgia,serif;font-size:22px;
  font-weight:600;line-height:1.25;color:var(--cream);margin-bottom:12px}
.rs-q legend + *{clear:both}
.rs-n{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:50%;
  background:var(--gold);color:var(--maroon);font-size:17px;margin-right:6px;vertical-align:2px}
.rs-hint{color:var(--gold-soft);font-size:14px;margin:-4px 0 10px;clear:both}
.rs-opts{display:grid;gap:8px;clear:both}
.rs-opt-l{display:flex;align-items:center;gap:12px;margin:0;padding:12px 14px;border-radius:10px;cursor:pointer;
  border:1px solid rgba(201,162,75,.4);background:#1c0608;text-transform:none;letter-spacing:0;
  font-size:17px;color:var(--cream)}
.rs-opt-l input{width:20px;height:20px;accent-color:#c9a24b;flex:none}
.rs-opt-l:has(input:checked){border-color:var(--gold2);background:#3b1015}
.rs-opt{text-transform:none;letter-spacing:0;color:var(--gold-soft)}
.rs-miss{border-color:#e07a5f!important;box-shadow:0 0 0 2px rgba(224,122,95,.35)}
.rs-need{color:#f0a58f;margin-top:8px;font-size:15px}
.rs-err{margin-top:16px}
.rs-send{width:100%;font-size:21px;padding:14px}
.rs-q.rs-off{opacity:.45}
.rs-noted{color:var(--gold2);margin-top:10px;font-size:15px}
.rs-foot{text-align:center;color:var(--gold);font-family:'Cormorant Garamond',Georgia,serif;font-size:19px;
  font-style:italic;margin-top:26px}
</style>
<script>
/* Someone who cannot come is not asked the rest - the questions fade, and the
   page tells them they can send now. The server applies the same rule. */
(function () {
  var no = 'No, unable to attend';
  function sync() {
    var pick = document.querySelector('input[name="q1"]:checked');
    var off = pick && pick.value === no;
    document.querySelectorAll('[data-skip-if-no]').forEach(function (f) { f.classList.toggle('rs-off', !!off); });
    var m = document.querySelector('.rs-noted'); if (m) m.hidden = !off;
  }
  document.querySelectorAll('input[name="q1"]').forEach(function (r) { r.addEventListener('change', sync); });
  sync();
  /* Sent with gaps: the page comes back at the top, so take them to the note. */
  var err = document.querySelector('.rs-err'); if (err) err.scrollIntoView({block: 'center'});
})();
</script>
<?php legacy_footer();
page_foot();
