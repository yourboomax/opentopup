import { useShared } from '@/lib/utils';
import { useCallback } from 'react';

export type Translate = (key: string, replace?: Record<string, string | number>) => string;

/**
 * English strings are the keys, lang/{locale}.json holds translations, the
 * same files Laravel's __() helper reads.
 */
export function useT(): Translate {
    const { translations } = useShared();

    return useCallback(
        (key, replace) => {
            let text = translations?.[key] ?? key;

            for (const [name, value] of Object.entries(replace ?? {})) {
                text = text.replaceAll(`:${name}`, String(value));
            }

            return text;
        },
        [translations],
    );
}
