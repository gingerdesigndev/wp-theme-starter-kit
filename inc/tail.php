<?php
/**
 * 段落最後幾個字不拆行（孤字）——由 functions.php §6 載入。
 *
 * 症狀：平板、手機上段落最後一行常常只剩一個字加句號（客戶一定會回報）。
 * 做法：輸出時把每一段最後 ST_TAIL_KEEP 個字連同後面的標點包進 <span class="st-tail">（style.css §3，white-space: nowrap），
 *       最後一行至少會有這麼多個字。只在輸出時加，不改資料庫裡的內容；拿掉這支檔案（和 functions.php 的 require）就還原。
 *       所有瀏覽器都有效，不靠 text-wrap。
 *
 * ⚠️ 不要另外加 CSS text-wrap: balance／pretty 來「補強」，理由見 docs/03 第八節（實案驗過，兩個都被退）。
 *
 * st_tail($html)         一個段落的「內層 HTML」（已跳脫），回傳加好 span 的 HTML。模板裡後台欄位的文字用這個：
 *                        $tail = function_exists('st_tail') ? 'st_tail' : function ($s) { return $s; };
 *                        echo $tail(esc_html($text));        ← 先跳脫、再包；不要反過來（span 會被跳脫成字）
 * st_tail_content($html) 整篇內文：找出 p／li／標題／dd／dt／figcaption 逐一交給 st_tail()。檔尾掛在 the_content。
 *
 * 不處理（原樣輸出）的情況：段落裡有圖片、表格等非行內標籤；最後幾個字跨在沒辦法整個包起來的行內標籤上；
 * 表格儲存格（不斷行的字會撐寬欄位）；details 的 summary（是 flex，多一個 span 會變成另一個 flex 子項）；
 * script／style／pre／textarea／svg／template／noscript 裡面。
 * 整篇不處理：內文有「沒跳脫的 < 接英文字母」（沒結尾的壞標籤），見 st_tail_tag_re() 的說明。
 *
 * 測試：tools/tail-test.php（邊界案例＋模糊測試），改這支檔案後跑一次，用法見該檔檔頭。
 * 來源：神經外科客戶站 2026-12-10 實案（審查＋15 萬筆模糊測試後上線），回灌起案包。
 */

if (!defined('ABSPATH') && !defined('ST_TAIL_TEST')) exit; // 安全：禁止直接存取（tools/tail-test.php 會先定義 ST_TAIL_TEST）

/**
 * 段尾保留幾個字不拆行。全站只有這一個數字：st_tail 系列的預設值都讀它，模板裡自己做的段尾處理也要讀它。
 * 2＝實案定案值（第一版 3 個字，使用者看過本機後改成 2：客戶回報的都是最後一行只剩 1 個字的情況）。
 * 起案.sh 只換小寫的 st_／st-，這個常數名起案後維持 ST_TAIL_KEEP，不影響功能。
 */
if (!defined('ST_TAIL_KEEP')) define('ST_TAIL_KEEP', 2);

/**
 * 一個 HTML 標籤的 regex 片段（不含分隔符號），切內文用。兩個重點（實案審查時抓到的）：
 *  - 看引號：屬性值裡沒跳脫的 >（<a title="x>y">、data-* 裡的 JSON）不當成標籤結尾，否則 span 會插進標籤裡面。
 *  - < 後面要接英文字母、/、!、? 才算標籤：內文裡的「收縮壓<140」不會被當成標籤開頭。
 * 全部用佔有量詞，不回溯。
 * 切完以後，文字格裡如果還有「< 接英文字母、/、!、?」（st_tail_broken_re），代表內文有沒結尾的壞標籤——瀏覽器會把它後面的東西
 * 吃進標籤裡，這時插 span 可能被吃掉一半，所以整段（整篇）原樣輸出，不處理。
 */
if (!function_exists('st_tail_tag_re')) {
    function st_tail_tag_re() {
        return '<(?=[a-zA-Z\/!?])(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>';
    }
}

if (!function_exists('st_tail_broken_re')) {
    function st_tail_broken_re() { return '/<[a-zA-Z\/!?]/'; }
}

/** 行內標籤白名單：段落裡只有這些才處理 */
if (!function_exists('st_tail_inline_tags')) {
    function st_tail_inline_tags() {
        return ['a', 'strong', 'b', 'em', 'i', 'span', 'mark', 'u', 's', 'del', 'ins', 'sub', 'sup', 'small', 'abbr', 'cite', 'q', 'code', 'kbd', 'br', 'wbr'];
    }
}

/**
 * 一行（沒有 <br>）的最後 $keep 個字＋標點包進不斷行的 span。
 * 「字」＝文字或數字（\p{L}\p{N}）；標點、空白、符號、HTML 實體不算，但會一起包進去。
 */
if (!function_exists('st_tail_line')) {
    function st_tail_line($html, $keep = ST_TAIL_KEEP) {
        if (strpos($html, 'st-tail') !== false) return $html;   // 已經處理過
        $tok = preg_split('/(' . st_tail_tag_re() . ')/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);   // 偶數格＝文字、奇數格＝標籤
        if ($tok === false) return $html;
        $n      = count($tok);
        for ($i = 0; $i < $n; $i += 2) if (preg_match(st_tail_broken_re(), $tok[$i])) return $html;   // 有沒結尾的壞標籤
        $allow  = st_tail_inline_tags();
        $unit   = '/&(?:#[0-9]+|#x[0-9a-f]+|[a-z][a-z0-9]*);|\X/iu';   // 一個實體或一個字（含組合字）當一格
        $real   = '/^[\p{L}\p{N}]/u';
        $name   = function ($tag) { return preg_match('/^<\/?([a-z][a-z0-9]*)/i', $tag, $m) ? strtolower($m[1]) : ''; };
        $is_end = function ($tag) { return strncmp($tag, '</', 2) === 0; };
        $is_void = function ($tag) use ($name) { return in_array($name($tag), ['br', 'wbr'], true) || substr($tag, -2) === '/>'; };

        // 1. 從尾巴往回數 $keep 個字，$si／$sj＝起點在第幾格文字的第幾個字
        $units = []; $si = $sj = null; $need = $keep; $len = 0;
        for ($i = $n - 1; $i >= 0 && $si === null; $i--) {
            if ($i % 2) {
                if (!in_array($name($tok[$i]), $allow, true)) return $html;   // 尾巴碰到非行內標籤
                continue;
            }
            if ($tok[$i] === '') continue;
            if (!preg_match_all($unit, $tok[$i], $m)) return $html;   // 不是合法 UTF-8 等
            $units[$i] = $m[0];
            for ($j = count($m[0]) - 1; $j >= 0; $j--) {
                $len++;
                if (preg_match($real, $m[0][$j]) && --$need === 0) { $si = $i; $sj = $j; break; }
            }
        }
        if ($si === null) return $html;   // 整行不到 $keep 個字
        // 起點落在英數字串中間：退到字串開頭，不把一個英文字或數字切開
        while ($sj > 0 && preg_match('/^[A-Za-z0-9]$/', $units[$si][$sj]) && preg_match('/^[A-Za-z0-9]$/', $units[$si][$sj - 1])) { $sj--; $len++; }
        if ($len > $keep + 12) return $html;   // 不斷行的部分太長（長英文字、一串標點）會撐破窄版面
        // 起點前面沒有字（整行就這麼短）：不用包
        $before = false;
        for ($j = $sj - 1; $j >= 0 && !$before; $j--) $before = (bool) preg_match($real, $units[$si][$j]);
        for ($i = $si - 2; $i >= 0 && !$before; $i -= 2) $before = (bool) preg_match('/[\p{L}\p{N}]/u', $tok[$i]);
        if (!$before) return $html;

        $open  = '<span class="st-tail">';
        $split = function () use (&$tok, $units, $si, $sj, $open) {
            $tok[$si] = implode('', array_slice($units[$si], 0, $sj)) . $open . implode('', array_slice($units[$si], $sj));
        };

        // 2. 起點之後的標籤：平衡就整段包；起點在某個行內標籤裡面（先遇到它的結束標籤）另外處理
        $depth = 0; $close_at = null;
        for ($k = $si + 1; $k < $n; $k += 2) {
            if ($is_end($tok[$k])) { if (--$depth < 0) { $close_at = $k; break; } }
            elseif (!$is_void($tok[$k])) $depth++;
        }
        if ($close_at === null) {
            if ($depth !== 0) return $html;   // 起點之後有沒關的標籤
            $split();
            return implode('', $tok) . '</span>';
        }
        // 結束標籤後面只剩標點：包到結束標籤前面就好（句號不會被排到行首，會自己跟上來）
        $rest = '';
        for ($k = $close_at + 1; $k < $n; $k += 2) $rest .= $tok[$k];
        if (!preg_match('/[\p{L}\p{N}]/u', $rest)) {
            $split();
            $tok[$close_at] = '</span>' . $tok[$close_at];
            return implode('', $tok);
        }
        // 結束標籤後面還有字（例：<strong>重</strong>要性。）：往回找到它的開始標籤，短的話整個標籤一起包
        $d = 0; $open_at = null;
        for ($k = $si - 1; $k >= 0; $k -= 2) {
            if ($is_void($tok[$k])) continue;
            if ($is_end($tok[$k])) { $d++; continue; }
            if ($d === 0) { $open_at = $k; break; }
            $d--;
        }
        if ($open_at === null) return $html;
        $depth = 0; $len = 0;
        for ($k = $open_at; $k < $n; $k++) {
            if ($k % 2 === 0) { $len += preg_match_all($unit, $tok[$k]); continue; }
            if (!in_array($name($tok[$k]), $allow, true)) return $html;
            if ($is_void($tok[$k])) continue;
            $depth += $is_end($tok[$k]) ? -1 : 1;
            if ($depth < 0) return $html;
        }
        if ($depth !== 0 || $len > $keep + 12) return $html;
        $tok[$open_at] = $open . $tok[$open_at];
        return implode('', $tok) . '</span>';
    }
}

/** 一個段落的內層 HTML：<br> 分開的每一行各自處理（強制換行前的那一行一樣會掉孤字） */
if (!function_exists('st_tail')) {
    function st_tail($html, $keep = ST_TAIL_KEEP) {
        $html = (string) $html;
        if ($html === '' || $keep < 1) return $html;
        $tok = preg_split('/(' . st_tail_tag_re() . ')/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);   // 偶數格＝文字、奇數格＝標籤
        if ($tok === false) return $html;
        // 壞標籤要看整段，不能一行一行看：它會把後面幾行的東西一起吃進去
        foreach ($tok as $i => $t) if ($i % 2 === 0 && preg_match(st_tail_broken_re(), $t)) return $html;
        $out = ''; $line = '';
        foreach ($tok as $i => $t) {
            if ($i % 2 && preg_match('/^<br\b/i', $t)) { $out .= st_tail_line($line, $keep) . $t; $line = ''; }
            else $line .= $t;
        }
        return $out . st_tail_line($line, $keep);
    }
}

/** 整篇內文：只處理「裡面全是文字和行內標籤」的 p／li／標題／dd／dt／figcaption，其餘原樣 */
if (!function_exists('st_tail_content')) {
    function st_tail_content($html, $keep = ST_TAIL_KEEP) {
        $html = (string) $html;
        if ($html === '' || strpos($html, '<') === false) return $html;
        $targets = ['p', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'dd', 'dt', 'figcaption'];
        $raw     = ['script', 'style', 'pre', 'textarea', 'svg', 'template', 'noscript'];   // 裡面的東西一律不碰
        // 偶數格＝文字、奇數格＝註解、一整塊 script／style／pre…（從開始標籤到結束標籤，裡面的 < 不會被當成標籤）、或一個標籤
        $whole = implode('|', array_map(function ($t) { return '<' . $t . '\b.*?<\/' . $t . '\s*>'; }, $raw));
        $tok   = preg_split('/(<!--.*?-->|' . $whole . '|' . st_tail_tag_re() . ')/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($tok === false) return $html;
        $n = count($tok);
        for ($i = 0; $i < $n; $i += 2) if (preg_match(st_tail_broken_re(), $tok[$i])) return $html;   // 有沒結尾的壞標籤：整篇不處理
        $allow = st_tail_inline_tags();
        $open = null; $open_name = ''; $skip = '';
        for ($i = 1; $i < $n; $i += 2) {
            if (!preg_match('/^<(\/?)([a-z][a-z0-9]*)/i', $tok[$i], $m)) { $open = null; continue; }   // 註解等
            $end = $m[1] === '/'; $name = strtolower($m[2]);
            if ($skip !== '') { if ($end && $name === $skip) $skip = ''; continue; }
            if (!$end && in_array($name, $raw, true)) {   // 一整塊（已經含結束標籤）直接跳過；沒有結束標籤的，後面全部不碰
                if (!preg_match('/<\/' . $name . '\s*>$/i', $tok[$i])) $skip = $name;
                $open = null;
                continue;
            }
            if ($open !== null) {
                if ($end && $name === $open_name) {
                    $inner = implode('', array_slice($tok, $open + 1, $i - $open - 1));
                    $tok[$open + 1] = st_tail($inner, $keep);
                    for ($k = $open + 2; $k < $i; $k++) $tok[$k] = '';
                    $open = null;
                    continue;
                }
                if (in_array($name, $allow, true)) continue;
                // 清單項目裡接著巢狀清單：前面那段文字自己是一行，照樣處理
                if (!$end && $open_name === 'li' && ($name === 'ul' || $name === 'ol')) {
                    $inner = implode('', array_slice($tok, $open + 1, $i - $open - 1));
                    $tok[$open + 1] = st_tail($inner, $keep);
                    for ($k = $open + 2; $k < $i; $k++) $tok[$k] = '';
                }
                $open = null;   // 裡面有非行內標籤（巢狀清單、圖片…）：放棄這一塊，往下看這個標籤自己是不是目標
            }
            if (!$end && in_array($name, $targets, true)) { $open = $i; $open_name = $name; }
        }
        return implode('', $tok);
    }
}

/* 前台文章內文（single.php、page.php 等所有 the_content）。優先序 20：排在 do_blocks(9)、wpautop(10) 之後，<p> 已經產生。
   摘要是從內文剝標籤來的、RSS 和 REST 是給別的程式讀的，都不加。 */
add_filter('the_content', function ($html) {
    if (is_admin() || is_feed() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || doing_filter('get_the_excerpt')) return $html;
    return st_tail_content($html);
}, 20);
