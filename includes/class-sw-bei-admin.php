<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SW_BEI_Admin {
    public function __construct() {
        add_action( 'admin_menu', [ $this, 'menu' ], 99 );
        add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
        add_action( 'wp_ajax_sw_bei_fetch_products', [ $this, 'ajax_fetch_products' ] );
        add_action( 'wp_ajax_sw_bei_save', [ $this, 'ajax_save' ] );
    }

    public function menu() {
        add_submenu_page(
            'edit.php?post_type=product',
            __('SW Bulk Edit Inventory', 'sw-bulk-edit-inventory-for-woocommerce'),
            __('SW Bulk Inventory', 'sw-bulk-edit-inventory-for-woocommerce'),
            'manage_woocommerce',
            'sw-bei',
            [ $this, 'render' ]
        );
    }

    public function assets( $hook ) {
        if ( $hook !== 'product_page_sw-bei' ) return;
        wp_enqueue_style( 'sw-bei', SW_BEI_URL . 'assets/admin.css', [], SW_BEI_VERSION );
        wp_enqueue_script( 'sw-bei', SW_BEI_URL . 'assets/admin.js', ['jquery'], SW_BEI_VERSION, true );
        $manage_stock_enabled = get_option('woocommerce_manage_stock') === 'yes';
        wp_localize_script( 'sw-bei', 'SW_BEI', [
            'ajax' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('sw_bei_nonce'),
            'i18n'  => [
                'loading' => __('Loading...', 'sw-bulk-edit-inventory-for-woocommerce'),
                'saved'   => __('Saved.', 'sw-bulk-edit-inventory-for-woocommerce'),
                /* translators: %d: number of rows that were not saved. */
                'skipped' => __('%d rows were not saved because up to 200 rows can be saved at once. Please save them again.', 'sw-bulk-edit-inventory-for-woocommerce'),
                'error'   => __('Error', 'sw-bulk-edit-inventory-for-woocommerce'),
                'unsaved' => __('You have unsaved changes. Continue and discard them?', 'sw-bulk-edit-inventory-for-woocommerce'),
                'save_changes' => __('Save Changes', 'sw-bulk-edit-inventory-for-woocommerce'),
                'per_page' => __('Rows per page', 'sw-bulk-edit-inventory-for-woocommerce'),
                'all' => __('All', 'sw-bulk-edit-inventory-for-woocommerce'),
                'stock_status' => __('Stock status', 'sw-bulk-edit-inventory-for-woocommerce'),
                'search_placeholder' => __('Search by title or SKU', 'sw-bulk-edit-inventory-for-woocommerce'),
                'product' => __('Product', 'sw-bulk-edit-inventory-for-woocommerce'),
                'sku' => __('SKU', 'sw-bulk-edit-inventory-for-woocommerce'),
                'price' => __('Price', 'sw-bulk-edit-inventory-for-woocommerce'),
                'stock' => __('Stock', 'sw-bulk-edit-inventory-for-woocommerce'),
                'manage' => __('Manage', 'sw-bulk-edit-inventory-for-woocommerce'),
                'attrs' => __('Attributes', 'sw-bulk-edit-inventory-for-woocommerce'),
                'edit' => __('Edit', 'sw-bulk-edit-inventory-for-woocommerce'),
                'preview' => __('Preview', 'sw-bulk-edit-inventory-for-woocommerce'),
                /* translators: 1: current page number, 2: total number of pages. */
                'page_of' => __('Page %1$d / %2$d', 'sw-bulk-edit-inventory-for-woocommerce'),
                'prev' => __('Previous', 'sw-bulk-edit-inventory-for-woocommerce'),
                'next' => __('Next', 'sw-bulk-edit-inventory-for-woocommerce'),
            ],
            'global_manage_stock' => $manage_stock_enabled ? 1 : 0,
        ] );
    }

    public function render() {
        if ( ! class_exists('WooCommerce') ) {
            echo '<div class="notice notice-error"><p>' . esc_html__('WooCommerce is required.', 'sw-bulk-edit-inventory-for-woocommerce') . '</p></div>';
            return;
        }
        echo '<div class="wrap"><h1>' . esc_html__('SW Bulk Edit Inventory', 'sw-bulk-edit-inventory-for-woocommerce') . '</h1>';

        $manage_stock_enabled = get_option('woocommerce_manage_stock') === 'yes';
        if ( ! $manage_stock_enabled ) {
            $url = admin_url( 'admin.php?page=wc-settings&tab=products&section=inventory' );
            echo '<div class="notice notice-warning" style="margin:15px 0;"><p>'
                . wp_kses(
                    sprintf(
                        /* translators: %s: URL of the WooCommerce inventory settings screen. */
                        __('To edit stock, please enable stock management in WooCommerce <a href="%s" target="_blank">settings</a>.', 'sw-bulk-edit-inventory-for-woocommerce'),
                        esc_url( $url )
                    ),
                    array( 'a' => array( 'href' => true, 'target' => true ) )
                )
                . '</p></div>';
        }

        echo '<div id="sw-bei-app">';
        echo '<div class="toolbar">';
        echo '<label>' . esc_html__('Rows per page', 'sw-bulk-edit-inventory-for-woocommerce') . ' <input type="number" id="sw-bei-per" min="5" max="200" value="20"></label>';
        echo '<label style="margin-left:12px;">' . esc_html__('Stock status', 'sw-bulk-edit-inventory-for-woocommerce') . ' <select id="sw-bei-stock"><option value="">' . esc_html__('All', 'sw-bulk-edit-inventory-for-woocommerce') . '</option><option value="instock">' . esc_html__('In stock', 'sw-bulk-edit-inventory-for-woocommerce') . '</option><option value="outofstock">' . esc_html__('Out of stock', 'sw-bulk-edit-inventory-for-woocommerce') . '</option><option value="onbackorder">' . esc_html__('On backorder', 'sw-bulk-edit-inventory-for-woocommerce') . '</option></select></label>';
        echo '<input type="search" id="sw-bei-search" placeholder="' . esc_attr__('Search by title or SKU', 'sw-bulk-edit-inventory-for-woocommerce') . '" style="margin-left:12px;min-width:260px">';
        echo '<button class="button button-primary sw-bei-save-top">' . esc_html__('Save Changes', 'sw-bulk-edit-inventory-for-woocommerce') . '</button>';
        echo '</div>';
        echo '<div id="sw-bei-table"></div>';
        echo '<div class="toolbar bottom"><button class="button button-primary sw-bei-save-bottom">' . esc_html__('Save Changes', 'sw-bulk-edit-inventory-for-woocommerce') . '</button></div>';
        echo '</div></div>';
    }

    private function collect_product_row( $product, $parent = null ) {
        $row = [
            'id'    => $product->get_id(),
            'type'  => $product->get_type(),
            'title' => html_entity_decode( get_the_title( $product->get_id() ) ),
            'sku'   => $product->get_sku(),
            'regular_price' => $product->get_regular_price(),
            'manage_stock'  => $product->get_manage_stock() ? 1 : 0,
            'stock_qty'     => is_null( $product->get_stock_quantity() ) ? '' : intval( $product->get_stock_quantity() ),
            'edit_link' => get_edit_post_link( $product->get_id(), '' ),
            'view_link' => get_permalink( $product->get_id() ),
            'attrs' => '',
        ];
        if ( $parent && $product->is_type('variation') ) {
            $attrs = [];
            foreach ( $product->get_variation_attributes() as $tax => $term ) {
                $tax_name = str_replace('attribute_', '', $tax);
                $label = wc_attribute_label( $tax_name, $parent );
                $val = $term;
                if ( taxonomy_exists( $tax_name ) ) {
                    $term_obj = get_term_by( 'slug', $term, $tax_name );
                    if ( $term_obj && ! is_wp_error( $term_obj ) ) $val = $term_obj->name;
                }
                $attrs[] = $label . ': ' . ( $val ? $val : '-' );
            }
            $row['attrs'] = implode(', ', $attrs);
        }
        return $row;
    }

    public function ajax_fetch_products() {
        check_ajax_referer('sw_bei_nonce','nonce');
        if ( ! current_user_can('manage_woocommerce') ) wp_send_json_error('cap');

        $page = max(1, intval($_POST['page'] ?? 1));
        $per  = max(5, min(200, intval($_POST['per'] ?? 20)));
        $s     = isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '';
        $stock = isset( $_POST['stock'] ) ? sanitize_key( wp_unslash( $_POST['stock'] ) ) : '';

        $args = [
            'post_type'      => ['product'],
            'post_status'    => ['publish','private'],
            'posts_per_page' => $per,
            'paged'          => $page,
            'orderby'        => 'ID',
            'order'          => 'DESC',
            's'              => $s,
        ];

        if ( in_array( $stock, ['instock','outofstock','onbackorder'], true ) ) {
            $args['meta_query'] = [[ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- optional filter chosen by the shop manager.
                'key'   => '_stock_status',
                'value' => $stock,
                'compare' => '=',
            ]];
        }

        $q = new WP_Query($args);
        $groups = [];

        foreach ( $q->posts as $p ) {
            $parent_product = wc_get_product( $p->ID );
            if ( ! $parent_product ) continue;
            $parent_row = $this->collect_product_row( $parent_product );
            $children = [];

            if ( $parent_product->is_type('variable') ) {
                foreach ( $parent_product->get_children() as $vid ) {
                    $v = wc_get_product( $vid );
                    if ( ! $v ) continue;
                    $children[] = $this->collect_product_row( $v, $parent_product );
                }
            }

            $groups[] = [
                'parent' => $parent_row,
                'children' => $children,
            ];
        }

        wp_send_json_success([
            'groups' => $groups,
            'total'=> intval($q->found_posts),
            'max'  => max(1, intval($q->max_num_pages)),
            'page' => $page,
            'per'  => $per,
            'global_manage' => get_option('woocommerce_manage_stock') === 'yes' ? 1 : 0,
        ]);
    }

    public function ajax_save() {
        check_ajax_referer('sw_bei_nonce','nonce');
        if ( ! current_user_can('manage_woocommerce') ) wp_send_json_error('cap');

        $raw   = isset( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : '[]'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON; each field is sanitized below.
        $items = json_decode( (string) $raw, true );
        if ( ! is_array($items) ) wp_send_json_error('bad');

        // Same upper limit as the list (200 rows per page).
        $max     = 200;
        $skipped = max( 0, count( $items ) - $max );
        $items   = array_slice( $items, 0, $max );

        $results = [];
        $failed  = 0;
        foreach ( $items as $it ) {
            if ( ! is_array( $it ) ) continue;
            $pid = intval($it['id'] ?? 0);
            if ( ! $pid ) continue;
            $product = wc_get_product( $pid );
            if ( ! $product ) {
                $results[] = [ 'id' => $pid, 'ok' => 0, 'message' => __( 'Product not found.', 'sw-bulk-edit-inventory-for-woocommerce' ) ];
                $failed++;
                continue;
            }

            try {
                // Only the fields sent by the editor (= changed fields) are written.
                if ( array_key_exists('sku', $it) ) $product->set_sku( wc_clean( (string) $it['sku'] ) );
                if ( array_key_exists('regular_price', $it) ) $product->set_regular_price( wc_format_decimal( wc_clean( (string) $it['regular_price'] ) ) );
                if ( array_key_exists('manage_stock', $it) ) {
                    $product->set_manage_stock( $it['manage_stock'] ? true : false );
                }
                if ( array_key_exists('stock_qty', $it) ) {
                    $qty = ($it['stock_qty'] === '' || $it['stock_qty'] === null) ? null : intval($it['stock_qty']);
                    $product->set_stock_quantity( $qty );
                }
                if ( $product->get_changes() ) {
                    $product->save();
                }

                if ( array_key_exists('title', $it) && $product->get_type() !== 'variation' ) {
                    $title = wp_kses_post( (string) $it['title'] );
                    if ( $title !== get_post_field( 'post_title', $pid, 'raw' ) ) {
                        $r = wp_update_post( [ 'ID' => $pid, 'post_title' => $title ], true );
                        if ( is_wp_error( $r ) ) {
                            throw new Exception( $r->get_error_message() );
                        }
                    }
                }
                $results[] = [ 'id' => $pid, 'ok' => 1, 'message' => '' ];
            } catch ( Exception $e ) {
                // e.g. WC_Data_Exception "Invalid or duplicated SKU." The other rows are still saved.
                $results[] = [ 'id' => $pid, 'ok' => 0, 'message' => wp_strip_all_tags( $e->getMessage() ) ];
                $failed++;
            }
        }
        wp_send_json_success([ 'ok' => $failed ? 0 : 1, 'failed' => $failed, 'skipped' => $skipped, 'results' => $results ]);
    }
}

new SW_BEI_Admin();
