# template-parts

版面區塊放這裡，一塊一支：`section-<名字>.php`。

出廠是空的——起案包不附示範區塊，免得新站後台出現一批用不到的欄位。
每一塊照 `docs/01-切版SOP.md` 切出來，再到要用的模板檔（例如 `front-page.php`）
用 `get_template_part('template-parts/section', '<名字>')` 依設計稿順序掛上。

完整的範例 partial（docblock 寫法、`st_opt()` 讀值、沒資料就整區不輸出、逸出）
在 `docs/01-切版SOP.md` 第 4 步「寫 template-part」。
