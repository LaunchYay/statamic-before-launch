#!/bin/bash
# smoke.sh SITE : a new Statamic site, filled by site.sh, must give exactly these findings.
set -e
HERE=$(cd "$(dirname "$0")" && pwd); PHP=${PHP:-php}
bash "$HERE/site.sh" "$1"; cd "$1"; $PHP please stache:clear >/dev/null
$PHP please before-launch --json > /tmp/before-launch.$$.json && { echo "it should end with 1"; exit 1; } || true
$PHP -r '
$f = json_decode(file_get_contents($argv[1]), true); $by = [];
foreach ($f as $x) { foreach ($x["where"] ?: [["title" => "", "note" => ""]] as $w) $by[] = "$x[level] $x[check] | $w[title] | $w[note]"; }
$want = ["mend Debug mode |  | ", "mend Links to pages | About us | leads to '"'"'Prices'"'"', which is a draft", "mend Links to pages | About us | leads to a page that was deleted", "mend Links to pages | Menu Main | Our prices leads to '"'"'Prices'"'"', which is a draft", "mend Files | News | assets::gone.jpg", "mend Test addresses | News | http://localhost:8000/draft", "mend Test addresses | News | https://staging.acme.com/x", "mend Test addresses | Menu Main | http://shop.test", "mend Filler text | News | Lorem ipsum dolor sit amet. See http://localhost:8000/draft and htt...", "look Same title | News | 2 pages in one collection", "mend Form | Contact {{ 7*7 }} | ", "mend Form | Order | ", "look Form | Ask | ", "look Pictures | dot.png | ", "mend Super users | admin@example.com | "];
$bad = array_diff($want, $by);
foreach ($by as $b) if (!in_array($b, $want) && !preg_match("/^(ok|mend (Site address|Mail|Mail sender)|look Static caching) /", $b)) $bad[] = "not expected: $b";
echo $bad ? implode("\n", $bad)."\nGOT\n".implode("\n", $by)."\n" : count($want)." findings, all as expected\n"; exit($bad ? 1 : 0);' /tmp/before-launch.$$.json
rm -f /tmp/before-launch.$$.json
