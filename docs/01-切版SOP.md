# 切版 SOP

> 讀完這份約 14 分鐘。這份講的是「拿到一個 Figma 區塊 → 切出可用的
> `template-parts/*.php` + CSS」的完整流程。
>
> 本主題**沒有編輯器**（古典 PHP 模板 + ACF，不是 Gutenberg），所以這份的核心
> 判準跟切出可在編輯器裡點改的版面區塊不一樣：客戶改版面靠的是後台的 ACF 欄位，
> 不是在編輯器裡點。切之前先確認這件事，再往下讀。

---

## 第零個判斷：這在 WordPress 裡是「一頁」還是「一類」？

設計稿上看起來是「一頁」的東西，本質可能是 WordPress 的**彙整頁**——文章總覽、
案例列表、分類頁、標籤頁、搜尋結果、單篇文章的內頁，全都是「一類」不是「一頁」。

是「一類」就做成對應的模板檔（`category.php`、`archive.php`、`single.php`），
所有同類頁面自動套用同一個版面——**一次做完**。實際發生過的例子：某個「文章總覽」
設計稿做成 `category.php` 之後，兩個主分類加十幾個子分類的頁面全部同時完成，
原本以為要切很多次的東西一次收工。

反過來，把「一類」當成單頁切，會為同一個版面重複切好幾次，日後改一處還要記得
改很多處。**開切之前先問這一句，判斷錯的代價是整倍數的重工。**

---

## 核心決策：ACF 欄位 vs 寫死在 PHP

**每切一塊之前先決定這個。決定錯了，客戶交件後第一件事就是回頭要求「這裡可以自己改嗎」。**

沒有編輯器，所以省事的做法是整塊內容通通寫死在 `template-parts/*.php` 裡——但代價
是客戶一個字都改不了，要改就得回頭找工程師動程式碼。

| 用 **ACF 欄位** | **寫死在 PHP** |
|---|---|
| 客戶會想自己改的文案、圖片、CTA 連結 | 純裝飾、結構性文字、設計稿烤進圖裡的內容 |
| ✅ 後台可改 | ❌ 要改就得動程式碼 |
| ❌ 每個欄位都要建、要寫回退值 | ✅ 快 |

**判準**：

- **文字內容為主 → ACF。** 客戶一定會想改文案，這是他們最常改的東西。
  範例：一塊「標題＋內文＋圖片」的介紹區（下面第 4 步的 `section-intro.php`），
  三樣都開成 ACF 欄位，模板用 `st_opt()` 讀。
- **純圖片、無文字 → 寫死。** 設計稿的裝飾圖、Logo 花紋這類沒有可改文字的元素，
  接 ACF 只是徒增一個「客戶永遠不會用到」的欄位。
- **重複結構（卡片列表這類）→ ACF 的 Repeater 欄位。** 範例：團隊成員區開一個
  `team` repeater，子欄位 `name` / `role` / `photo`，客戶自己增減人數。
- **分不清時，問的是「這塊內容日後會不會增加」，不是看設計稿現在長什麼樣。**
  設計稿定稿前常用佔位內容（同一組圖文複製三次充當卡片列），照著佔位內容判斷
  會誤判成「什麼都要開欄位」。會隨時間累積的（案例、證書、團隊成員、演講紀錄）
  → ACF；已經定稿、之後不太會變的宣言式文字 → 寫死。實際發生過：照佔位內容
  把幾乎整頁都開成欄位，設計稿定稿後客戶重新指定，一半改回寫死。
  改回寫死時**記得把對應的 ACF 欄位一併移除**——留著的話，客戶會在後台看到
  一批「填了也不生效」的欄位，比沒有欄位更糟。

### Repeater 的取捨要講出來，並留好演進路徑

Repeater 欄位＝客戶能在後台自己增減列數，比 PHP 陣列更彈性，但欄位數一多、
後台編輯介面會變得不好逛（尤其每列有多個子欄位時）。這個取捨要主動告訴客戶，
別默默決定。

如果那批內容之後會長期大量增減（例如超過十幾筆的案例、文章式的內容），
標準演進路徑是 **Repeater → 自訂內容類型（CPT）**：先用 Repeater 快速切出版面，
之後把資料搬到 CPT，`template-parts` 檔案改成跑 `WP_Query`，版面完全不用動。

切的時候在 docblock 標明現況與意圖，例如：
> 卡片資料：目前是 ACF Repeater，集中在「網站設定」一個畫面編輯；筆數如果之後
> 長到十幾筆以上，可改為自訂內容類型（CPT），版面不用動

---

## 流程

### 1. 從 Figma 取得 node

新手工程師最常卡在這一步——他知道要「把設計稿給 AI」，但不知道要給的是
**Dev Mode 連結**，不是截圖或口頭描述。拿不到連結就先教他這四步：

1. 在 Figma 點選要切的**那一個 frame／區塊**（看左側圖層面板確認選對層，
   選到整個 page 會讓範圍過大）
2. 按右上角藍色的 **Share**
3. 選 **Copy link to selection**——網址要帶 `?node-id=...`。
   面板裡沒有 Dev Mode 選項的話，先按右上角 `</>` 切到 Dev Mode 再複製
4. 把連結貼給 AI，說「切這塊」

兩條紀律：

- **沒有連結不要開始切。** 憑截圖或口頭描述做出來的版面，尺寸、間距、色票
  沒有一項對得上設計稿，返工比重做還久。
- **Figma MCP 沒接上時要直說讀不到**，不要照檔名或節點名猜版面。

#### 偵測到沒連上 Figma MCP，先帶他接好再切

以下與 `AGENTS.md`「使用者沒給你 Figma 連結時，這樣引導他」一節內容一致——
**以 `AGENTS.md` 為準**，這裡是給人看的展開版。

**怎麼判斷**：工具清單裡沒有 `get_design_context` / `get_screenshot` /
`get_variable_defs` 這一組——那就是沒接上；或是有工具但呼叫回授權錯誤。

這時候停下來，不要用截圖硬切，先照下面帶他接：

**路線 A：Figma 本機 Dev Mode MCP**（大多數情況用這條）

1. 開 **Figma 桌面版**（瀏覽器版不行）
2. **Figma 選單 → Preferences**，找到 MCP server 相關選項並開啟
3. 本機會起一個伺服器：`http://127.0.0.1:3845/mcp`
4. 在專案資料夾裡執行：
   ```bash
   claude mcp add --transport http figma http://127.0.0.1:3845/mcp
   ```
5. 重開 Claude Code，跑 `claude mcp list`，`figma` 要顯示 **Connected**

**路線 B：claude.ai 的 Figma 連接器（OAuth）**

OAuth 需要互動視窗，**非互動 session 跑不起來**——遇到就請使用者自己去
claude.ai 的連接器設定完成授權，**不要向他索取授權碼或 token**。

**接好之後怎麼確認真的通了**：請他再貼一次 Dev Mode 連結，呼叫
`get_design_context`。拿得到圖層結構與尺寸才算通；只拿到網址回音不算。

三個常見卡點：Figma 桌面版被關掉（重開就好）、帳號席次不足看不到 Dev Mode
（要他自己去開通）、連結指向的檔案他沒有存取權（換一份他有權限的檔案測）。

#### AI 這邊要做的事

> ⚠️ **抓取這一步先讀 `~/.claude/skills/design-capture-traps/SKILL.md`**——
> 如果你在野薑的機器上。裡面的陷阱**都不會報錯**，已知後果是整段區塊漏做，
> 審查才發現。讀不到這份的話，最關鍵的三條先記住：
> 1. `get_design_context` 對大節點會在字數上限**靜默截斷**——後果：截斷點看起來
>    就像正常結尾，你會漏做最後一段
> 2. `get_metadata` 對大節點有回應大小上限，**重試不會成功**——後果：白白卡住，
>    以為是節點本身有問題
> 3. **節點名稱猜不出圖片內容**（`Group 1203` 這類流水號）——後果：內容判斷出錯，
>    務必打開圖片本身確認再描述

接上之後依序呼叫：

- `get_design_context` — 拿結構、尺寸、樣式、以及**素材的下載 URL**
- `get_screenshot` — 拿視覺對照（切完比對用）
- `get_variable_defs` — 拿設計變數（顏色／間距），對 tokens 用

**拿到的定位是 `inset` 百分比時，先反推 frame 高度**：找一個已知像素尺寸的
元素（通常是某個素材檔的 `width`/`height`），用它佔的百分比反推。例：卡片素材
370×410、inset 顯示它佔 frame 高 53.95% → frame 高 = 410 ÷ 0.5395 ≈ 760。
解出 frame 高之後，所有元素的絕對座標與間距就都算得出來；同一份設計稿的
各個 frame 高度通常一致，解一次全頁適用。

**先看整體再看細節**：確認這塊是滿版（100vw）還是內容寬（走 `.st-wrap`），
這決定 CSS 的骨架。

### 2. 對 design tokens，不要硬編

**切版前先讀 `design-system.md`**，看已經有哪些 token。

- Figma 的色票對到既有 token（如 `--color-accent`）→ 直接引用
- 真的是新顏色 → 在 `:root` 加一個 token，**並同步寫進 `design-system.md`**
- **不要在 template-part 或 CSS 裡硬編色碼**——那是之後全站改色時的地獄

間距同理：本包用 8 倍數查表（`--space-2`=8、`--space-4`=16……）。看
`design-system.md` 已填的是什麼就用什麼，不要另開一套。

### 3. 抓素材

從 `get_design_context` 拿到 asset URL，下載到 `assets/img/`。

**⚠️ Figma 匯出的圖常常大得離譜**——實際踩過：卡片照片匯出是 3230×4096，
版面上只顯示 310px 寬。整包 assets 一度累積到 147MB。

**匯出 banner／底圖時，只匯「不含文字」的圖層**：在 Figma 選底下那塊
Rectangle（或圖片圖層）單獨匯出，文字交給 HTML 排。把整個 frame 連字一起匯出，
圖裡烤死的字會跟 `<h1>` 疊成兩層重複的字——而且兩層字疊在一起乍看只是
「比較粗」，實案是上線一段時間才被抓到。

**規則**：下載後先確認尺寸，用 `sips` 縮到**顯示寬度的 ~2x**（retina）：

```bash
sips -Z 640 assets/img/foo.jpg                          # 縮到最長邊 640
sips -g pixelWidth -g pixelHeight assets/img/foo.jpg    # 確認
```

**素材不到 2x 就回報，不要放大**——原始檔比顯示尺寸的 2x 還小時，放大只是
假解析度：更糊、檔案還更大。跟設計師要高解析度或向量檔，要不到就如實交付並註記。

**自己做的圖也一樣，作圖當下就輸出 2x**——預設精選圖、文章精選圖、AI 作圖、封面圖卡
都算，不要照卡片尺寸只出 600×400。做法：

1. 先查這張圖在全站**最大的顯示寬度**，不是只看列表卡片。同一張精選圖在卡片上
   可能只有 373px，在文章頁頂端卻放到 850px。
2. 輸出寬度至少是最大顯示寬度的 2 倍。**3:2 精選圖一律用 1800×1200 的 WebP**，
   檔案約 350KB 以內。
3. AI 產圖或原始檔不夠大就重新產、重新輸出，不要把小圖放大充數。
4. 檔名不要帶尺寸（`-600x400`），那是 WordPress 縮圖的命名格式，會混淆。

例外：og 分享圖固定 1200×630，不用加倍。

**SVG 先打開內容再決定當不當素材**，不要看檔名猜——一半以上的「圖」其實用 CSS
畫更好維護（實測 12 個 SVG 只有 2 個真的需要當素材）：

| SVG 實際內容 | 處理方式 |
|---|---|
| 純矩形／圓角矩形／單色 | CSS `background` + `border-radius` |
| 1px 線段 | CSS `border` 或 `::before` |
| 半透明遮罩矩形 | CSS `rgba()` 疊層 |
| 線性漸層矩形 | 抽出 stop 值換成 `linear-gradient()` |
| **真的圖形（圖示、logo）** | **一定要用匯出的素材，不要自己畫** |

漸層換算要注意外層的 `fill-opacity` 會再乘一次（例：`黑 0.7` × 外層
`fill-opacity: 0.86` → `rgba(0,0,0,0.602)`）。

**留白要裁素材本身，不要照抄設計稿的 CSS 裁切**——Figma 匯出的 logo 四周常有
大量留白，設計稿是用 `top:-100%`、`h:312.5%` 這種絕對裁切蓋掉的，照抄在 RWD 下
必壞。自動裁留白要分四種底處理，判斷分支走錯會**靜默失敗**：透明底（取 alpha
的 bbox）、白底（跟純白比差異）、palette 模式帶透明（先 `convert("RGBA")` 再取
alpha，否則走錯分支）、半透明近白底（前兩種都失效，要「alpha > 門檻**且**顏色
不是近白」逐像素找）。

**裁切與縮放的順序：原始解析度裁切 → 最後只縮一次（LANCZOS）到目標尺寸。**
先縮再裁會重取樣兩次，白白掉畫質。

**機器沒有 cwebp／ImageMagick 時**（`sips` 也不支援 WebP 輸出），整批的
裁切→縮放→WebP 用 Python + Pillow 寫成一支腳本一次跑完——順便把權限確認
壓成一次（見 `AGENTS.md`「減少權限確認的做法」）。

### 4. 寫 template-part

檔案放 `template-parts/section-<名字>.php`，在要用的模板檔（如
`front-page.php`）裡用 `get_template_part('template-parts/section', '<名字>')`
掛上——這一步是古典主題自己接版面的方式，沒有自動註冊這回事，掛哪個模板檔、
掛在第幾個位置都要自己寫清楚，順序就是前台輸出的順序。

參考（`front-page.php` 出廠只有 `get_header()`／`get_footer()`，區塊照設計稿
由上往下一行一行加在兩者之間）：

```php
get_header();

get_template_part('template-parts/section', 'intro');   // 第 1 塊：介紹
get_template_part('template-parts/section', 'team');    // 第 2 塊：團隊成員

get_footer();
```

一支完整的 template-part 長這樣（虛構的 `template-parts/section-intro.php`，
欄位 `intro_title`／`intro_body`／`intro_image` 要先照 `docs/02-ACF規範.md` 建好）：

```php
<?php
/**
 * 區塊：首頁介紹
 *
 * 結構：左圖右文——圖片 + 標題 + 內文
 * 沿用：.st-wrap（內容開版）
 * 維護：文案與圖片在後台「網站設定 → 介紹」，改字不用動程式碼
 * TODO：Figma 上的裝飾線條尚未實作（刻意略過，非漏做）
 */
if (!defined('ABSPATH')) exit;

$title = st_opt('intro_title');
$body  = st_opt('intro_body');
$image = st_opt('intro_image');

// 標題是這一區的必要條件；用 trim() 擋掉後台誤打的空白。沒有標題 → 整區不輸出。
if (trim((string) $title) === '') return;
?>
<section class="st-intro">
  <div class="st-wrap st-intro__inner">
    <?php if (!empty($image['url'])) : ?>
      <img class="st-intro__img"
           src="<?php echo esc_url($image['url']); ?>"
           alt="<?php echo esc_attr($image['alt'] ?? ''); ?>"
           width="<?php echo (int) ($image['width'] ?? 0); ?>"
           height="<?php echo (int) ($image['height'] ?? 0); ?>"
           loading="lazy" />
    <?php endif; ?>
    <h2 class="st-intro__title"><?php echo esc_html($title); ?></h2>
    <?php if (trim((string) $body) !== '') : ?>
      <p class="st-intro__body"><?php echo esc_html($body); ?></p>
    <?php endif; ?>
  </div>
</section>
```

docblock 必寫四件事：

1. **這塊是什麼**、結構長怎樣
2. **沿用了什麼**（哪些共用 class／token），讓人知道改動的連帶影響
3. **維護方式**：客戶要在後台哪個畫面改文案／換圖
4. **Figma 上略過了什麼**。誠實寫，不寫的話之後沒人知道是漏做還是刻意不做

必守的細節（上面的 `section-intro.php` 範例全部照做了）：

- `if (!defined('ABSPATH')) exit;` 開頭
- 讀值一律走 `st_opt()`，不要直接呼叫 `get_field()`（ACF 被停用時
  `get_field()` 不存在，直接呼叫會整站白畫面，見 `docs/02-ACF規範.md`）
- 圖片路徑走 `get_stylesheet_directory_uri()`，不要寫死 URL
- **站內連結一律用 `home_url('/路徑/')` 組**，不要寫死網域（換環境就斷），
  也不要用頁面 ID 組連結——**同一個頁面在本機與正式站的 ID 幾乎必然不同**
  （兩邊各自建立資料列、各排各的編號），照 ID 組的連結換環境會指到別的東西
- 逸出：`esc_url()` / `esc_attr()` / `esc_html()`，一個都不能少
- `<img>` 要有 `width` / `height`（避免 CLS），非首屏加 `loading="lazy"`
- **CSS 給 `<img>` 寫 `width:100%` 搭 `aspect-ratio` 時，必須補 `height:auto`。**
  HTML 的 `width`/`height` 屬性是低優先度宣告：CSS 蓋掉了 `width`、卻沒人宣告
  `height` 時，`height` 屬性會生效成一個定值高度——而依 CSS 規範，`aspect-ratio`
  只在寬高至少一軸為 `auto` 時才參與計算，兩軸皆定值時**它整條失效**，圖片會照
  原圖畫素高撐開、再被 `object-fit:cover` 裁成非設計意圖的構圖。這個 bug 版面
  量測、元素 rect 掃描、PHP 錯誤掃描全都測不到（版面沒溢出、DOM 幾何自洽），
  只有拿實作截圖對設計稿才看得出來——實案：一頁裡二十幾張圖幾乎全部中招，
  連續多輪審查都沒抓到。驗法：量 `getBoundingClientRect().height` 是否等於
  「實際寬 ÷ aspect-ratio」，不等就是 aspect-ratio 沒生效
- **沒資料就 `return`，整區不輸出**——空殼區塊比沒有區塊更糟。用 `trim()` 判斷
  文字欄位而不是直接判真值，避免編輯在後台誤打一個空白鍵就矇混過關

### 5. 寫 CSS

命名 BEM-like，前綴沿用專案既有的 `.st-`（起案後 `起案.sh` 會換成客戶專屬前綴）：
`.st-intro` / `.st-intro__title` / `.st-card__thumb`。**元件規則本身不要加
`.site-main` 前綴**——`style.css` 裡的元件（`.st-archive`、`.st-card` 等）全都是
裸的 `.st-xxx`，加了前綴會產生比既有元件高一級的選擇器，破壞既有的優先權。
`.site-main` 目前唯一的規則是 `overflow-x: clip`，只有下面「滿版做法」需要它
當滾動容器時才會出現在選擇器裡。

滿版做法與防水平捲動：

```css
.site-main .st-intro{ width:100vw; max-width:100vw; margin-inline:calc(50% - 50vw); }
.site-main{ overflow-x:clip; }
```

**tab／手風琴雙模式的省事解**：同一塊內容桌機要 tab、窄寬要手風琴時，不要寫
兩套結構。DOM 用「pill、panel 交錯的一維序列」，桌機用 grid 顯式定位把 pill 拉成
一排、panel 放進內容區；窄寬讓 grid 退回文流，pill 與 panel 上下交錯＝天然的
手風琴。同一份 DOM、同一段 JS，兩種模式只差 CSS 佈局。

**單頁專屬樣式要拆檔時（頁數多了之後的做法）**：出廠骨架只有一支 `style.css`；
頁數多起來、或多人平行切版時，會需要把單頁樣式拆成一頁一檔（例如
`assets/css/pages/*.css`）。這時 enqueue 的對應鍵要用 `get_page_template_slug()`
取得的**模板檔名**，不要用頁面 slug——中文站的頁面 slug 常是中文，會被 URL 編碼
成 `%e4%bb…` 這種字串，既對不到檔案、也沒辦法當檔名進 git；模板檔名跟 slug、
跟語言都脫鉤，客戶日後把 slug 改掉也不受影響。前提：頁面要在後台
「頁面屬性 → 範本」**明確指派過**模板——靠 WordPress 模板階層（`page-{slug}.php`）
自動命中的頁面，`get_page_template_slug()` 回空字串，不會掛到對應 CSS。

### 6. 同步 `design-system.md`（硬性規則）

改了 CSS／PHP 就要更新這份，文件與程式碼是一體的：

- 新 token → 顏色／間距表
- 新元件 → 元件章節，寫清楚 class 結構與 RWD 行為
- 新模板檔或新區塊 → 模板檔章節
- 略過的東西 → 一併記錄，不要讓下一個人以為「沒寫到就是沒有」

### 7. 驗證

1. **重載 PHP**：`kill -USR2 "$(pgrep -f 'php-fpm: master' | head -1)"`。
   不重載會被 opcache 餵舊碼，你會開始修一個不存在的 bug。
2. **開真實瀏覽器**看，不要用 headless 截圖下結論——滿版 `100vw` 元素在
   headless 環境會依視窗高度算繪出錯（header 憑空消失之類），真實瀏覽器
   完全正常。
3. **跟 Figma 截圖並排比對**（`get_screenshot` 拿設計稿）。

   > ⚠️ 要用 headless Chrome 截圖或量 RWD 寬度的話，**先讀
   > `~/.claude/skills/design-capture-traps/SKILL.md`**——如果你在野薑的機器上。
   > 這幾條**都不會報錯**，讀不到這份的話先記住最關鍵的三條：
   > 1. CDP 截圖帶裁切區在大尺寸下**會回傳壞圖**——後果：大部分全白，誤判
   >    版面壞掉
   > 2. `overflow-x:clip` 讓水平捲動量測**測不到溢出**——後果：量測回報通過，
   >    畫面其實被裁掉或跑版
   > 3. 進場動畫會讓截圖**整塊空白**——後果：誤以為區塊沒做出來，其實只是
   >    還沒觸發顯示

4. **清空 ACF 值再看一次**，確認「沒資料時整區不輸出」真的成立——不是回退值
   剛好長得跟設計稿一樣就當作接通了（回退值＝真實值時，光看前台無法證明
   欄位真的接上，見 `docs/02-ACF規範.md` 第三節）。

5. **量測結果跟預期不符時，先懷疑量測方法，再懷疑版面。** 單一專案裡
   犯過三次、每次都白白多花一輪往返的三種：

   | 錯誤方法 | 為什麼錯 | 正確方法 |
   |---|---|---|
   | 用 `top` 相同判斷同一列 | 垂直置中時高度不同、top 自然不同 | 看 `left`／格線欄位，或用區間重疊 |
   | 比 `<img>` 盒子比例判斷變形 | `object-fit: contain` 下盒子 ≠ 繪製區 | 算實際繪製尺寸 |
   | 用 `scrollWidth` 量文字自然寬度 | 已換行時它就等於容器寬 | 先 `white-space: nowrap` 再量 |

6. **至少測三個寬度，每個都查橫向捲軸**
   （`document.documentElement.scrollWidth > clientWidth`；注意
   `overflow-x: clip` 會讓這個判準測不到容器內的溢出，見
   `docs/05-踩坑清單.md`「負向測試的探針」一條）：

   | 寬度 | 為什麼 |
   |---|---|
   | 1440 | 設計基準，數值要精準命中 |
   | 768 | **最擠的斷點**，最容易壞 |
   | 320 | 最窄，看會不會溢出 |

7. **兩個引擎都量，不要只在 Chromium 上下結論。** 客戶端有 iPhone，WebKit 對 grid `1fr`、
   `margin-inline:auto`、`@container` 的算法跟 Chromium 不同，「Chromium 六寬度全 PASS、
   iPhone 右邊破出視窗」是實際發生過的事（寫法見 `docs/03-樣式與設計系統.md` 第七節）。
   起案包附了 Playwright WebKit 工具，第一次 `cd tools && npm install && npx playwright install webkit`：

   ```bash
   node tools/webkit-overflow.mjs http://<站>.local/<頁>/ --engine=both --widths=320,375,414
   node tools/webkit-measure.mjs  http://<站>.local/<頁>/ --width=375 ".st-card__photo" ".st-card__name"
   node tools/webkit-shot.mjs     http://<站>.local/<頁>/ --width=375 --engine=both --out=/tmp/<頁>.png
   ```

   `--engine=both` 會把**只在 WebKit 溢出**的元素單列出來，那些就是 iOS 專屬問題的第一嫌疑。
   它抓得到引擎差異，抓不到舊 iOS 版本差異（停在 iOS 16 的機器），那還是要實機。
   切完的頁交審時照 `docs/07-審查清單.md`；新頁屬 2 級。

---

## 三條切版規範（多頁專案上被驗證過，不能省）

沒有這三條，多人或多頁時版面一定會發散——不是「可能」，是「一定」。

### a) section 之間的垂直節奏要有預設值

沒有預設值時，兩個互不知情的人會對同一頁的 section 間距給出不同答案（實例：
64/32、64/96、96/96 混在同一頁，肉眼看得出斷面不一致）。

→ 定一個預設：本包用 `--space-24`（96px）。

**要偏離預設，必須拿設計稿量出證據**——逐一比較「上一個 section 底邊」到
「下一個 section 標題頂邊」的 y 座標差，並把量測依據（node id、量到的數字、
結論）寫進 `design-system.md`。不要讓下一個人只看到一個孤立的
`padding-block` 值，卻不知道背後有沒有量過。

### b) 頁面專屬的 CSS class 一律加頁面前綴

命名成 `.st-<頁面>-<元件>`。裸元件名遲早撞名——**不是會不會，是第幾頁會
撞上**。而且撞名是安靜的：兩份頁面 CSS 各自只在自己頁面生效，問題不會
馬上炸，會變成「改 A 頁以為只影響 A 頁，其實 B 頁也在用同一個名字」。

### c) 共用元件的晉升判準：第二個頁面需要它時才抽出來

- 抽的時候共用宣告寫一次，會變的值包成自訂屬性給預設值，**不要複製整組宣告**
- 判準：**格線怎麼排、順序反轉、字體間距＝結構 → 抽共用；單張圖的
  `aspect-ratio`＝內容尺寸 → 留頁面**
- **純文字排版的重複不觸發晉升**（字級／字重／顏色這類組合逐區塊各自宣告是
  既有做法，不是缺陷）
- 晉升是對已上線頁面的重構，**驗收是視覺零變化（逐區塊截圖比對），不是
  「看起來差不多」**

---

## 命名速查

| 對象 | 慣例 | 範例 |
|---|---|---|
| template-part 檔名 | `section-<名字>.php` | `section-intro.php` |
| 掛上模板 | `get_template_part('template-parts/section', '<名字>')` | `get_template_part('template-parts/section', 'intro')` |
| 區塊根 | `.<prefix>-<name>` | `.st-intro` |
| 區塊元素 | `.<prefix>-<name>__<el>` | `.st-intro__title` |
| 卡片 | `.<prefix>-<name>-card` 或元件既有命名 | `.st-card` |
| 卡片元素 | `.<prefix>-<name>-card__<el>` | `.st-card__thumb` |
| ACF 欄位名 | 小寫底線，區塊名當字首 | `intro_title`、`contact_tel` |
| Repeater 子欄位 | 小寫底線，跟父欄位語意相關 | `team.name` / `team.role` / `team.photo` |
| 素材檔名 | `assets/img/<name>-<n>.<ext>` | `card-1.jpg` |
