import type { ComputedRef, Ref } from 'vue';
import { computed, onMounted, ref } from 'vue';
import type { Appearance, ResolvedAppearance } from '@/types';

export type { Appearance, ResolvedAppearance };

export type UseAppearanceReturn = {
    appearance: Ref<Appearance>;
    resolvedAppearance: ComputedRef<ResolvedAppearance>;
    updateAppearance: (value: Appearance) => void;
    toggleAppearance: () => void;
};

const STORAGE_KEY = 'appearance';
const LIGHT_THEME_COLOR = '#f9fafc';
const DARK_THEME_COLOR = '#0a0d13';

const appearance = ref<Appearance>('system');
const systemPrefersDark = ref(false);

function isAppearance(value: unknown): value is Appearance {
    return value === 'light' || value === 'dark' || value === 'system';
}

function mediaQuery(): MediaQueryList | null {
    if (
        typeof window === 'undefined' ||
        typeof window.matchMedia !== 'function'
    ) {
        return null;
    }

    return window.matchMedia('(prefers-color-scheme: dark)');
}

function readSystemPreference(): boolean {
    return mediaQuery()?.matches ?? false;
}

function readStoredAppearance(): Appearance {
    if (typeof window === 'undefined') {
        return 'system';
    }

    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);

        return isAppearance(stored) ? stored : 'system';
    } catch {
        return 'system';
    }
}

function resolve(value: Appearance): ResolvedAppearance {
    if (value === 'system') {
        return systemPrefersDark.value ? 'dark' : 'light';
    }

    return value;
}

/**
 * Persist the choice for both hydration paths: localStorage drives the
 * pre-paint inline script, while the cookie lets SSR render the right class.
 * "system" removes the override instead of pinning a value.
 */
function writeStoredAppearance(value: Appearance): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        if (value === 'system') {
            window.localStorage.removeItem(STORAGE_KEY);
        } else {
            window.localStorage.setItem(STORAGE_KEY, value);
        }
    } catch {
        // Storage can be blocked; the theme still applies for this visit.
    }

    if (value === 'system') {
        document.cookie = `${STORAGE_KEY}=;path=/;max-age=0;SameSite=Lax`;
    } else {
        const maxAge = 60 * 60 * 24 * 365;

        document.cookie = `${STORAGE_KEY}=${value};path=/;max-age=${maxAge};SameSite=Lax`;
    }
}

/**
 * Reflect an appearance value on the document: Tailwind's dark tokens use
 * the class, the <meta name="color-scheme"> drives native UI colors, and the
 * theme-color meta matches browser chrome to the canvas.
 */
export function updateTheme(value: Appearance): void {
    if (typeof window === 'undefined') {
        return;
    }

    const resolved: ResolvedAppearance =
        value === 'system'
            ? readSystemPreference()
                ? 'dark'
                : 'light'
            : value;

    document.documentElement.classList.toggle('dark', resolved === 'dark');

    const colorScheme = document.querySelector<HTMLMetaElement>(
        'meta[name="color-scheme"]',
    );

    if (colorScheme) {
        colorScheme.content = value === 'system' ? 'light dark' : value;
    }

    const themeColor = document.querySelector<HTMLMetaElement>(
        'meta[name="theme-color"]',
    );

    if (themeColor) {
        themeColor.content =
            resolved === 'dark' ? DARK_THEME_COLOR : LIGHT_THEME_COLOR;
    }
}

let listenersAttached = false;

function attachListeners(): void {
    if (listenersAttached || typeof window === 'undefined') {
        return;
    }

    listenersAttached = true;

    // Follow OS scheme changes only while the site is in system mode.
    mediaQuery()?.addEventListener('change', () => {
        systemPrefersDark.value = readSystemPreference();
        updateTheme(readStoredAppearance());
    });

    // Keep tabs in sync when another tab changes or clears the override.
    window.addEventListener('storage', (event) => {
        if (event.key !== null && event.key !== STORAGE_KEY) {
            return;
        }

        const next = readStoredAppearance();

        appearance.value = next;
        systemPrefersDark.value = readSystemPreference();
        updateTheme(next);
    });
}

function readQueryTheme(): ResolvedAppearance | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const theme = new URLSearchParams(window.location.search).get('theme');

    return theme === 'light' || theme === 'dark' ? theme : null;
}

export function initializeTheme(): void {
    if (typeof window === 'undefined') {
        return;
    }

    // Embedded widget iframes receive their scheme from the host page and
    // keep it updated via postMessage instead of site-wide storage.
    const queryTheme = readQueryTheme();

    if (queryTheme !== null) {
        updateTheme(queryTheme);

        return;
    }

    updateTheme(readStoredAppearance());
    attachListeners();
}

export function useAppearance(): UseAppearanceReturn {
    onMounted(() => {
        systemPrefersDark.value = readSystemPreference();
        appearance.value = readStoredAppearance();
        updateTheme(appearance.value);
        attachListeners();
    });

    const resolvedAppearance = computed<ResolvedAppearance>(() =>
        resolve(appearance.value),
    );

    function updateAppearance(value: Appearance): void {
        appearance.value = value;
        writeStoredAppearance(value);
        updateTheme(value);
    }

    /**
     * Two-state flip for the compact toggle: store the opposite of what is
     * rendered now. If that matches the system preference, clear the override
     * so future OS changes keep working (only checked at storage time).
     */
    function toggleAppearance(): void {
        const target: Appearance =
            resolvedAppearance.value === 'dark' ? 'light' : 'dark';
        const systemPreference: ResolvedAppearance = readSystemPreference()
            ? 'dark'
            : 'light';

        updateAppearance(target === systemPreference ? 'system' : target);
    }

    return {
        appearance,
        resolvedAppearance,
        updateAppearance,
        toggleAppearance,
    };
}
