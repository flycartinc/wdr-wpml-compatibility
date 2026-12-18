<?php

namespace WDR_WPML\Controllers;

use WDR_WPML\Helpers\WPML;

defined('ABSPATH') || exit;

class Controller
{
    /**
     * To hold removed item key and product id.
     *
     * @var array
     */
    private static $removed_items = [];

    /**
     * Load active languages.
     *
     * @return array
     */
    public static function loadActiveLanguages(): array
    {
        return WPML::getActiveLanguages();
    }

    /**
     * Load current language.
     *
     * @return string
     */
    public static function loadCurrentLanguage(): string
    {
        return WPML::getCurrentLanguage();
    }

    /**
     * Get internal key.
     *
     * @param string $cart_item_key
     * @return string
     */
    public static function getAddedItemKey(string $cart_item_key): string
    {
        foreach (\WDR\Core\Models\WC\Cart::getItems() as $key => $item) {
            if (isset($item['key']) && $item['key'] == $cart_item_key) {
                return (string)$key;
            }
        }
        return $cart_item_key;
    }

    /**
     * Recalculate cart total with processed language.
     */
    public static function recalculateTotal($changes_detected = null)
    {
        $current_language = WPML::getCurrentLanguage();
        if (!empty($current_language)) {
            \WDR\Core\Helpers\WC::setSession('wdr_processed_wpml_language', $current_language);
        }
    }

    /**
     * Remove invalid auto added products.
     */
    public static function removeInvalidAutoAddProducts()
    {
        global $woocommerce;
        $current_language = apply_filters('wpml_current_language', '');
        $processed_language = \WDR\Core\Helpers\WC::getSession('wdr_processed_wpml_language', '');
        if (!empty($current_language) && !empty($processed_language) && $current_language != $processed_language) {
            $auto_added_items = \WDR\Core\Helpers\WC::getSession('wdr_auto_added_items', []);
            if (!empty($auto_added_items) && is_object($woocommerce) && isset($woocommerce->cart)) {
                foreach ($auto_added_items as $key => $data) {
                    if (isset($woocommerce->cart->cart_contents[$key]['product_id'])) {
                        self::$removed_items[$key] = $woocommerce->cart->cart_contents[$key]['product_id'];
                    }
                    unset($woocommerce->cart->cart_contents[$key]);
                }
                \WDR\Core\Helpers\WC::setSession('wdr_auto_added_items', null);
                \WDR\Core\Helpers\WC::setSession('wdr_processed_wpml_language', $current_language);
            }
        } elseif (!empty(self::$removed_items) && is_object($woocommerce) && isset($woocommerce->cart)) {
            foreach (self::$removed_items as $key => $product_id) {
                if (isset($woocommerce->cart->cart_contents[$key]['product_id']) && $woocommerce->cart->cart_contents[$key]['product_id'] == $product_id) {
                    unset($woocommerce->cart->cart_contents[$key]);
                }
            }
        }
    }

    /**
     * WooCommerce Multilingual moves a cart line to its translation by changing the product object's id only (`set_id`),
     * so the object keeps the original's categories, tags and attributes, and WDR's term filters and conditions keep
     * matching the old language until the cart changes. Give the object the translation's terms; prices stay as they are.
     * A variation reads its terms through the parent id (already the translation's) and its attributes from the line's
     * translated `variation` slugs.
     *
     * @param array $cart_contents The new cart contents.
     * @param array $old_cart_contents The cart contents before the switch.
     * @param string $key The line's old key.
     * @param string $new_key The line's new key.
     * @return array
     */
    public static function translateSwitchedItemTerms($cart_contents, $old_cart_contents, $key, $new_key)
    {
        $item = $cart_contents[$new_key] ?? [];
        if (empty($item['variation_id']) && isset($item['data']) && $item['data'] instanceof \WC_Product) {
            $translation = wc_get_product($item['product_id']);
            if ($translation) {
                $item['data']->set_category_ids($translation->get_category_ids());
                $item['data']->set_tag_ids($translation->get_tag_ids());
                $item['data']->set_attributes($translation->get_attributes());
            }
        }
        return $cart_contents;
    }

    /**
     * A gift the shopper picked (Buy X get Y gift) belongs to the language it was picked in: on a language switch its line goes —
     * before WooCommerce Multilingual moves it to the translation — and the shopper picks again from the new language's gifts
     * (pending-task 95). Unset, not removed through WooCommerce, so it does not count as the shopper's own removal.
     *
     * @param \WC_Cart $cart
     */
    public static function removeOtherLanguageChosenGifts($cart)
    {
        if (!is_object($cart) || empty($cart->cart_contents)) {
            return;
        }
        foreach ($cart->cart_contents as $key => $item) {
            if (($item['wdr_gift_type'] ?? '') === 'choose' && !WPML::isCurrentLanguageProduct((int)(!empty($item['variation_id']) ? $item['variation_id'] : $item['product_id']))) {
                unset($cart->cart_contents[$key]);
            }
        }
    }

    /**
     * The variations Discount Rules tries for a free variable product (Buy X get Y — Products, first purchasable one added): a free
     * line of one of them already in the cart goes first. On a language switch WooCommerce Multilingual moves the shopper's chosen
     * size (D‑M) to the translation (D‑M‑ta), but the engine knows the line by the original product and adds the new language's
     * product afresh — so it adds that size, not the first one (pending-task 96).
     *
     * @param array $variation_ids
     * @return array
     */
    public static function preferMovedFreeVariation($variation_ids)
    {
        $variation_ids = array_map('intval', (array)$variation_ids);
        foreach (\WDR\Core\Models\WC\Cart::getItems() as $item) {
            if (!empty($item['wdr_free_item']) && !empty($item['variation_id']) && in_array((int)$item['variation_id'], $variation_ids, true)) {
                return array_values(array_unique(array_merge([(int)$item['variation_id']], $variation_ids)));
            }
        }
        return $variation_ids;
    }

    /**
     * Filter different language product ids.
     *
     * @param array $product_ids
     * @return array
     */
    public static function filterInvalidProductIds(array $product_ids): array
    {
        return array_filter($product_ids, [WPML::class, 'isCurrentLanguageProduct']);
    }

    /**
     * Check is current language product.
     *
     * @param bool $status
     * @param int|\WC_Product $product
     * @return bool
     */
    public static function checkIsValidProduct(bool $status, $product): bool
    {
        return $status && WPML::isCurrentLanguageProduct($product);
    }

    /**
     * Allow this addon's and WPML's cart recalculation callbacks when WDR suppresses other
     * plugins' `woocommerce_before_calculate_totals` callbacks.
     *
     * @param array $allowed_hooks
     * @return array
     */
    public static function allowSuppressedHooks($allowed_hooks)
    {
        $allowed_hooks = (array)$allowed_hooks;
        $allowed_hooks['woocommerce_before_calculate_totals'][] = __CLASS__ . '|removeInvalidAutoAddProducts';
        $allowed_hooks['woocommerce_before_calculate_totals'][] = __CLASS__ . '|removeOtherLanguageChosenGifts';
        return $allowed_hooks;
    }

    /**
     * Unhook WPML's language-scoping term filters before WDR queries terms across languages.
     */
    public static function removeThirdPartyTermHooks()
    {
        global $sitepress;
        if (empty($sitepress)) {
            return;
        }
        remove_filter('get_terms_args', [$sitepress, 'get_terms_args_filter'], 10);
        remove_filter('get_term', [$sitepress, 'get_term_adjust_id'], 1);
        remove_filter('terms_clauses', [$sitepress, 'terms_clauses'], 10);
    }

    /**
     * Add the language to category labels: a category and its translation can have the same name — "Clothing (en)", "Clothing (ta)".
     *
     * @param array $options List of label and value (category id) pairs.
     * @return array
     */
    public static function addCategoryLanguage($options)
    {
        if (empty($options) || !is_array($options)) {
            return $options;
        }
        // WPML would turn every id into the current language's category
        self::removeThirdPartyTermHooks();
        foreach ($options as $key => $option) {
            $language = isset($option['label'], $option['value']) ? WPML::getCategoryLanguage((int)$option['value']) : '';
            if ($language !== '') {
                $options[$key]['label'] .= ' (' . $language . ')';
            }
        }
        return $options;
    }

    /**
     * Add the language to the category labels of a rule the editor loads: filters, gifts, conditions and Buy X Get Y - Categories rows.
     *
     * @param array $rule
     * @return array
     */
    public static function addRuleCategoryLanguage($rule)
    {
        foreach (['filters', 'gift_filters'] as $section) {
            foreach ($rule[$section] ?? [] as $key => $row) {
                if (($row['type'] ?? '') === 'product_category' && isset($row['value'])) {
                    $rule[$section][$key]['value'] = self::addCategoryLanguage($row['value']);
                }
            }
        }
        $condition_fields = ['cart_item_product_category' => 'value', 'cart_item_category_combination' => 'category'];
        foreach ($rule['conditions'] ?? [] as $key => $row) {
            $field = $condition_fields[$row['type'] ?? ''] ?? '';
            if (isset($row['options'][$field])) {
                $rule['conditions'][$key]['options'][$field] = self::addCategoryLanguage($row['options'][$field]);
            }
        }
        foreach ($rule['discount_data']['ranges'] ?? [] as $key => $range) {
            if (isset($range['categories'])) {
                $rule['discount_data']['ranges'][$key]['categories'] = self::addCategoryLanguage($range['categories']);
            }
        }
        return $rule;
    }
}
