<?php defined('ABSPATH') || exit; ?>
<div class="wrap">
    <h1>Kalendarz adwentowy CreativeCrafts</h1>
    <?php if (isset($_GET['saved']) && '1' === $_GET['saved']) : ?>
        <div class="notice notice-success is-dismissible"><p>Zapisano ustawienia kalendarza.</p></div>
    <?php endif; ?>
    <p>Umieść <code>[cc_kalendarz_adwentowy]</code> na stronie o adresie <code>/kalendarz-adwentowy/</code>. Na stronie głównej możesz użyć <code>[cc_kalendarz_link]</code>.</p>
    <p>Dodaj tytuł, aby zaplanować niespodziankę. Przy rabacie wpisz kod z <strong>Marketing → Kupony</strong> i ustaw w jego edycji pole <strong>Kalendarz — dzień kuponu</strong> na tę samą datę.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('cc_advent_save'); ?>
        <input type="hidden" name="action" value="cc_advent_save">
        <p><label><input type="checkbox" name="cc_launcher" value="1" <?php checked($settings['launcher'], 1); ?>> Pokaż pływający prezent w sklepie</label></p>
        <p><label for="cc_launcher_page">Strona kalendarza</label> <?php wp_dropdown_pages(array(
            'name' => 'cc_launcher_page', 'selected' => $settings['launcher_page'],
            'show_option_none' => 'Domyślnie /kalendarz-adwentowy/', 'option_none_value' => '0',
        )); ?></p>
        <p><label>Rok kampanii <input type="number" name="cc_year" min="2000" max="2099" required value="<?php echo esc_attr($settings['year']); ?>"></label></p>
        <?php for ($day = 1; $day <= 24; ++$day) :
            $entry = $settings['days'][$day] ?? array();
            $date = self::day_date($settings['year'], $day);
            $configured = !empty($entry['title']);
            $coupon = $entry['coupon'] ?? '';
            $state = !$configured ? 'Puste' : (
                $coupon && !self::scheduled_coupon($coupon, $date) ? 'Sprawdź kod i datę kuponu' : 'Uzupełnione'
            );
            ?>
            <details style="max-width:780px;background:#fff;border:1px solid #c3c4c7;padding:12px 16px;margin-bottom:6px">
                <summary style="cursor:pointer"><strong><?php echo esc_html($day . ' grudnia'); ?></strong> · <?php echo esc_html($state); ?></summary>
                <p><label>Tytuł<br><input type="text" class="large-text" name="cc_days[<?php echo esc_attr($day); ?>][title]" value="<?php echo esc_attr($entry['title'] ?? ''); ?>" maxlength="120"></label></p>
                <p><label>Treść niespodzianki<br><textarea class="large-text" rows="3" name="cc_days[<?php echo esc_attr($day); ?>][body]"><?php echo esc_textarea($entry['body'] ?? ''); ?></textarea></label></p>
                <p><label>Adres produktu lub kategorii (opcjonalnie)<br><input type="url" class="large-text" name="cc_days[<?php echo esc_attr($day); ?>][url]" value="<?php echo esc_attr($entry['url'] ?? ''); ?>"></label></p>
                <p><label>Kod kuponu WooCommerce (opcjonalnie)<br><input type="text" class="regular-text" name="cc_days[<?php echo esc_attr($day); ?>][coupon]" value="<?php echo esc_attr($coupon); ?>"></label></p>
            </details>
        <?php endfor; ?>
        <?php submit_button('Zapisz kalendarz'); ?>
    </form>
</div>
