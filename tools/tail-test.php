<?php
/**
 * inc/tail.php（段尾不拆行）的測試：邊界案例＋模糊測試。不用起 WordPress，直接用 php CLI 跑：
 *
 *   php tools/tail-test.php            # 邊界案例＋模糊測試 15 萬筆（約幾秒）
 *   php tools/tail-test.php 20000      # 模糊測試筆數自訂
 *
 * 本機沒有 php 指令時用 Local 附的：~/Library/Application Support/Local/lightning-services/php-<版本>/bin/darwin/bin/php
 * 通過的樣子：最後印「全部通過」與「模糊測試 N 筆：壞 0、…」。任何一行 FAIL 或「壞」不是 0 都不要上線。
 *
 * 邊界案例：t／c＝指定保留 3 個字（測邏輯，跟預設值脫鉤），t2／c2＝用 ST_TAIL_KEEP 的預設值（出廠 2；改了常數這組要跟著改）。
 * 每一筆除了比對期望輸出，還檢查不變量：拿掉 span 之後跟原文一模一樣。
 * 模糊測試：隨機產生帶行內標籤、實體、沒跳脫的 < >、屬性值裡有 > 的段落，檢查
 *   ①拿掉 span 後跟原文逐字相同 ②span 開關成對 ③原文巢狀正確時輸出也正確 ④span 沒有插進別的標籤裡面
 *   （④用獨立的逐字掃描器檢查，不用被測的 regex）。
 * 這支在 tools/，deploy.sh 整個排除，不會上正式站。
 */
define('ST_TAIL_TEST', true);
function add_filter() {}
require __DIR__ . '/../inc/tail.php';
$S = '<span class="st-tail">'; $E = '</span>';

$cases = [
  // [input, expected] — st_tail
  ['t', '找出問題所在，才是真正的重點。', "找出問題所在，才是真正{$S}的重點。{$E}"],
  ['t', '重點。', '重點。'],
  ['t', '的重點。', '的重點。'],
  ['t', '真的重點。', "真{$S}的重點。{$E}"],
  ['t', '', ''],
  ['t', '治療時間約 15–20 分鐘。', "治療時間約 15–{$S}20 分鐘。{$E}"],
  ['t', '請參考<a href="/x?a=1&amp;b=2">這篇文章的完整說明</a>。', "請參考<a href=\"/x?a=1&amp;b=2\">這篇文章的完{$S}整說明{$E}</a>。"],
  ['t', '這是<strong>重</strong>要性。', "這是{$S}<strong>重</strong>要性。{$E}"],
  ['t', '很長的一段文字<strong>這裡是一段非常非常長的粗體文字內容超過上限重</strong>要性。', '很長的一段文字<strong>這裡是一段非常非常長的粗體文字內容超過上限重</strong>要性。'],
  ['t', '前面文字<strong>粗體結尾的重點</strong>', "前面文字<strong>粗體結尾{$S}的重點{$E}</strong>"],
  ['t', '第一行文字比較長一點<br />' . "\n" . '第二行文字也很長喔。', "第一行文字比較{$S}長一點{$E}<br />\n第二行文字也{$S}很長喔。{$E}"],
  ['t', '<strong>粗體第一行文字<br>粗體第二行文字</strong>', "<strong>粗體第一{$S}行文字{$E}<br>粗體第二{$S}行文字{$E}</strong>"],  // 「行文字」3 字
  ['t', '標題：<strong>警訊</strong>：這是後面的說明文字', "標題：<strong>警訊</strong>：這是後面的說{$S}明文字{$E}"],
  ['t', '研究顯示 R&amp;D 很重要 &nbsp;', null],
  ['t', '他說：「不一定要開刀」', "他說：「不一定{$S}要開刀」{$E}"],
  ['t', '（詳見門診資訊）。', "（詳見門{$S}診資訊）。{$E}"],
  ['t', 'Minimally invasive spine surgery.', "Minimally invasive spine {$S}surgery.{$E}"],
  ['t', '網址 https://example.com/very/long/path/abcdefghijklmnop', null],
  ['t', '有圖片<img src="a.png">在最後面的字', null],
  ['t', "已經處理{$S}過的字{$E}", "已經處理{$S}過的字{$E}"],
  ['t', '表情符號結尾很開心😀', "表情符號結尾{$S}很開心😀{$E}"],
  // st_tail_content
  ['c', '<p>找出問題所在，才是真正的重點。</p>', "<p>找出問題所在，才是真正{$S}的重點。{$E}</p>"],
  ['c', "<h2 class=\"wp-block-heading\" id=\"a\">精準疼痛治療：先診斷再注射</h2>\n<p>內文第一段的文字。</p>", "<h2 class=\"wp-block-heading\" id=\"a\">精準疼痛治療：先診斷{$S}再注射{$E}</h2>\n<p>內文第一段{$S}的文字。{$E}</p>"],
  ['c', '<ul><li>外層項目的文字<ul><li>內層項目的文字</li></ul></li><li>第二個項目的文字</li></ul>', "<ul><li>外層項目{$S}的文字{$E}<ul><li>內層項目{$S}的文字{$E}</li></ul></li><li>第二個項目{$S}的文字{$E}</li></ul>"],
  ['c', '<figure class="wp-block-table"><table><tr><td>儲存格裡面的文字</td></tr></table></figure>', '<figure class="wp-block-table"><table><tr><td>儲存格裡面的文字</td></tr></table></figure>'],
  ['c', '<script>var a = "<p>這段在程式裡面不要動</p>";</script><p>這段在外面要處理喔</p>', "<script>var a = \"<p>這段在程式裡面不要動</p>\";</script><p>這段在外面要{$S}處理喔{$E}</p>"],
  ['c', '<details class="wp-block-details"><summary>常見問題的標題文字</summary><p>回答的內容文字在這裡</p></details>', "<details class=\"wp-block-details\"><summary>常見問題的標題文字</summary><p>回答的內容文字{$S}在這裡{$E}</p></details>"],
  ['c', '<p><img src="a.png" alt="x"></p><figure><img src="b.png"><figcaption>圖片下方的說明文字</figcaption></figure>', "<p><img src=\"a.png\" alt=\"x\"></p><figure><img src=\"b.png\"><figcaption>圖片下方的說{$S}明文字{$E}</figcaption></figure>"],
  ['c', '<pre class="wp-block-verse">詩句裡面的<p>文字不要動喔</p></pre>', '<pre class="wp-block-verse">詩句裡面的<p>文字不要動喔</p></pre>'],
  ['c', '<blockquote class="wp-block-quote"><p>引文裡面的段落文字</p><cite>出處的名字</cite></blockquote>', "<blockquote class=\"wp-block-quote\"><p>引文裡面的段{$S}落文字{$E}</p><cite>出處的名字</cite></blockquote>"],
  ['c', '純文字沒有標籤', '純文字沒有標籤'],
  // 預設值（ST_TAIL_KEEP＝2）
  ['t2', '找出問題所在，才是真正的重點。', "找出問題所在，才是真正的{$S}重點。{$E}"],
  ['t2', '重點。', '重點。'],
  ['t2', '的重點。', "的{$S}重點。{$E}"],
  ['t2', '他說：「不一定要開刀」', "他說：「不一定要{$S}開刀」{$E}"],
  ['t2', '治療時間約 15–20 分鐘。', "治療時間約 15–20 {$S}分鐘。{$E}"],
  ['t2', '請參考<a href="#">這篇文章</a>。', "請參考<a href=\"#\">這篇{$S}文章{$E}</a>。"],
  ['c2', '<h2>精準疼痛治療：先診斷再注射</h2><p>內文第一段的文字。</p>', "<h2>精準疼痛治療：先診斷再{$S}注射{$E}</h2><p>內文第一段的{$S}文字。{$E}</p>"],
  // 屬性值裡有沒跳脫的 >（實案審查抓到的）
  ['c', '<p>前面文字<a title="x>y" href="#">甲乙</a></p>', "<p>前面文{$S}字<a title=\"x>y\" href=\"#\">甲乙</a>{$E}</p>"],
  ['c', "<p>前面有比較多的文字<a title='a>b' data-j='{\"k\":\"v>w\"}' href=\"#\">連結裡面的文字比較長</a>。</p>", "<p>前面有比較多的文字<a title='a>b' data-j='{\"k\":\"v>w\"}' href=\"#\">連結裡面的文字{$S}比較長{$E}</a>。</p>"],
  ['t', '標題<span data-x="1>0">裡面有大於符號的屬性</span>後面的字', "標題<span data-x=\"1>0\">裡面有大於符號的屬性</span>後{$S}面的字{$E}"],
  // 內文裡沒跳脫的 <：不當成標籤，照常處理
  ['c', '<p>收縮壓<140時通常不需要治療</p><p>下一段也要照常處理喔</p>', "<p>收縮壓<140時通常不需{$S}要治療{$E}</p><p>下一段也要照常{$S}處理喔{$E}</p>"],
  ['t', '當 a < b 而且 b > c 的時候成立', "當 a < b 而且 b > c 的時{$S}候成立{$E}"],
  // 沒結尾的壞標籤：整段（整篇）原樣
  ['c', '<p>壞掉的<a title="沒關的引號>連結文字</a>後面的字</p><p>下一段也不處理了喔</p>', '<p>壞掉的<a title="沒關的引號>連結文字</a>後面的字</p><p>下一段也不處理了喔</p>'],
  ['t', '重要的文字<a點<140', '重要的文字<a點<140'],
  // 屬性值裡的 <br> 不算換行
  ['t', '前面的文字<a title="x<br>yz" href="#">字</a>', "前面的{$S}文字<a title=\"x<br>yz\" href=\"#\">字</a>{$E}"],
  ['t', '第一行有壞標籤<a b=\'c<br>第二行的文字也不處理', '第一行有壞標籤<a b=\'c<br>第二行的文字也不處理'],
  // script 裡的 < 不影響後面
  ['c', '<script>if (a<b) { x = "<p>不要動這一段文字</p>"; }</script><p>後面的段落照常處理</p>', "<script>if (a<b) { x = \"<p>不要動這一段文字</p>\"; }</script><p>後面的段落照{$S}常處理{$E}</p>"],
  ['c', '<style>a>b{color:red}</style><pre>if (a<b) 原樣</pre><p>後面的段落照常處理</p>', "<style>a>b{color:red}</style><pre>if (a<b) 原樣</pre><p>後面的段落照{$S}常處理{$E}</p>"],
  ['c', '<p><code>行內程式碼樣式的一段文字</code></p>', "<p><code>行內程式碼樣式的一{$S}段文字{$E}</code></p>"],
  ['c', '<p>前面<!-- 註解 -->有註解的段落不處理</p>', '<p>前面<!-- 註解 -->有註解的段落不處理</p>'],
  ['c', '<p>沒有關的段落文字<div>區塊</div>', '<p>沒有關的段落文字<div>區塊</div>'],
];
$fail = 0;
foreach ($cases as $n => [$kind, $in, $want]) {
    $got = $kind === 't' ? st_tail($in, 3) : ($kind === 'c' ? st_tail_content($in, 3) : ($kind === 't2' ? st_tail($in) : st_tail_content($in)));   // t／c＝指定 3 個字（邏輯測試），t2／c2＝預設值
    // 不變量：拿掉 span 之後跟原文一模一樣
    $strip = str_replace([$S], '', $got);
    $inv = strlen($got) === strlen($in) ? $got === $in : (str_replace($E, '', $strip) === str_replace($E, '', $in) && substr_count($got, $S) === substr_count($got, $E) - substr_count($in, $E));
    $ok = ($want === null || $got === $want) && $inv;
    if (!$ok) $fail++;
    echo ($ok ? 'ok  ' : 'FAIL'), " #$n ", $want === null ? "(只看) " : '', $got, $ok ? '' : "\n       want: $want  inv=" . (int) $inv, "\n";
}
echo $fail ? "\n$fail 個失敗\n\n" : "\n全部通過\n\n";

// ---------- 模糊測試 ----------
mt_srand(20261210);
$text = ['診', '療', '痛', '的', '重', '點', '。', '，', '：', '」', '「', ' ', 'a', 'B', '7', '&amp;', '&nbsp;', '😀', '<', '>', '"', "'", ' < 3 ', '<140', 'x>y'];
$tags = [['<strong>', '</strong>'], ['<em>', '</em>'], ['<a title="x>y" href="#">', '</a>'], ["<a data-j='{\"k\":\"v>w\"}' href='/p?a=1&amp;b=2'>", '</a>'], ['<mark class="a b">', '</mark>'], ['<code>', '</code>'], ['<sup>', '</sup>']];
function gen($depth, $text, $tags) {
    $out = ''; $n = mt_rand(0, 7);
    for ($i = 0; $i < $n; $i++) {
        $r = mt_rand(0, 9);
        if ($r < 6 || $depth > 2) { for ($k = mt_rand(1, 6); $k > 0; $k--) $out .= $text[mt_rand(0, count($text) - 1)]; }
        elseif ($r < 9) { $t = $tags[mt_rand(0, count($tags) - 1)]; $out .= $t[0] . gen($depth + 1, $text, $tags) . $t[1]; }
        else $out .= mt_rand(0, 1) ? '<br>' : '<br />';
    }
    return $out;
}
// 獨立的逐字掃描器（不用被測的 regex）：回傳標籤清單，並檢查巢狀
function scan($h) {
    $toks = []; $n = strlen($h); $i = 0;
    while ($i < $n) {
        if ($h[$i] === '<' && $i + 1 < $n && preg_match('/[a-zA-Z\/!?]/', $h[$i + 1])) {
            $j = $i + 1; $q = ''; $ok = false;
            for (; $j < $n; $j++) { $c = $h[$j]; if ($q !== '') { if ($c === $q) $q = ''; } elseif ($c === '"' || $c === "'") $q = $c; elseif ($c === '>') { $ok = true; break; } }
            if ($ok) { $toks[] = substr($h, $i, $j - $i + 1); $i = $j + 1; continue; }
        }
        $i++;
    }
    return $toks;
}
function wellformed($h) {
    $st = [];
    foreach (scan($h) as $t) {
        if (!preg_match('/^<(\/?)([a-z0-9]+)/i', $t, $m)) return false;
        $name = strtolower($m[2]); if ($name === 'br') continue;
        if ($m[1] === '/') { if (array_pop($st) !== $name) return false; } else $st[] = $name;
    }
    return !$st;
}
$N = isset($argv[1]) ? (int) $argv[1] : 150000; $bad = 0; $wrapped = 0; $skippedWf = 0;
for ($it = 0; $it < $N; $it++) {
    $in = gen(0, $text, $tags);
    $block = mt_rand(0, 2) === 0;
    $src = $block ? '<p>' . $in . '</p><ul><li>' . gen(0, $text, $tags) . '</li></ul>' : $in;
    $out = $block ? st_tail_content($src) : st_tail($src);
    if ($out !== $src) $wrapped++;
    $ok = str_replace([$S, $E], '', $out) === $src                    // 文字與原有標籤完全不變
       && substr_count($out, $S) === substr_count($out, $E);
    if ($ok && wellformed($src)) { if (!wellformed($out)) $ok = false; } elseif ($ok) $skippedWf++;
    // span 的開頭、結尾都要是掃描器認得的獨立標籤（沒有插進別的標籤裡）
    if ($ok) { $c = array_count_values(scan($out)); if (($c[$S] ?? 0) !== substr_count($out, $S)) $ok = false; }
    if (!$ok) { if ($bad++ < 5) echo "BAD\n in:  $src\n out: $out\n"; }
}
echo "模糊測試 {$N} 筆：壞 {$bad}、有加 span {$wrapped}、輸入本身不成對而略過巢狀檢查 {$skippedWf}\n";
exit(($fail || $bad) ? 1 : 0);
