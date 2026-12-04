<?php
/** Reunion 2027 - William's Facebook posts for the survey, ready to post.
 *
 *  His first plan (4 Dec 2026) was a post a day for two weeks, one question
 *  each. Once he saw that the one link asks all nine questions he said a daily
 *  post was not needed, and agreed to three: the announcement, one reminder
 *  about a week later, and a thank-you with the results.
 *
 *  Each post: the words to copy and the picture to save, then both go into a
 *  new Facebook post. The thank-you is written from the results as they stand
 *  when the page is opened. Admins only. The nine question pictures are still
 *  in assets/img/reunion2027/ should he want them again. */
require __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/survey_data.php';
require_role('admin');

$LINK = 'https://thebattlesfamily.com/reunion2027';
$IMG = 'assets/img/reunion2027/';
$Q = rs_questions();
$ask = "Answer all nine questions in about two minutes:\n$LINK\n\nPlease share this with other Battles family members.";

$days = [
  [1, 'The announcement', ['announce.jpg'],
"BATTLES FAMILY REUNION 2027
Together Again
Honoring Our Past • Celebrating Our Present • Building Our Future

Family, isn't it time we came together again?

As the years pass, our family continues to grow. New generations are being born, our children are becoming adults, and many of our beloved family members have gone on before us.

Let us not wait for another occasion of sorrow to come together. Let us gather in celebration, love, fellowship and appreciation for the legacy we share.

We are exploring the possibility of having a Battles Family Reunion in 2027, either in East Texas or the Dallas–Fort Worth area.

We envision a day filled with home-cooked family meals, music, laughter, outdoor activities, family history, remembrance and opportunities for our younger generations to get to know one another.

Before moving forward, we would like to hear from YOU! Please take our short family survey. Your answers will help us determine the level of interest, select a location and date, and establish a planning committee:
$LINK

No date or location has been finalized. This is our opportunity to plan something together as a family.

Please share this announcement with other Battles family members.

One Family. Many Generations. One Legacy."],
  [2, 'A reminder, with the Together Again video', [],
"Remember this? 💛

Our last reunion, set to \"Together Again\". Look at all those faces — this is why we want to come together again in 2027.

If you haven't yet, please take our short family survey. It takes about two minutes, and every household's answer helps us decide when and where:
$LINK

Thank you to everyone who has already answered! Please share this with other Battles family members."],
];


/* William, 4 Dec: after the trim to three posts he said "I think the daily
   reminder is good". So the one-question-a-day posts are back, as optional
   extras below the three: post them on any days, in any order. */
$extra = [
  [1, 'Are you coming?', ['q1.jpg'], "Reunion 2027: are you in?\n\nAre you interested in attending a Battles Family Reunion in 2027? Yes, maybe, or unable to come — every answer helps.\n\n$ask"],
  [2, 'Preferred month', ['q2.jpg'], "Reunion 2027: what month would you prefer?\n\nApril, May, June, July, August, September or October — pick as many as work for you.\n\n$ask"],
  [3, 'Potluck', ['q3.jpg'], "Reunion 2027: who's bringing the mac and cheese? 😊\n\nWould you support a potluck-style reunion, with each family contributing food?\n\n$ask"],
  [4, 'Committee volunteer', ['q4.jpg'], "Reunion 2027: many hands make light work.\n\nWould you be willing to chair a committee, serve on one, or lend a hand on reunion day? Every bit of help counts.\n\n$ask"],
  [5, 'Preferred location', ['q5.jpg'], "Reunion 2027: where should we gather?\n\nEast Texas (Tyler and surrounding areas), the Dallas–Fort Worth area, or either one?\n\n$ask"],
  [6, 'Household attendance', ['q6.jpg'], "Reunion 2027: how many are coming from your house?\n\nIncluding yourself, how many people in your household would likely attend? This helps us plan the space and the food.\n\n$ask"],
  [7, 'Preferred day of the week', ['q7.jpg'], "Reunion 2027: Saturday, Sunday, or either?\n\nWhich day would work best for you?\n\n$ask"],
  [8, 'Registration fee', ['q8.jpg'], "Reunion 2027: keeping it affordable for every family.\n\nWould you be willing to pay a reasonable registration fee to cover the facility and activities? Every answer is welcome — including if you're unable to contribute.\n\n$ask"],
  [9, 'Preferred activities', ['q9.jpg'], "Reunion 2027: what would make it a day to remember?\n\nFamily history, a memorial tribute, children's games, music and dancing, a talent show, family games, group photographs, prayer and fellowship… choose as many as you like!\n\n$ask"],
];

/* The thank-you, written from the results so far. */
$rows = rs_all();
$live = array_values(array_filter($rows, function ($r) { return $r['counts']; }));
$t = rs_tally($rows);
$top = function ($k, $n = 1) use ($t) { $c = $t[$k]; arsort($c); $c = array_filter($c); return array_slice(array_keys($c), 0, $n); };
$coming = count(array_filter($live, function ($r) { return $r['q1'] !== '' && $r['q1'] !== 'No, unable to attend'; }));
$help = count(array_filter($live, function ($r) { return $r['q4'] !== '' && $r['q4'] !== 'Not at this time'; }));
if ($live) {
    $lines = ["Thank you, family! 💛", "", count($live) . " households answered our Reunion 2027 survey. Here is what you told us:", ""];
    $lines[] = "• $coming households would or might come";
    if ($m = $top('q2', 2)) $lines[] = '• Favorite month' . (count($m) > 1 ? 's: ' . implode(' and ', $m) : ': ' . $m[0]);
    if ($l = $top('q5')) $lines[] = '• Location: ' . $l[0];
    if ($d = $top('q7')) $lines[] = '• Day: ' . $d[0];
    if ($a = $top('q9', 3)) $lines[] = '• Most wanted: ' . implode(', ', $a);
    if ($help) $lines[] = "• $help people offered to help plan — thank you!";
    $lines = array_merge($lines, ["", "Next step: [what happens next — e.g. the planning committee meets in January]", "", "Still want to have your say? The survey stays open:", $LINK]);
    $d14 = implode("\n", $lines);
} else {
    $d14 = "(This post is written for you from the survey results. It will appear here once answers start coming in.)";
}
$days[] = [3, 'Thank you, and the results', [], $d14];

$WHEN = [1 => 'Post 1 — now', 2 => 'Post 2 — about a week later', 3 => 'Post 3 — when you are ready'];
page_head('Reunion 2027 Facebook Posts');
?>
<h1>Reunion 2027 &mdash; Facebook posts</h1>
<p class="lede">Three posts: the announcement now, one reminder about a week later, and a thank-you with the results.
  For each one: press <b>Copy the words</b>, start a new post on Facebook and paste, then add the picture or video.
  Every post carries the survey link. Optional extra daily reminders are further down. &nbsp;<a href="reunion2027_results.php" style="text-decoration:underline">See the results so far &rarr;</a></p>

<div class="panel rp-link">
  <div><b>The survey link</b><br><a class="rp-url" href="<?= e($LINK) ?>" target="_blank" rel="noopener"><?= e($LINK) ?></a></div>
  <div><button class="btn small" type="button" data-copy="<?= e($LINK) ?>">Copy the link</button>
    <a class="btn small" href="reunion2027.php" target="_blank">Open the survey</a></div>
</div>

<?php function rp_post($label, $title, $imgs, $text, $note = '') { global $IMG; ?>
  <div class="panel rp-day">
    <h2><span class="rp-d"><?= e($label) ?></span> <?= e($title) ?></h2>
    <?php if ($imgs): ?>
      <div class="rp-imgs">
        <?php foreach ($imgs as $im): $src = $IMG . $im . '?v=' . (@filemtime(__DIR__ . '/' . $IMG . $im) ?: 1); ?>
          <figure><img src="<?= e($src) ?>" alt="" loading="lazy">
            <a class="btn small" href="<?= e($src) ?>" download="Battles-Reunion-2027-<?= e($im) ?>">Save picture</a></figure>
        <?php endforeach; ?>
      </div>
    <?php elseif ($note === 'video'): ?>
      <p class="muted">Use the Together Again video &mdash; open <a href="togethervideo.php" style="text-decoration:underline">the video page</a> and save it, then add it to the post.</p>
    <?php endif; ?>
    <textarea class="rp-text" readonly rows="<?= min(18, substr_count($text, "\n") + 2) ?>"><?= e($text) ?></textarea>
    <button class="btn small" type="button" data-copy-from="1">Copy the words</button>
    <?php if ($note === 'tap'): ?><p class="muted" style="margin-top:8px">Want people to be able to tap the picture itself?
      Paste the words <b>without</b> adding a picture and wait a few seconds &mdash; Facebook adds a large reunion picture by itself,
      and tapping it opens the survey. (Writing on a picture you add yourself can't be tapped.)</p><?php endif; ?>
    <?php if ($note === 'fill'): ?><p class="muted" style="margin-top:8px">Fill in the line in [square brackets] before posting.</p><?php endif; ?>
  </div>
<?php } ?>

<?php foreach ($days as list($day, $title, $imgs, $text))
    rp_post($WHEN[$day], $title, $imgs, $text, $day === 1 ? 'tap' : ($day === 2 ? 'video' : ($day === 3 && $live ? 'fill' : ''))); ?>

<h2 class="rp-extra-h">Extra daily reminders <span class="muted">(optional)</span></h2>
<p class="lede">If you&rsquo;d like to post something every day or two, here is one for each question &mdash; each with its own
  picture and the same survey link. Post them on any days, in any order, between Post 1 and Post 3.</p>
<?php foreach ($extra as list($n, $title, $imgs, $text)) rp_post('Question ' . $n, $title, $imgs, $text); ?>

<style>
.rp-link{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-top:18px;padding:18px}
.rp-link .btn{margin-top:4px}
.rp-url{color:var(--gold2);font-size:18px;word-break:break-all;text-decoration:underline}
.rp-extra-h{margin-top:40px;font-size:30px}
.rp-day{margin-top:18px;padding:20px}
.rp-day h2{margin:0 0 12px;font-size:24px}
.rp-d{display:inline-block;background:var(--gold);color:var(--maroon);border-radius:6px;padding:2px 10px;font-size:17px;margin-right:6px;vertical-align:3px}
.rp-imgs{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:12px}
.rp-imgs figure{width:240px;max-width:100%}
.rp-imgs img{width:100%;display:block;border:1px solid rgba(201,162,75,.5);border-radius:6px}
.rp-imgs .btn{margin-top:8px}
.rp-text{width:100%;font-size:16px;line-height:1.45;margin-bottom:4px}
.rp-tip{font-size:13px;margin-top:6px}
.rp-ok{background:var(--gold)!important;color:var(--maroon)!important}
</style>
<script>
(function () {
  function copy(text, btn) {
    function ok() { var t = btn.textContent; btn.textContent = 'Copied!'; btn.classList.add('rp-ok');
      setTimeout(function () { btn.textContent = t; btn.classList.remove('rp-ok'); }, 1800); }
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(ok, function () { old(); }); }
    else old();
    function old() { var ta = document.createElement('textarea'); ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
      document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); ok(); } catch (e) {} document.body.removeChild(ta); }
  }
  /* An iPhone saves a "download" into the Files app, and Facebook's photo
     picker only looks in Photos. There, open the picture instead and say how
     to put it in Photos. */
  var ios = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  if (ios) document.querySelectorAll('.rp-imgs a[download]').forEach(function (a) {
    a.removeAttribute('download'); a.target = '_blank'; a.textContent = 'Open picture';
    var tip = document.createElement('p'); tip.className = 'muted rp-tip';
    tip.textContent = 'Then press and hold the picture and choose "Save to Photos".';
    a.parentNode.appendChild(tip);
  });
  document.querySelectorAll('[data-copy]').forEach(function (b) { b.addEventListener('click', function () { copy(b.getAttribute('data-copy'), b); }); });
  document.querySelectorAll('[data-copy-from]').forEach(function (b) {
    b.addEventListener('click', function () { copy(b.parentNode.querySelector('.rp-text').value, b); });
  });
})();
</script>
<?php page_foot();
