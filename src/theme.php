<?php
/** Shared page chrome — burgundy + gold + sepia, matching the demo. */

function page_head($title, $opts = []) {
    $full = $opts['full'] ?? false; // full = no container padding (used by the tree)
    $bodyClass = $opts['body_class'] ?? ''; // extra body class (e.g. 'home')
    $u = current_user();
    $site = config('site_name');
    // private, built-in visit counter (never interrupts the page)
    if (is_file(__DIR__ . '/stats_data.php')) { require_once __DIR__ . '/stats_data.php'; stats_record($title); }
    // the suggestion tab + its unread badge; every call inside is failure-proof
    if (is_file(__DIR__ . '/feedback_data.php')) require_once __DIR__ . '/feedback_data.php';
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> — <?= e($site) ?></title>
<?php /* What Facebook shows when the page's link is posted: a page that is meant
         to be shared there passes 'og' => [title, description, image, url]. */
if (!empty($opts['og'])): $og = $opts['og']; ?>
<meta name="description" content="<?= e($og['description'] ?? '') ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($og['title'] ?? $title) ?>">
<meta property="og:description" content="<?= e($og['description'] ?? '') ?>">
<meta property="og:url" content="<?= e($og['url'] ?? '') ?>">
<?php if (!empty($og['image'])): ?>
<meta property="og:image" content="<?= e($og['image']) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<?php endif; endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,500&family=EB+Garamond&family=Dancing+Script:wght@600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/app.css?v=<?= @filemtime(__DIR__ . '/../public/assets/app.css') ?: date('Ymd') ?>">
</head>
<body class="<?= trim(($full ? 'full ' : '') . $bodyClass . (preview_bar_on() ? ' haspv' : '')) ?>">
<header class="nav">
  <a class="brand" href="index.php">
    <span class="brand-name"><span class="script">The Battles</span> Legacy</span>
    <span class="brand-tag">Honoring Our Past. Inspiring Our Future.</span>
  </a>
  <nav class="links">
    <a href="index.php">Home</a>
    <?php /* Second, on purpose. It is the only tab whose contents change from
             one visit to the next, and it is what gives somebody a reason to
             open the site a second time. */ ?>
    <a href="whatsnew.php">What&rsquo;s New</a>
    <a href="history.php">History</a>
    <a href="tree.php">Family Tree</a>
    <a href="faith.php">Faith</a>
    <a href="enterprise.php">Enterprise</a>
    <a href="health.php">Health</a>
    <a href="news.php">Family News</a>
    <a href="calendar.php">Calendar</a>
    <a href="memorial.php">Memorial</a>
    <a href="aahistory.php">African American History</a>
    <a href="feedback.php">Your Thoughts</a>
    <?php if ($u): ?>
      <a href="upload.php">Add a Photo</a>
      <!-- a member asked "how do we invite others?" and there was nowhere on the
           site to look; it sits beside Add a Photo because both are "I have
           something to bring to this" -->
      <a href="invite_family.php">Invite Family</a>
      <?php if (role_at_least('moderator')): ?>
        <a href="moderate.php">Review Queue<?php $c = one("SELECT COUNT(*) c FROM photos WHERE status='pending'"); if ($c && $c['c']) echo ' <b class="badge">' . (int)$c['c'] . '</b>'; ?></a>
        <a href="tree_review.php">Tree Edits<?php try { $tc = one("SELECT COUNT(*) c FROM tree_suggestions WHERE status='pending'"); if ($tc && (int)$tc['c']) echo ' <b class="badge">' . (int)$tc['c'] . '</b>'; } catch (Exception $e) {} ?></a>
      <?php endif; ?>
      <?php if (role_at_least('admin')): ?><a href="admin.php">Members<?php if (is_file(__DIR__ . '/access_data.php')) { require_once __DIR__ . '/access_data.php'; $ac = ar_count(); if ($ac) echo ' <b class="badge">' . (int)$ac . '</b>'; } ?></a><a href="enterprise_manage.php">Edit Enterprise</a><a href="photos_manage.php">Photographs</a><a href="reunion2027_results.php">Reunion 2027<?php if (is_file(__DIR__ . '/survey_data.php')) { require_once __DIR__ . '/survey_data.php'; $rc = rs_count(); if ($rc) echo ' <b class="badge">' . (int)$rc . '</b>'; } ?></a><a href="stats.php">Visitors</a><a href="faith_manage.php">Prayers<?php if (function_exists('faith_prayer_count')) { $fc = @faith_prayer_count(); if ($fc) echo ' <b class="badge">' . (int)$fc . '</b>'; } ?></a><a href="feedback_manage.php">Feedback<?php if (function_exists('fb_new_count')) { $nb = fb_new_count(); if ($nb) echo ' <b class="badge">' . (int)$nb . '</b>'; } ?></a><?php endif; ?>
      <?php /* Your own name is where everybody looks for their own settings,
               and it was the one thing in this bar that did nothing. */ ?>
      <a class="who" href="account.php" title="Your account and password"><?= e($u['name']) ?> · <?= e(ucfirst($u['role'])) ?></a>
      <a class="btn-ghost" href="logout.php">Sign out</a>
    <?php else: ?>
      <a class="btn-ghost" href="login.php">Login</a>
    <?php endif; ?>
  </nav>
</header>
<?php foreach ((flash() ?: []) as $f): ?><div class="flash"><?= e($f) ?></div><?php endforeach; ?>
<?php preview_bar(); ?>
<main class="<?= $full ? 'main-full' : 'wrap' ?>">
<?php
}

/** What a visitor who is not signed in is missing.
 *
 *  Living relatives are hidden from the public — that is deliberate, and it is
 *  most of the tree: of 778 people, 581 are living, and 505 of the 754
 *  photographs show one of them. So somebody who arrives without signing in
 *  sees the deceased and very little else, and has no way of knowing that is a
 *  preview rather than the whole site. William spotted that himself watching
 *  the visitor numbers: "I don't want them to think that is all of the website."
 *
 *  The counts are read from the tree, not typed in here, so the sentence stays
 *  true as the tree grows. */
/** Whether this page gets the bar. Asked twice — once to mark the body, once to
 *  draw it — because the home hero is pulled up by a negative margin that would
 *  otherwise slide underneath the bar and cut it in half. */
function preview_bar_on() {
    if (function_exists('logged_in') && logged_in()) return false;
    $here = basename($_SERVER['SCRIPT_NAME'] ?? '');
    /* Not on the pages whose whole job is to get you in — there it would be
       telling somebody reading the sign-in form to go and find the sign-in form. */
    $skip = ['login.php', 'register.php', 'forgot.php', 'reset.php', 'request.php', 'setup.php',
             'reunion2027.php'];   // the survey: people arrive from Facebook to answer it, nothing else
    return !in_array($here, $skip, true);
}

function preview_bar() {
    if (!preview_bar_on()) return;

    $living = $photos = 0;
    try {
        $r = one("SELECT COUNT(*) c FROM persons WHERE living=1");  $living = $r ? (int)$r['c'] : 0;
        $p = one("SELECT COUNT(DISTINCT ph.id) c FROM photos ph
                  JOIN photo_people t ON t.photo_id = ph.id
                  JOIN persons p ON p.pid = t.pid
                  WHERE ph.status='approved' AND p.living=1");
        $photos = $p ? (int)$p['c'] : 0;
    } catch (\Throwable $e) { /* the bar still makes sense without the numbers */ }

    $bits = [];
    if ($living) $bits[] = number_format($living) . ' living relatives';
    if ($photos) $bits[] = number_format($photos) . ' more photographs';
    $missing = $bits ? implode(' and ', $bits) : 'the living side of the family';
    ?>
  <div class="pvbar">
    <div class="pvbar-in">
      <span class="pvbar-key">&#128274;</span>
      <p><b>You&rsquo;re seeing the public part of the site.</b>
        <?= e($missing) ?> &mdash; plus family news, the calendar and everyone&rsquo;s own page
        &mdash; are kept for family only. Sign in and they all appear.</p>
      <span class="pvbar-acts">
        <a class="btn gold" href="login.php">Sign in</a>
        <!-- straight to the box, not just the page: somebody who has never signed
             in should not have to spot it for themselves a second time -->
        <a class="pvbar-alt" href="login.php#first-time">Invited but never signed in?</a>
      </span>
    </div>
  </div>
<?php
}

/* ---- the family's Facebook group ---------------------------------------
 *  William asked for the group link in the footer. The group is private and
 *  the invitations have not all landed yet, so the quiet default is that only
 *  family who are signed in ever see it — a visitor who is not signed in gets
 *  nothing at all, not even a dead link to a group they cannot open.
 *
 *  To show it to EVERYONE, signed in or not, change the second constant below
 *  to false. That is the whole change; nothing else needs touching. */
define('FB_GROUP_URL',          'https://www.facebook.com/groups/1826925157675237');
define('FB_GROUP_MEMBERS_ONLY', true);

/** Renders the group link at most once per page. Most pages draw the rich
 *  footer AND the plain one-line footer under it, and the plain line is hidden
 *  by CSS on the home page — so whichever footer runs first takes it, and the
 *  other quietly skips. */
function fb_group_link($style = 'plain') {
    static $done = false;
    if ($done || FB_GROUP_URL === '') return;
    if (FB_GROUP_MEMBERS_ONLY && !(function_exists('logged_in') && logged_in())) return;
    $done = true;
    $svg = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22 12a10 10 0'
         . ' 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.51 1.5-3.9 3.77-3.9 1.09 0 2.24.2 2.24.2v2.46'
         . 'h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.45 2.89h-2.33v6.99A10 10 0 0 0 22 12z"/></svg>';
    if ($style === 'rich') {
        echo '<p class="hf-fb"><a href="' . e(FB_GROUP_URL) . '" target="_blank" rel="noopener">'
           . $svg . '<span>Our family Facebook group</span></a></p>';
    } else {
        echo ' &middot; <a class="foot-fb" href="' . e(FB_GROUP_URL) . '" target="_blank"'
           . ' rel="noopener">Our family Facebook group</a>';
    }
}

function page_foot() {
    ?>
</main>
<?php feedback_tab(); ?>
<footer class="foot">A private home for the Battles family history · Members only<?php fb_group_link(); ?></footer>
</body>
</html>
<?php
    /* Both mail queues move on ordinary traffic instead of a cron job.
     *
     * They used to be nudged from index.php and admin.php only, and I told
     * William the queue "keeps going on its own while you get on with
     * something else". That was not true: on a private family site nobody
     * loads the home page for hours, so a note stopped after one message and
     * sat there. It moves from ANY page now.
     *
     * And it moves here, at the very bottom, after the whole page has been
     * written out - so the one visitor every few minutes who happens to
     * trigger a send never waits on the mail server for it.
     *
     * Both are static-guarded, so the explicit calls still at the top of
     * index.php and admin.php cost nothing. Both give up after two cheap
     * queries when the clock says no. */
    foreach (['invites.php' => 'invite_drip_tick', 'notes.php' => 'note_tick'] as $file => $fn) {
        try {
            if (!function_exists($fn) && is_file(__DIR__ . '/' . $file)) require_once __DIR__ . '/' . $file;
            if (function_exists($fn)) $fn();
        } catch (\Throwable $e) { /* never break a page over this */ }
    }
}

/** A quiet tab in the corner of every page so a reviewer never has to hunt for
 *  the suggestion form. William can switch it off from his feedback inbox. */
function feedback_tab() {
    if (!function_exists('fb_tab_on') || !fb_tab_on()) return;
    $here = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($here === 'feedback.php' || $here === 'feedback_manage.php' || $here === 'login.php') return;
    ?>
  <a class="fbtab" href="feedback.php" title="Tell us what you think">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-8 8H7l-4 3 1-5a8 8 0 1 1 17-6z"/></svg>
    <span>Your thoughts</span>
  </a>
<?php
}

/** The rich family footer shown on the public pages (home, history, ...). */
function legacy_footer() {
    ?>
  <footer class="homefoot">
    <div class="hf-inner">
      <div class="hf-col">
        <h4>&#9993; Stay Connected</h4>
        <p>Subscribe for family updates and news.</p>
        <form class="hf-sub" onsubmit="return hfSub(this)">
          <input type="email" name="email" placeholder="Your email address" required>
          <button type="submit" class="btn gold">Subscribe</button>
          <span class="hf-thanks">Thank you — we'll keep you posted.</span>
        </form>
        <?php fb_group_link('rich'); ?>
      </div>
      <div class="hf-col">
        <h4>&#128274; Private Family Website</h4>
        <p>This is a private website for family members. Login to access all features.</p>
        <a class="btn2 solid" href="login.php">Login</a>
      </div>
      <div class="hf-col">
        <h4>&#128172; Tell Us What You Think</h4>
        <p>This site belongs to all of us. Share an opinion, an idea, or something we should fix.</p>
        <a class="btn2 solid" href="feedback.php">Share your thoughts</a>
        <p class="script hf-motto">Rooted in Faith. United in Love. Building Our Legacy.</p>
      </div>
      <div class="hf-col hf-brand">
        <span class="hf-tree"><svg viewBox="0 0 24 24"><path d="M12 3a5 5 0 0 0-4 8 4 4 0 0 0 1 7h6a4 4 0 0 0 1-7 5 5 0 0 0-4-8z"/><line x1="12" y1="13" x2="12" y2="22"/></svg></span>
        <div>Building on<br><b>The Battles Legacy</b></div>
      </div>
    </div>
  </footer>
  <script>
    function hfSub(f){f.querySelector('.hf-thanks').style.display='block';f.querySelector('input').value='';f.querySelector('input').disabled=true;return false;}
  </script>
<?php
}
