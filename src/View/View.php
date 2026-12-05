<?php

declare(strict_types=1);

namespace App\View;

use App\Domain\Entity\User;
use App\Domain\ValueObject\TimeRange;
use App\I18n\Translator;
use App\Security\Ability;
use App\Security\Authorization;
use App\Security\ContentSecurityPolicy;
use App\Security\Csrf;
use App\Security\SessionInterface;
use DateTimeInterface;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Renderer szablonów PHP z katalogu templates/. Wewnątrz szablonu $this wskazuje na ten obiekt.
 *
 * Zasada kodowania wyjścia: metody zwracające tekst do wstawienia w HTML (t, url, asset, csrfField…)
 * zwracają go już zakodowanego. Dane z bazy i od użytkownika wypisujemy zawsze przez e().
 */
final class View
{
    /** @var array<string, mixed> */
    private array $shared = [];

    public function __construct(
        private readonly string $templatesPath,
        private readonly string $publicPath,
        private readonly Translator $translator,
        private readonly Csrf $csrf,
        private readonly ContentSecurityPolicy $csp,
        private readonly Authorization $authorization,
        private readonly SessionInterface $session,
    ) {
    }

    /**
     * Dane dostępne we wszystkich szablonach, np. zalogowany użytkownik.
     */
    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], ?string $layout = 'layout/base'): string
    {
        $content = $this->renderFile($template, $data);

        return $layout === null ? $content : $this->renderFile($layout, ['content' => $content] + $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function partial(string $template, array $data = []): string
    {
        return $this->renderFile($template, $data);
    }

    public function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    /**
     * @param array<string, string|int|float> $params
     */
    public function t(string $key, array $params = []): string
    {
        return $this->e($this->translator->trans($key, $params));
    }

    /**
     * Tłumaczenie jako zwykły tekst (bez kodowania HTML), np. etykiety opcji przekazywane do partiala,
     * który sam koduje wyjście. Do bezpośredniego wypisania w HTML służy t().
     *
     * @param array<string, string|int|float> $params
     */
    public function translate(string $key, array $params = []): string
    {
        return $this->translator->trans($key, $params);
    }

    public function locale(): string
    {
        return $this->translator->locale();
    }

    /**
     * @return list<string>
     */
    public function locales(): array
    {
        return $this->translator->supportedLocales();
    }

    /**
     * @param array<string, string|int|null> $query puste wartości są pomijane
     */
    public function url(string $path, array $query = []): string
    {
        $query = array_filter($query, static fn (string|int|null $value): bool => $value !== null && $value !== '');

        return $this->e($path . ($query === [] ? '' : '?' . http_build_query($query)));
    }

    /**
     * Adres pliku z public/assets z wersją zależną od daty modyfikacji (przeglądarka pobierze nową wersję po zmianie).
     */
    public function asset(string $path): string
    {
        $file = $this->publicPath . '/assets/' . ltrim($path, '/');
        $version = is_file($file) ? (string) filemtime($file) : '0';

        return $this->e('/assets/' . ltrim($path, '/') . '?v=' . $version);
    }

    /**
     * Komunikaty ustawione przed przekierowaniem (wzorzec POST → redirect → GET).
     * Pobierane dopiero przy renderowaniu strony, więc przekierowanie po drodze ich nie gubi.
     *
     * @return array<string, string> typ (success|warning|error) => treść
     */
    public function flashes(): array
    {
        $messages = [];

        foreach (['success', 'warning', 'error'] as $type) {
            $message = $this->session->pullFlash($type);

            if (is_string($message)) {
                $messages[$type] = $message;
            }
        }

        return $messages;
    }

    /**
     * Data i godzina w formacie bieżącego języka (lang/*.php: format.datetime).
     */
    public function dateTime(?DateTimeInterface $value): string
    {
        return $value === null ? '–' : $this->e($value->format($this->translator->trans('format.datetime')));
    }

    public function date(?DateTimeInterface $value): string
    {
        return $value === null ? '–' : $this->e($value->format($this->translator->trans('format.date')));
    }

    /**
     * Termin rezerwacji: „20.10.2026 08:00–16:00” w obrębie dnia, pełne daty, gdy obejmuje kilka dni.
     */
    public function period(TimeRange $period): string
    {
        $sameDay = $period->start->format('Y-m-d') === $period->end->format('Y-m-d');

        return $this->dateTime($period->start) . '–' . ($sameDay ? $this->e($period->end->format('H:i')) : $this->dateTime($period->end));
    }

    /**
     * Teksty interfejsu potrzebne w JavaScripcie (klucze js.*) jako JSON do bloku <script type="application/json">.
     * Flagi JSON_HEX_* sprawiają, że w danych nie da się zamknąć znacznika </script>.
     */
    public function jsTranslations(): string
    {
        $catalog = $this->translator->catalog($this->translator->locale());
        $messages = array_filter($catalog, static fn (string $key): bool => str_starts_with($key, 'js.'), ARRAY_FILTER_USE_KEY);

        return json_encode(
            $messages,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );
    }

    /**
     * Liczba z separatorem tysięcy bieżącego języka, np. „2 500” po polsku i „2,500” po angielsku.
     */
    public function number(int|float $value, int $decimals = 0): string
    {
        return $this->e(number_format(
            $value,
            $decimals,
            $this->translator->trans('format.decimal_separator'),
            $this->translator->trans('format.thousands_separator'),
        ));
    }

    /**
     * Czy bieżąca strona należy do sekcji menu, np. /forklifts/4 do „Wózki” (aria-current="page").
     */
    public function isCurrentSection(string $sectionPath): bool
    {
        $path = (string) ($this->shared['currentPath'] ?? '');
        $section = rtrim($sectionPath, '/');

        // Strona główna „/” jest bieżąca tylko sama dla siebie, inaczej pasowałaby do każdej ścieżki.
        return $path === $sectionPath || ($section !== '' && str_starts_with($path, $section . '/'));
    }

    public function currentUser(): ?User
    {
        $user = $this->shared['currentUser'] ?? null;

        return $user instanceof User ? $user : null;
    }

    /**
     * Tylko do decyzji, co pokazać w interfejsie. Właściwą kontrolę dostępu robi backend.
     */
    public function can(Ability $ability): bool
    {
        $user = $this->currentUser();

        return $user !== null && $this->authorization->can($user, $ability);
    }

    public function csrfToken(): string
    {
        return $this->e($this->csrf->token());
    }

    public function csrfField(): string
    {
        return sprintf('<input type="hidden" name="%s" value="%s">', Csrf::FIELD_NAME, $this->csrfToken());
    }

    public function cspNonce(): string
    {
        return $this->e($this->csp->nonce());
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderFile(string $template, array $data): string
    {
        if (preg_match('#^[a-z0-9_-]+(/[a-z0-9_-]+)*$#', $template) !== 1) {
            throw new InvalidArgumentException(sprintf('Niepoprawna nazwa szablonu: %s.', $template));
        }

        $file = $this->templatesPath . '/' . $template . '.php';

        if (!is_file($file)) {
            throw new RuntimeException(sprintf('Brak szablonu %s.', $template));
        }

        $level = ob_get_level();
        ob_start();

        try {
            $this->includeTemplate($file, $data + $this->shared);

            return (string) ob_get_clean();
        } catch (Throwable $e) {
            // Porzucamy częściowo wyrenderowany HTML, żeby nie wymieszał się ze stroną błędu.
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $__data
     */
    private function includeTemplate(string $__file, array $__data): void
    {
        extract($__data, EXTR_SKIP);

        require $__file;
    }
}
