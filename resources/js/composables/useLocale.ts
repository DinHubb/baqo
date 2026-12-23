import { usePage } from '@inertiajs/vue3';
import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import type { Localized } from '@/data/site';
import ru from '@/i18n/ru.json';
import tg from '@/i18n/tg.json';

export type Locale = 'ru' | 'tg';

export type TranslationParams = Record<string, string | number>;

export const locales: { code: Locale; name: string; language: string }[] = [
    { code: 'ru', name: 'Русский', language: 'ru-RU' },
    { code: 'tg', name: 'Тоҷикӣ', language: 'tg-TJ' },
];

const messages: Record<Locale, unknown> = { ru, tg };

/**
 * Prefix of non-default locale in the URL: ru has none, tg lives under /tg.
 */
function prefixFor(code: Locale): string {
    return code === 'ru' ? '' : `/${code}`;
}

function lookup(source: unknown, key: string): unknown {
    return key
        .split('.')
        .reduce<unknown>(
            (node, part) =>
                node && typeof node === 'object'
                    ? (node as Record<string, unknown>)[part]
                    : undefined,
            source,
        );
}

function interpolate(text: string, params?: TranslationParams): string {
    if (!params) {
        return text;
    }

    return text.replace(/\{(\w+)\}/g, (match, name: string) =>
        params[name] !== undefined ? String(params[name]) : match,
    );
}

/**
 * Site translations (ru / tg) and locale-aware links.
 * The current locale comes from the shared Inertia prop set by the SetLocale middleware.
 */
export function useLocale() {
    const page = usePage();

    const locale = computed<Locale>(() =>
        page.props.locale === 'tg' ? 'tg' : 'ru',
    );

    function t(key: string, params?: TranslationParams): string {
        const value = lookup(messages[locale.value], key);

        return typeof value === 'string' ? interpolate(value, params) : key;
    }

    /** Raw structured messages (arrays / objects) from the locale file. */
    function tm<T>(key: string): T {
        return lookup(messages[locale.value], key) as T;
    }

    function content<T>(key: string): ComputedRef<T> {
        return computed(() => tm<T>(key));
    }

    function l<T>(value: Localized<T>): T;
    function l<T>(value: Localized<T> | null | undefined): T | undefined;
    function l<T>(value: Localized<T> | null | undefined): T | undefined {
        if (!value) {
            return undefined;
        }

        return locale.value === 'tg' ? value.tg : value.ru;
    }

    /** Path in the current locale: localePath('/order') → '/tg/order' for tg. */
    function localePath(path: string): string {
        const prefix = prefixFor(locale.value);

        if (path === '/' || path.startsWith('/#')) {
            return prefix ? `${prefix}${path.slice(1)}` : path;
        }

        return `${prefix}${path}`;
    }

    /** Current URL rewritten for another locale. */
    function switchLocalePath(code: Locale): string {
        const current = prefixFor(locale.value);
        const url = page.url;
        const bare =
            current && url.startsWith(current)
                ? url.slice(current.length) || '/'
                : url;
        const target = prefixFor(code);

        if (!target) {
            return bare;
        }

        return bare === '/' ? target : `${target}${bare}`;
    }

    function price(amount: number): string {
        return t('common.price', { n: amount.toLocaleString('ru-RU') });
    }

    function plusPrice(amount: number): string {
        return t('common.plusPrice', { n: amount.toLocaleString('ru-RU') });
    }

    return {
        locale,
        t,
        tm,
        content,
        l,
        localePath,
        switchLocalePath,
        price,
        plusPrice,
    };
}
