<?php defined('ABSPATH') || exit; ?>
<section class="cc-advent" data-cc-advent data-endpoint="<?php echo esc_url($endpoint); ?>" aria-label="Kalendarz adwentowy CreativeCrafts">
    <div class="cc-advent__intro">
        <span class="cc-advent__stars" aria-hidden="true">✦ <span>✧</span> ✦</span>
        <p class="cc-advent__brand">CreativeCrafts<span>.pl</span></p>
        <h2>Kalendarz<br> adwentowy<span>.</span></h2>
        <p class="cc-advent__lead">Otwórz dzisiejsze okienko. Od 1 do 24 grudnia codziennie dostępne będą kolejne okienka.</p>
        <div class="cc-advent__trees" aria-hidden="true"><span></span><span></span><span></span></div>
    </div>
    <div class="cc-advent__display">
        <div class="cc-advent__heading">
            <p data-cal-status role="status">Sprawdzamy datę…</p>
            <button type="button" class="cc-advent__action" data-cal-retry hidden>Spróbuj ponownie</button>
            <span>1–24 grudnia <span data-cal-year></span></span>
        </div>
        <div class="cc-advent__frame">
            <div class="cc-advent__doors" aria-label="24 okienka, od 1 do 24 grudnia">
                <?php for ($day = 1; $day <= 24; ++$day) : ?>
                    <button class="cc-advent__door" type="button" data-day="<?php echo esc_attr($day); ?>" aria-label="<?php echo esc_attr($day . ' grudnia'); ?>">
                        <span class="cc-advent__number"><?php echo esc_html(sprintf('%02d', $day)); ?></span>
                        <?php if (24 === $day) : ?><span class="cc-advent__eve" aria-hidden="true">Wigilia ✦</span><?php endif; ?>
                        <span class="cc-advent__mark" aria-hidden="true"></span>
                    </button>
                <?php endfor; ?>
            </div>
        </div>
        <p class="cc-advent__note">Oferty dnia są dostępne do północy czasu polskiego.</p>
    </div>
    <dialog class="cc-advent__dialog" aria-labelledby="<?php echo esc_attr($dialog_id); ?>">
        <form method="dialog">
            <button class="cc-advent__close" type="submit" aria-label="Zamknij okienko">×</button>
        </form>
        <p class="cc-advent__date" data-dialog-date></p>
        <h3 id="<?php echo esc_attr($dialog_id); ?>" data-dialog-title></h3>
        <p class="cc-advent__body" data-dialog-body></p>
        <div class="cc-advent__coupon" data-dialog-coupon hidden>
            <code data-coupon-code></code>
            <button class="cc-advent__action" type="button" data-copy>Kopiuj kod</button>
        </div>
        <p class="cc-advent__feedback" data-feedback role="status"></p>
        <a class="cc-advent__action" data-dialog-link hidden>Zobacz w sklepie <span aria-hidden="true">↗</span></a>
    </dialog>
    <noscript>Włącz JavaScript, aby otwierać okienka.</noscript>
</section>
