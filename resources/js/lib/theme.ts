import { useCallback, useEffect, useState } from 'react';

export type Theme = 'light' | 'dark';

function systemPrefersDark(): boolean {
    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

function currentTheme(): Theme {
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

export function useTheme(): { theme: Theme; toggle: () => void } {
    const [theme, setTheme] = useState<Theme>(() => (typeof document === 'undefined' ? 'light' : currentTheme()));

    useEffect(() => {
        document.documentElement.classList.toggle('dark', theme === 'dark');
    }, [theme]);

    const toggle = useCallback(() => {
        setTheme((previous) => {
            const next: Theme = previous === 'dark' ? 'light' : 'dark';

            // Forget the choice when it matches the system again, so the
            // store keeps following the OS from then on.
            if ((next === 'dark') === systemPrefersDark()) {
                localStorage.removeItem('theme');
            } else {
                localStorage.setItem('theme', next);
            }

            return next;
        });
    }, []);

    return { theme, toggle };
}
