import { useEffect, useState } from 'react';

/**
 * Seconds left until `endsAt`, ticking every second and stopping at zero.
 */
export function useSecondsLeft(endsAt: string | null): number {
    const [seconds, setSeconds] = useState(() => secondsUntil(endsAt));

    useEffect(() => {
        setSeconds(secondsUntil(endsAt));
        const timer = window.setInterval(() => setSeconds(secondsUntil(endsAt)), 1000);

        return () => window.clearInterval(timer);
    }, [endsAt]);

    return seconds;
}

function secondsUntil(endsAt: string | null): number {
    return endsAt ? Math.max(0, Math.floor((new Date(endsAt).getTime() - Date.now()) / 1000)) : 0;
}

/**
 * "02:14:09", with the days in front ("6 hari 02:14:09") when more than a
 * day is left. The day label comes from the caller so it can be translated.
 */
export function formatCountdown(seconds: number, daysLabel: (days: number) => string): string {
    const days = Math.floor(seconds / 86400);
    const clock = [Math.floor((seconds % 86400) / 3600), Math.floor((seconds % 3600) / 60), seconds % 60]
        .map((part) => String(part).padStart(2, '0'))
        .join(':');

    return days > 0 ? `${daysLabel(days)} ${clock}` : clock;
}
