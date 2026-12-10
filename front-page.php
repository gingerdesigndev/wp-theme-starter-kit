<?php
/**
 * 首頁。出廠是空的骨架：只有頁首與頁尾，中間沒有任何區塊。
 *
 * 首頁區塊照 docs/01-切版SOP.md 一塊一塊切成 template-parts/section-<名字>.php，
 * 再依設計稿由上往下的順序，在下面兩行之間用 get_template_part() 掛上來，例如：
 *   get_template_part('template-parts/section', 'intro');
 *
 * 為什麼首頁不吃編輯器內容：本主題的首頁版面是設計稿切出來的固定結構，
 * 可變的只有文案與圖片，那些走 ACF。讓首頁吃編輯器內容會讓兩套版面打架。
 */
if (!defined('ABSPATH')) exit;

get_header();

// 首頁區塊掛在這裡（照設計稿由上往下）。

get_footer();
