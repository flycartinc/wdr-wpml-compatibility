<?php

namespace WDR_WPML\Helpers;

defined('ABSPATH') || exit;

class WPML
{
    /**
     * Get active languages.
     *
     * @return array
     */
    public static function getActiveLanguages(): array
    {
        return (array)apply_filters('wpml_active_languages', array(), 'orderby=id&order=desc');
    }

    /**
     * Get current language code.
     *
     * @return string
     */
    public static function getCurrentLanguage(): string
    {
        return (string)apply_filters('wpml_current_language', '');
    }

    /**
     * Check if the product id is associated with current language.
     *
     * @param int|\WC_Product $product
     * @return bool
     */
    public static function isCurrentLanguageProduct($product): bool
    {
        $product_id = is_object($product) && is_a($product, 'WC_Product') ? $product->get_id() : (int)$product;
        $language_info = apply_filters('wpml_post_language_details', array(), $product_id);
        // WPML returns a WP_Error for unknown posts; fail open like missing language info.
        return !is_array($language_info) || empty($language_info['different_language']);
    }

    /**
     * Get the language code of a product category; empty when WPML has none for it.
     *
     * @param int $category_id
     * @return string
     */
    public static function getCategoryLanguage(int $category_id): string
    {
        $category = get_term($category_id, 'product_cat');
        if (!$category instanceof \WP_Term) {
            return '';
        }
        return (string)apply_filters('wpml_element_language_code', '', [
            'element_id' => $category->term_taxonomy_id,
            'element_type' => 'product_cat',
        ]);
    }
}