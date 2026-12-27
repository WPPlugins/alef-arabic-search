=== Alef Arabic Search ===
Contributors: hossamomran
Tags: arabic, search, rtl, woocommerce, hamza
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Makes search find Arabic words however they are typed: with or without hamza, taa marbuta or harakat. Works with WooCommerce.

== Description ==

Arabic speakers type the same word in different ways. One person writes أحمد, another writes احمد. Some write مدرسة, others مدرسه. WordPress sees different letters, so the visitor gets an empty results page.

Alef Arabic Search fixes that as soon as you activate it. There is nothing to set up and no index to build.

= What it matches =

* Hamza: أ إ آ ٱ match ا, ؤ matches و, and ئ matches ي
* Taa marbuta: ة matches ه (you can turn this off)
* Alef maqsura: ى matches ي
* Harakat and tatweel are ignored, both in the search and in your content: محمد finds مُحَمَّد
* Digits: 15, ١٥ and ۱۵ are the same number
* Persian ک and ی match Arabic ك and ي

= Where it works =

* The normal search form and results page, in classic and block themes
* Posts, pages and public custom post types
* WooCommerce product search, including the product blocks
* The WordPress REST API search
* The posts, pages and media lists in the dashboard

= Better order =

By default WordPress puts title matches first, but only when the title is spelled exactly as typed. With this plugin a search for احمد puts a post titled أحمد شوقي above a post that only mentions the name in its text.

= WooCommerce SKUs =

Shoppers can also search by SKU. Type the start of a product's SKU, or of one of its variations, and the product shows up.

= Your content stays as it is =

The plugin only changes how the database is searched. It doesn't edit posts, create tables, or send anything to another server.

= بالعربية =

يكتب الناس الكلمة العربية نفسها بأكثر من طريقة: أحمد واحمد، ومدرسة ومدرسه. بحث ووردبريس يعتبرها كلمات مختلفة فلا تظهر النتائج. هذه الإضافة تجعل البحث يجد الكلمة مهما كانت طريقة كتابتها، في المقالات والصفحات ومنتجات ووكومرس، بمجرد تفعيلها ودون أي إعداد.

== Installation ==

1. In your dashboard, go to Plugins > Add New and search for "Alef Arabic Search".
2. Install and activate it.
3. Search your site for a word typed without its hamza.

The only setting is under Settings > Arabic Search.

== Frequently Asked Questions ==

= Does it slow down my site? =

It only runs during a search. In a test with 5,000 long Arabic posts, single-word searches took 0.2 seconds or less and a three-word search took about half a second, on MariaDB 10.11 and MySQL 8.0. MySQL 5.7 is slower: one to four seconds on the same posts. If you have tens of thousands of long posts, use a dedicated search engine instead.

= Does it work with Relevanssi, SearchWP or Elasticsearch? =

Those plugins replace WordPress search with their own, so this plugin has no effect on the searches they handle.

= Can I stop ة from matching ه? =

Yes. Go to Settings > Arabic Search and untick the box.

= Does it find different forms of a word, such as plurals? =

No. It matches spellings of the same word, not its grammar. كتاب doesn't find كتب.

= Does it search category names or custom fields? =

No. It searches titles, excerpts and content, like WordPress does, plus WooCommerce SKUs.

= Does it work in the WooCommerce product list in the dashboard? =

No. WooCommerce uses a separate search there. Shoppers' searches are covered.

= Can developers change the rules? =

Yes. `alefas_character_groups` filters the letters that count as the same, and `alefas_applies_to_query` turns the plugin off for a given query.

== Screenshots ==

1. A shopper types عطر احمد and finds every عطر أحمد, with or without harakat.
2. The settings page.

== Changelog ==

= 1.0.0 =
* First release.
