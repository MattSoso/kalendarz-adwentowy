CreativeCrafts — Kalendarz adwentowy 0.4.1
==========================================

Wymagania
WordPress 6.3+, PHP 7.4+. WooCommerce jest wymagany do zarządzania ofertami i do obsługi kuponów. Samą planszę można wyświetlić również bez WooCommerce.

Instalacja
1. W WordPressie wybierz Wtyczki → Dodaj nową → Wyślij wtyczkę na serwer.
2. Wybierz ZIP i włącz wtyczkę.
3. Utwórz stronę o adresie /kalendarz-adwentowy/ i dodaj do bloku Krótki kod:
   [cc_kalendarz_adwentowy]
   W Elementorze użyj widżetu Shortcode. Na stronie kalendarza najlepiej sprawdzi się szeroki kontener.
4. Do menu możesz dodać link do tej strony. W treści strony głównej możesz też wkleić:
   [cc_kalendarz_link]
   Inny adres: [cc_kalendarz_link url="https://creativecrafts.pl/inny-adres/" tekst="Otwórz okienko"]
5. Ustawienia ofert znajdziesz pod WooCommerce → Kalendarz adwentowy.
6. Skrót jest domyślnie włączony i pojawia się, gdy strona kalendarza jest publiczna. W ustawieniach możesz wskazać inną stronę albo wyłączyć skrót po kampanii. Na desktopie prezent podnosi się nad strzałkę „Przejdź w górę” motywu Blocksy, gdy przyciski nachodziłyby na siebie. Na telefonie w klasycznym sklepie i w widoku „Odkrywaj” skrót ma formę pionowej zakładki przy prawej krawędzi. Jest ukryty na stronie kalendarza oraz na koszyku i stronie zamówienia.

Planowanie niespodzianki
- Ustaw rok kampanii, otwórz wybrany dzień i uzupełnij tytuł. Treść i link są opcjonalne.
- Okienko może zawierać samą wiadomość albo polecenie produktu. Jeśli ma zawierać rabat, utwórz osobny kupon w Marketing → Kupony i wpisz jego kod w okienku.
- W kuponie ustaw pole „Kalendarz — dzień kuponu” na tę samą datę. Dla rabatu na ramkę wybierz „Rabat procentowy”, wpisz np. 10 i dodaj ramkę w zakładce „Ograniczenia użytkowania” → „Produkty”. Skorzystaj z osobnego kodu dla każdego dnia, w którym planujesz rabat.
- Pole „Kalendarz — dzień kuponu” zapewnia ważność wyłącznie w tym dniu od 00:00 do północy czasu Europe/Warsaw. Pozostaw standardową datę wygaśnięcia pustą lub ustaw ją po dniu promocji. WooCommerce stosuje własne ograniczenia kuponu.
- Gdy kod jest wpisany, ale kupon jest nieopublikowany, ma inną datę lub jest niedostępny, okienko nie ujawni treści oferty. Panel wskazuje niezgodność kodu i daty po zapisaniu.
- Przy zakończeniu kampanii zostaw wtyczkę aktywną albo wycofaj dedykowane kupony adwentowe w WooCommerce. Po wyłączeniu wtyczki jej reguła daty przestaje obowiązywać.

Podgląd
Otwórz podglad-kalendarza.html z archiwum w przeglądarce. Możesz przełączać daty testowe. Kod i oferta w podglądzie są przykładowe i nie wpływają na sklep.
Sprawdź pierwszą właściwą ofertę i ograniczenie produktu na kopii sklepu przed publikacją kalendarza.
