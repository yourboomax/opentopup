import { route as ziggyRoute } from 'ziggy-js';

type Params = Record<string, string | number | null | undefined> | string | number;

/**
 * Absolute URLs from Laravel's route names. Ziggy reads the base URL from
 * the page, so links keep working in a sub folder like /opentopup/public.
 */
export function route(name: string, params?: Params): string {
    return ziggyRoute(name, params as never, true);
}

export function isCurrent(name: string): boolean {
    return ziggyRoute().current(name);
}
