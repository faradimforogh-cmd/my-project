<?php
if (!defined('ABSPATH')) exit;

class DS_Web_Crawler {

    public function __construct() {}
    
    /**
     * Security: Check if URL is safe to crawl (prevent SSRF)
     * 
     * @param string $url The URL to check
     * @return bool True if safe, false if blocked
     */
    private function is_url_safe($url) {
        $parsed = parse_url($url);
        
        if (!$parsed || !isset($parsed['host'])) {
            return false;
        }
        
        $host = $parsed['host'];
        
        // Block localhost and internal IPs
        $blocked_hosts = [
            'localhost',
            '127.0.0.1',
            '0.0.0.0',
            '::1',
            'localhost.localdomain'
        ];
        
        if (in_array(strtolower($host), $blocked_hosts)) {
            return false;
        }
        
        // Block private IP ranges
        $ip = gethostbyname($host);
        
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            error_log("DS Web Crawler: Blocked internal IP attempt: $url ($ip)");
            return false;
        }
        
        // Allow filtering by admins
        return apply_filters('ds_crawler_url_is_safe', true, $url, $host, $ip);
    }

    public function ajax_crawl_url() {
        // Security: Verify nonce and permission
        if (!check_ajax_referer('ds_admin_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => __('نشست منقضی شده است.', 'ds-chat'), 'code' => 'invalid_nonce'], 403);
            return;
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز', 'ds-chat'), 'code' => 'unauthorized'], 403);
            return;
        }

        $url = isset($_POST['url']) ? esc_url_raw(wp_unslash($_POST['url'])) : '';
        $group_id = isset($_POST['group_id']) && $_POST['group_id'] !== '' ? intval($_POST['group_id']) : null;

        // Enhanced URL validation
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            wp_send_json_error(['message' => __('URL نامعتبر است', 'ds-chat')], 400);
            return;
        }
        
        // SECURITY FIX: Prevent SSRF attacks by blocking internal IPs
        if (!$this->is_url_safe($url)) {
            wp_send_json_error(['message' => __('دسترسی به این آدرس به دلایل امنیتی مسدود است.', 'ds-chat')], 403);
            return;
        }

        try {
            $content = $this->crawl_url($url);
            $data = $this->save_web_source([
                'url' => $url,
                'group_id' => $group_id,
                'source_type' => 'url',
                'content' => trim($content)
            ]);
            wp_send_json_success(['message' => __('محتوا با موفقیت استخراج شد', 'ds-chat'), 'source' => $data]);
        } catch (Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    private function crawl_url($url) {
        // SECURITY FIX: Use wp_safe_remote_get to prevent SSRF attacks
        $args = [
            'timeout' => 30, 
            'sslverify' => apply_filters('ds_crawler_sslverify', true), // SECURITY: Changed default to true
            'redirection' => 5,
            'user-agent' => 'Mozilla/5.0 (compatible; DeepSeekChatBot/1.0; +' . home_url() . ')'
        ];

        // از تابع امن wp_safe_remote_get استفاده می‌شود
        $response = wp_safe_remote_get($url, $args);

        if (is_wp_error($response)) {
             if (strpos($response->get_error_code(), 'http_request_host_is_external') !== false) {
                throw new Exception(__('دسترسی به آدرس‌های داخلی یا نامعتبر مسدود شده است.', 'ds-chat'));
            }
            throw new Exception($response->get_error_message());
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            throw new Exception(sprintf(__('خطا در دریافت محتوا (کد وضعیت: %d)', 'ds-chat'), $response_code));
        }
        
        $body = wp_remote_retrieve_body($response);
        if (empty($body)) {
            throw new Exception(__('محتوای صفحه خالی است.', 'ds-chat'));
        }
        
        $text = $this->clean_html_content($body);
        
        return $text;
    }

    /**
     * Helper to clean HTML content
     */
    private function clean_html_content($html) {
        // حذف اسکریپت‌ها و استایل‌ها
        $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', "", $html);
        $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', "", $html);
        $html = preg_replace('/<noscript\b[^>]*>(.*?)<\/noscript>/is', "", $html);
        
        $text = wp_strip_all_tags($html);
        $text = html_entity_decode($text);
        // حذف فاصله‌های اضافی
        $text = preg_replace('/\s+/', ' ', $text);
        
        return trim($text);
    }

    private function save_web_source($data, $append = false) {
        global $wpdb;
        $db = new DS_Database();
        // FIX: استفاده از متد table برای نام جداول (رفع مشکل هاردکد شدن)
        $table = $db->table('web_sources');
        
        $id = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE url = %s", $data['url']));
        
        $new_content_len = function_exists('mb_strlen') ? mb_strlen($data['content']) : strlen($data['content']);

        $row = [
            'group_id' => $data['group_id'],
            'url' => $data['url'],
            'source_type' => $data['source_type'],
            'last_synced' => current_time('mysql'),
            'status' => 'active'
        ];

        if ($id) {
            if ($append) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table SET 
                        content = CONCAT(content, %s), 
                        char_count = char_count + %d,
                        last_synced = %s,
                        status = 'active'
                    WHERE id = %d",
                    "\n" . $data['content'],
                    $new_content_len + 1,
                    current_time('mysql'),
                    $id
                ));
                $updated_row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
                return $updated_row;
            } else {
                $row['content'] = $data['content'];
                $row['char_count'] = $new_content_len;
                $wpdb->update($table, $row, ['id' => $id]);
                $row['id'] = $id;
                return $row;
            }
        } else {
            $row['content'] = $data['content'];
            $row['char_count'] = $new_content_len;
            $wpdb->insert($table, $row);
            $row['id'] = $wpdb->insert_id;
            return $row;
        }
    }

    /**
     * AJAX: Get WooCommerce product categories
     */
    public function ajax_get_woocommerce_categories() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز', 'ds-chat')], 403);
            return;
        }
        
        if (!class_exists('WooCommerce')) {
            wp_send_json_error(['message' => __('WooCommerce فعال نیست.', 'ds-chat')], 400);
            return;
        }

        try {
            $categories = $this->get_woocommerce_categories();
            wp_send_json_success(['categories' => $categories]);
        } catch (Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    /**
     * Get WooCommerce product categories
     */
    private function get_woocommerce_categories() {
        $terms = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
            'orderby' => 'name',
            'order' => 'ASC'
        ]);

        if (is_wp_error($terms) || empty($terms)) {
            return [];
        }

        $categories = [];
        foreach ($terms as $term) {
            $categories[] = [
                'id' => $term->term_id,
                'name' => $term->name,
                'slug' => $term->slug,
                'count' => $term->count,
                'parent' => $term->parent
            ];
        }

        return $categories;
    }

    public function ajax_crawl_woocommerce() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز', 'ds-chat')], 403);
            return;
        }
        
        if (!class_exists('WooCommerce')) {
            wp_send_json_error(['message' => __('WooCommerce فعال نیست.', 'ds-chat')], 400);
            return;
        }

        $group_id = isset($_POST['group_id']) && $_POST['group_id'] !== '' ? intval($_POST['group_id']) : null;
        $category_ids = isset($_POST['category_ids']) && is_array($_POST['category_ids']) 
            ? array_map('intval', $_POST['category_ids']) 
            : [];
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $limit = 100;

        try {
            $result = $this->crawl_woo_products($page, $limit, $category_ids);
            $content = $result['content'];
            $has_more = $result['has_more'];
            $count = $result['count'];

            $append = ($page > 1);

            if ($count > 0) {
                $url_suffix = !empty($category_ids) ? '?categories=' . implode(',', $category_ids) : '';
                $data = $this->save_web_source([
                    'url' => home_url('/shop-products' . $url_suffix),
                    'group_id' => $group_id,
                    'source_type' => 'woocommerce',
                    'content' => trim($content)
                ], $append);
            } else {
                if ($page === 1) {
                    throw new Exception(__('هیچ محصولی یافت نشد.', 'ds-chat'));
                }
                $data = []; 
            }

            wp_send_json_success([
                'message' => sprintf(__('صفحه %d پردازش شد (%d محصول).', 'ds-chat'), $page, $count),
                'source' => $data,
                'has_more' => $has_more,
                'next_page' => $page + 1,
                'total_processed' => $count
            ]);

        } catch (Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    private function crawl_woo_products($page, $limit, $category_ids = []) {
        $args = [
            'post_type' => 'product',
            'posts_per_page' => $limit,
            'paged' => $page,
            'post_status' => 'publish',
            'orderby' => 'ID',
            'order' => 'ASC'
        ];
        
        // Filter by categories if provided
        if (!empty($category_ids)) {
            $args['tax_query'] = [
                [
                    'taxonomy' => 'product_cat',
                    'field' => 'term_id',
                    'terms' => $category_ids,
                    'operator' => 'IN'
                ]
            ];
        }
        
        $products = get_posts($args);
        $content = "";
        
        foreach ($products as $p) {
            $product = wc_get_product($p->ID);
            if (!$product) continue;
            
            // Basic info
            $title = $p->post_title;
            $price = $product->get_price() ? wc_price($product->get_price()) : __('نامشخص', 'ds-chat');
            $regular_price = $product->get_regular_price() ? wc_price($product->get_regular_price()) : '';
            $sale_price = $product->get_sale_price() ? wc_price($product->get_sale_price()) : '';
            $sku = $product->get_sku() ? $product->get_sku() : '';
            
            // Descriptions
            $desc = wp_strip_all_tags($p->post_content);
            $short_desc = wp_strip_all_tags($p->post_excerpt);
            
            // Categories
            $product_categories = wp_get_post_terms($p->ID, 'product_cat', ['fields' => 'names']);
            $categories_str = !empty($product_categories) ? implode(', ', $product_categories) : '';
            
            // Tags
            $product_tags = wp_get_post_terms($p->ID, 'product_tag', ['fields' => 'names']);
            $tags_str = !empty($product_tags) ? implode(', ', $product_tags) : '';
            
            // Attributes
            $attributes = $product->get_attributes();
            $attributes_str = '';
            if (!empty($attributes)) {
                $attr_parts = [];
                foreach ($attributes as $attr_name => $attr) {
                    if ($attr->get_variation()) continue; // Skip variation attributes
                    $attr_label = wc_attribute_label($attr_name);
                    $attr_values = $attr->get_options();
                    if (!empty($attr_values)) {
                        $attr_parts[] = $attr_label . ': ' . implode(', ', $attr_values);
                    }
                }
                $attributes_str = implode(' | ', $attr_parts);
            }
            
            // Stock status
            $stock_status = $product->get_stock_status();
            $stock_quantity = $product->get_stock_quantity();
            $stock_info = '';
            if ($product->managing_stock()) {
                $stock_info = sprintf(__('موجودی: %d', 'ds-chat'), $stock_quantity);
            } else {
                $stock_info = $stock_status === 'instock' ? __('موجود', 'ds-chat') : __('ناموجود', 'ds-chat');
            }
            
            // Build content
            $content .= "=== محصول: " . $title . " ===\n";
            if ($sku) $content .= "کد محصول (SKU): " . $sku . "\n";
            if ($categories_str) $content .= "دسته‌بندی: " . $categories_str . "\n";
            if ($tags_str) $content .= "برچسب‌ها: " . $tags_str . "\n";
            $content .= "قیمت: " . $price . "\n";
            if ($regular_price && $sale_price) {
                $content .= "قیمت اصلی: " . $regular_price . "\n";
                $content .= "قیمت تخفیف: " . $sale_price . "\n";
            }
            $content .= "وضعیت موجودی: " . $stock_info . "\n";
            if ($attributes_str) $content .= "ویژگی‌ها: " . $attributes_str . "\n";
            if ($short_desc) $content .= "توضیح کوتاه: " . $short_desc . "\n";
            if ($desc) $content .= "توضیحات کامل: " . $desc . "\n";
            $content .= "\n---\n\n";
        }

        return [
            'content' => $content,
            'count' => count($products),
            'has_more' => count($products) == $limit
        ];
    }

    public function ajax_get_web_sources() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        wp_send_json_success(['sources' => $this->get_all_web_sources()]);
    }

    public function get_all_web_sources() {
        global $wpdb;
        $db = new DS_Database();
        // FIX: استفاده از متد table برای نام جداول
        $table = $db->table('web_sources');
        
        $escaped_table = esc_sql($table);
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table)) != $table) return [];
        
        return $wpdb->get_results("SELECT id, url, source_type, char_count, last_synced FROM {$escaped_table} ORDER BY created_at DESC", ARRAY_A);
    }

    public function ajax_delete_web_source() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        
        global $wpdb;
        $db = new DS_Database();
        $table = $db->table('web_sources');
        $id = isset($_POST['source_id']) ? intval($_POST['source_id']) : 0;
        
        $wpdb->delete($table, ['id' => $id]);
        wp_send_json_success(['message' => __('حذف شد', 'ds-chat')]);
    }
    
    public function ajax_sync_web_source() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);

        $source_id = isset($_POST['source_id']) ? intval($_POST['source_id']) : 0;
        
        global $wpdb;
        $db = new DS_Database();
        $table = $db->table('web_sources');
        $source = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $source_id), ARRAY_A);

        if (!$source) {
            wp_send_json_error(['message' => __('منبع یافت نشد', 'ds-chat')]);
            return;
        }

        try {
            if ($source['source_type'] === 'woocommerce') {
                $result = $this->crawl_woo_products(1, 100); 
                $content = $result['content'];
            } else {
                $content = $this->crawl_url($source['url']);
            }

            $this->save_web_source([
                'url' => $source['url'],
                'group_id' => $source['group_id'],
                'source_type' => $source['source_type'],
                'content' => trim($content)
            ]);
            
            wp_send_json_success(['message' => __('بروزرسانی شد', 'ds-chat')]);
        } catch (Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    public function ajax_get_source_content() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        
        $source_id = isset($_POST['source_id']) ? intval($_POST['source_id']) : 0;
        global $wpdb;
        $db = new DS_Database();
        $table = $db->table('web_sources');
        
        $content = $wpdb->get_var($wpdb->prepare("SELECT content FROM $table WHERE id = %d", $source_id));
        
        if ($content !== null) {
            wp_send_json_success(['content' => $content]);
        } else {
            wp_send_json_error(['message' => __('منبع یافت نشد', 'ds-chat')]);
        }
    }

    public function ajax_update_web_source() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);

        $source_id = isset($_POST['source_id']) ? intval($_POST['source_id']) : 0;
        $content = isset($_POST['content']) ? wp_unslash($_POST['content']) : '';
        
        if ($source_id <= 0) {
            wp_send_json_error(['message' => __('شناسه منبع نامعتبر است', 'ds-chat')]);
            return;
        }

        global $wpdb;
        $db = new DS_Database();
        $table = $db->table('web_sources');
        
        $char_count = function_exists('mb_strlen') ? mb_strlen($content) : strlen($content);

        $updated = $wpdb->update($table, ['content' => $content, 'char_count' => $char_count], ['id' => $source_id], ['%s', '%d'], ['%d']);

        if ($updated !== false) {
            wp_send_json_success(['message' => __('تغییرات با موفقیت ذخیره شد', 'ds-chat'), 'char_count' => $char_count]);
        } else {
            wp_send_json_error(['message' => __('خطا در ذخیره تغییرات در دیتابیس', 'ds-chat')]);
        }
    }
}