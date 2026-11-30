<?php
/**
 * Plugin Name: CreativeCrafts — Kalendarz adwentowy
 * Description: 24 okienka w ramce, oferty dnia i kupony WooCommerce ważne w wybranym dniu.
 * Version: 0.4.1
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: CreativeCrafts
 */

defined('ABSPATH') || exit;

final class CC_Advent_Calendar {
    const OPTION = 'cc_advent_calendar';
    const COUPON_DATE = '_cc_advent_date';
    const VERSION = '0.4.1';

    public static function boot() {
        add_shortcode('cc_kalendarz_adwentowy', array(__CLASS__, 'shortcode'));
        add_shortcode('cc_kalendarz_link', array(__CLASS__, 'link_shortcode'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'maybe_add_launcher'));

        add_action('rest_api_init', array(__CLASS__, 'register_route'));
        add_action('admin_menu', array(__CLASS__, 'admin_menu'));
        add_action('admin_post_cc_advent_save', array(__CLASS__, 'save_settings'));

        add_action('woocommerce_coupon_options', array(__CLASS__, 'coupon_field'), 10, 2);
        add_action('woocommerce_coupon_options_save', array(__CLASS__, 'save_coupon_date'), 10, 2);
        add_filter('woocommerce_coupon_is_valid', array(__CLASS__, 'validate_coupon'), PHP_INT_MAX, 2);
        add_action('woocommerce_before_calculate_totals', array(__CLASS__, 'remove_outdated_coupons'));
    }

    private static function timezone() {
        return new DateTimeZone('Europe/Warsaw');
    }

    private static function now() {
        return new DateTimeImmutable('now', self::timezone());
    }

    private static function settings() {
        return wp_parse_args(get_option(self::OPTION, array()), array(
            'year' => (int) self::now()->format('Y'),
            'days' => array(),
            'launcher' => 1,
            'launcher_page' => 0,
        ));
    }

    private static function day_date($year, $day) {
        return sprintf('%04d-12-%02d', $year, $day);
    }

    public static function shortcode() {
        $base = plugin_dir_url(__FILE__) . 'assets/';
        wp_enqueue_style('cc-advent', $base . 'calendar.css', array(), self::VERSION);
        wp_enqueue_style('cc-advent-holiday', $base . 'holiday.css', array('cc-advent'), self::VERSION);
        wp_enqueue_script('cc-advent', $base . 'calendar.js', array(), self::VERSION, true);
        $endpoint = rest_url('cc-advent/v1/calendar');
        $dialog_id = wp_unique_id('cc-advent-dialog-');
        ob_start();
        require __DIR__ . '/calendar-view.php';
        return ob_get_clean();
    }

    public static function maybe_add_launcher() {
        $settings = self::settings();
        if (!$settings['launcher'] || is_feed() || is_embed() || is_preview() ||
            (function_exists('is_checkout') && (is_checkout() || is_cart()))) {
            return;
        }
        $page = $settings['launcher_page'] ? get_post($settings['launcher_page']) : get_page_by_path('kalendarz-adwentowy');
        if (!$page || 'page' !== $page->post_type || 'publish' !== $page->post_status ||
            !empty($page->post_password) || is_page($page->ID)) {
            return;
        }
        $launcher_url = get_permalink($page);
        if (!$launcher_url) {
            return;
        }
        wp_enqueue_style('cc-advent-launcher', plugin_dir_url(__FILE__) . 'assets/launcher.css', array(), self::VERSION);
        wp_enqueue_script('cc-advent-launcher', plugin_dir_url(__FILE__) . 'assets/launcher.js', array(), self::VERSION, true);
        add_action('wp_footer', static function () use ($launcher_url) {
            require __DIR__ . '/launcher-view.php';
        });
    }

    public static function link_shortcode($attributes) {
        $attributes = shortcode_atts(array(
            'url' => home_url('/kalendarz-adwentowy/'),
            'tekst' => 'Otwórz kalendarz adwentowy',
        ), $attributes);
        return sprintf('<a class="button cc-advent-link" href="%s">%s</a>',
            esc_url($attributes['url']), esc_html($attributes['tekst']));
    }

    public static function register_route() {
        register_rest_route('cc-advent/v1', '/calendar', array(
            'methods' => 'POST',
            'permission_callback' => '__return_true',
            'callback' => array(__CLASS__, 'calendar_response'),
            'args' => array(
                'day' => array(
                    'type' => 'integer', 'minimum' => 1, 'maximum' => 24,
                ),
            ),
        ));
    }

    public static function calendar_response(WP_REST_Request $request) {
        $settings = self::settings();
        $now = self::now();
        $today = $now->format('Y-m-d');
        $year = (int) $settings['year'];
        $day = (int) $request->get_param('day');
        $states = array();
        for ($index = 1; $index <= 24; ++$index) {
            $date = self::day_date($year, $index);
            $states[$index] = $date === $today ? 'today' : ($date < $today ? 'past' : 'future');
        }

        $data = array(
            'year' => $year,
            'states' => $states,
            'phase' => $today < self::day_date($year, 1) ? 'before' : (
                $today > self::day_date($year, 24) ? 'after' : 'during'
            ),
            'secondsLeft' => $now->modify('tomorrow')->getTimestamp() - $now->getTimestamp(),
        );
        if ($day && 'today' === $states[$day]) {
            $data['offer'] = self::today_offer($settings['days'][$day] ?? array(), $today, $now);
        }

        return new WP_REST_Response($data, 200, array(
            'Cache-Control' => 'no-store, private, max-age=0',
        ));
    }

    private static function today_offer($entry, $today, $now) {
        if (empty($entry['title'])) {
            return null;
        }
        $offer = array(
            'title' => $entry['title'],
            'body' => $entry['body'] ?? '',
            'url' => $entry['url'] ?? '',
        );
        if (!empty($entry['coupon'])) {
            $coupon = self::scheduled_coupon($entry['coupon'], $today);
            if (!$coupon || !wc_coupons_enabled()) {
                return null;
            }
            $expiry = $coupon->get_date_expires();
            if ($expiry && $expiry->getTimestamp() <= $now->getTimestamp()) {
                return null;
            }
            if ($coupon->get_usage_limit() && $coupon->get_usage_count() >= $coupon->get_usage_limit()) {
                return null;
            }
            $offer['code'] = $coupon->get_code();
        }
        return $offer;
    }

    private static function scheduled_coupon($code, $date) {
        if (!function_exists('wc_get_coupon_id_by_code')) {
            return null;
        }
        $id = wc_get_coupon_id_by_code($code);
        if (!$id || 'publish' !== get_post_status($id)) {
            return null;
        }
        $coupon = new WC_Coupon($id);
        return $coupon->get_meta(self::COUPON_DATE) === $date ? $coupon : null;
    }

    public static function admin_menu() {
        add_submenu_page('woocommerce', 'Kalendarz adwentowy', 'Kalendarz adwentowy',
            'manage_woocommerce', 'cc-advent', array(__CLASS__, 'settings_page'));
    }

    public static function settings_page() {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        $settings = self::settings();
        require __DIR__ . '/settings-view.php';
    }

    public static function save_settings() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('Brak dostępu.', '', array('response' => 403));
        }
        check_admin_referer('cc_advent_save');
        $raw_year = $_POST['cc_year'] ?? '';
        $year = is_scalar($raw_year) ? (int) $raw_year : 0;
        if ($year < 2000 || $year > 2099) {
            wp_die('Podaj rok od 2000 do 2099.', '', array('response' => 400));
        }
        $raw_days = isset($_POST['cc_days']) && is_array($_POST['cc_days']) ? wp_unslash($_POST['cc_days']) : array();
        $days = array();
        for ($day = 1; $day <= 24; ++$day) {
            $values = $raw_days[$day] ?? array();
            $days[$day] = array(
                'title' => sanitize_text_field($values['title'] ?? ''),
                'body' => sanitize_textarea_field($values['body'] ?? ''),
                'url' => esc_url_raw(is_string($values['url'] ?? null) ? $values['url'] : '', array('https', 'http')),
                'coupon' => sanitize_text_field($values['coupon'] ?? ''),
            );
        }
        $launcher_page = $_POST['cc_launcher_page'] ?? 0;
        update_option(self::OPTION, array(
            'year' => $year,
            'days' => $days,
            'launcher' => isset($_POST['cc_launcher']) ? 1 : 0,
            'launcher_page' => is_scalar($launcher_page) ? absint($launcher_page) : 0,
        ), false);
        wp_safe_redirect(add_query_arg(array('page' => 'cc-advent', 'saved' => '1'), admin_url('admin.php')));
        exit;
    }

    public static function coupon_field($id, $coupon) {
        woocommerce_wp_text_input(array(
            'id' => self::COUPON_DATE,
            'value' => $coupon->get_meta(self::COUPON_DATE),
            'type' => 'date',
            'label' => 'Kalendarz — dzień kuponu',
            'desc_tip' => true,
            'description' => 'Ustaw datę od 1 do 24 grudnia. Kupon będzie ważny wyłącznie w tym dniu według czasu polskiego. Puste pole pozostawia zwykłe działanie kuponu.',
        ));
    }

    public static function save_coupon_date($id, $coupon) {
        // WooCommerce verifies the coupon edit permission and nonce before this hook.
        $raw = $_POST[self::COUPON_DATE] ?? null;
        if (!is_string($raw)) {
            return;
        }
        $date = sanitize_text_field(wp_unslash($raw));
        if ('' === $date) {
            $coupon->delete_meta_data(self::COUPON_DATE);
        } elseif (preg_match('/\A20\d{2}-12-(0[1-9]|1[0-9]|2[0-4])\z/', $date)) {
            $coupon->update_meta_data(self::COUPON_DATE, $date);
        } else {
            WC_Admin_Meta_Boxes::add_error('Data kuponu adwentowego musi wypadać od 1 do 24 grudnia.');
            return;
        }
        $coupon->save_meta_data();
    }

    private static function coupon_open($coupon) {
        $date = $coupon->get_meta(self::COUPON_DATE);
        return '' === $date || $date === self::now()->format('Y-m-d');
    }

    public static function validate_coupon($valid, $coupon) {
        return $valid && self::coupon_open($coupon);
    }

    public static function remove_outdated_coupons($cart) {
        foreach ($cart->get_coupons() as $coupon) {
            if (!self::coupon_open($coupon)) {
                $cart->remove_coupon($coupon->get_code());
            }
        }
    }
}
CC_Advent_Calendar::boot();
