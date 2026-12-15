<?php
include('global.inc');

global $searchLimit;

// Reduce multiple spaces to single spaces, and trim start & end whitespace
$input_query = trim(preg_replace('!\s+!', ' ', isset($_GET['q']) ? $_GET['q'] : ''));

// If query is empty, remove search.php?q= from location bar
if ($input_query == "")
{
  // $_SERVER rather than getallheaders(): the latter keeps the name as sent, and
  // HTTP/2 sends it lowercase, which a case-sensitive key lookup never matches.
  if (isset($_SERVER['HTTP_HX_REQUEST']))
  {
    header("HX-Replace-Url: /");
  }
  else
  {
    header("Location: /");
  }
}

$fragment = okj_is_fragment();

if (!$fragment)
{
  siteheader();
  navbar('songbook');
  searchform($input_query);
}

echo '<div id="data-target">';

// Validate that query is not just whitespace, and is 3 or more characters
if (!okj_search_ready($input_query)) {
  helpHints();
} else {

  // OpenKJ does the matching, the artist<>DELETED / guide-vocal exclusions and
  // the ordering; it caps the result set, so the page can't blow up on a big
  // library the way an unbounded LIKE scan could.
  $res = okj_get('/local/songs', array('q' => $input_query, 'limit' => $searchLimit));

  if (!$res['ok'] && $res['status'] === 0) {
    offlineNotice($res['error']);
  } elseif (!$res['ok']) {
    errorBanner($res['error']);
  } else {
    renderSongResults($res['data'], $searchLimit, $input_query);
  }
}

echo '</div>';

if (!$fragment) sitefooter();

?>
