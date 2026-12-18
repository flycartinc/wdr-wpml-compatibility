=== Discount Rules: WPML Compatibility ===
Contributors: flycart
Tags: discount rules, wpml, multilingual, language, woocommerce discounts
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 3.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Language-limited discount rules with WPML: Discount Rules learns your WPML languages, and the cart stays right when shoppers switch language.

== Description ==

An add-on for Discount Rules for WooCommerce. Discount Rules can limit a rule to a language, but it does not know WPML on its
own. This add-on tells Discount Rules which languages your site has and which one the shopper is on:

* **Rule editor** — the **Language** picker lists WPML's active languages (Discount Rules Free and Pro).
* **Category search** (Pro) — filters, conditions, gifts and Buy X Get Y - Categories offer the categories of every language,
  each with its language: "Clothing (en)", "Clothing (ta)".
* **Shop and cart** — a rule limited to a language applies only on that language's pages.
* **Gifts and auto add** (Pro) — a gift or auto-added product of another language is not added.
* **Language switch** — auto-added gifts are replaced by the new language's copies; a gift the shopper picked is removed so it
  can be picked again; a free variable product keeps its chosen variation; category, tag and attribute rules match the switched
  cart lines in the new language.
* **Cart cross-sells** — only products of the current language are offered.
* **Caching** — each language keeps its own rules in Discount Rules' cache.

The add-on does not map ids across translations: a translated product is another product, and its categories and tags are
other terms. Rules built on the Products, Category, Tag, Attribute or Custom taxonomy filters, and id-based conditions, match the
language they were built in — create one rule per language. SKU, All products, On sale and conditions that are not about ids
(subtotal, quantity, date, user role …) match every language.

Requirements: WooCommerce 11.3 or later, Discount Rules 3.0 or later (Free or Pro) running in v3 mode, and WPML. Gifts, auto add
and cross-sells are Discount Rules Pro features.

== Installation ==

1. Install and activate WooCommerce, Discount Rules (3.0 or later) and WPML (with WooCommerce Multilingual for translated
   products).
2. Upload the add-on in **Plugins → Add New → Upload Plugin** and activate it.
3. In a rule, pick the languages under **Language**. A rule with no language set applies on every language.

== Frequently Asked Questions ==

= My English rule does not discount the translated product. =

Expected for rules built on products, categories, tags or attributes: the translated product and its terms have their own ids.
Create the rule for each language, pick the category of both languages in one Category filter, or use a filter that matches every
language (SKU, All products, On sale).

= Only one of two categories with the same name is listed. =

WPML offers the categories of the current admin language only; this add-on lifts that for Discount Rules' searches. If one is
missing, the add-on is most likely not running: look for its notice in wp-admin, which names the missing requirement.

= A rule limited to a language runs everywhere. =

WPML is off or not active: with no current language there is nothing to limit by.

= Are labels and messages translated? =

Not by this add-on. Use the Translation add-on with WPML String Translation for the texts you type in Discount Rules.

= Fixed amounts in a second currency? =

Use the Multi-currency add-on (WPML with WooCommerce Multilingual is a supported switcher).

= Does it work with Discount Rules v2? =

No. It needs Discount Rules 3.0 running in v3 mode; in v2 mode it does nothing (v2 has its own WPML handling).

== Changelog ==

= 3.0.1 =
* Category labels show the language — "Clothing (en)", "Clothing (ta)" — in the searches and in saved rules, so a category and its
  translation with the same name can be told apart.

= 3.0.0 =
* For Discount Rules v3: WPML's languages in the rule editor's Language picker, language-limited rules on each front.
* Gifts and auto-added products of another language are not added; a language switch replaces them with the new language's
  copies.
* Cart cross-sells offer the current language's products only; Discount Rules' cache keeps each language's rules apart.
* Runs only when Discount Rules v3 runs (past its minimum requirements, never in v2 mode).
* Requires WordPress 7.1, PHP 8.1, WooCommerce 11.3, Discount Rules 3.0 and WPML.
