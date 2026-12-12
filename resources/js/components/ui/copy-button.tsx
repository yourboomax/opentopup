import { useT } from '@/lib/i18n';
import { AnimatePresence, motion } from 'framer-motion';
import { Check, Copy } from 'lucide-react';
import { useState } from 'react';

export function CopyButton({ value }: { value: string }) {
    const t = useT();
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(value);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 1600);
        } catch {
            // Clipboard is blocked on plain http in some browsers, the value
            // stays visible for manual copying.
        }
    };

    return (
        <button
            type="button"
            onClick={copy}
            aria-label={t('Copy')}
            className="grid size-8 shrink-0 place-items-center rounded-lg text-slate-500 transition hover:bg-white hover:text-brand-600 dark:hover:bg-white/10"
        >
            <AnimatePresence mode="wait" initial={false}>
                <motion.span
                    key={copied ? 'done' : 'copy'}
                    initial={{ scale: 0.5, opacity: 0 }}
                    animate={{ scale: 1, opacity: 1 }}
                    exit={{ scale: 0.5, opacity: 0 }}
                >
                    {copied ? <Check className="size-4 text-emerald-500" /> : <Copy className="size-4" />}
                </motion.span>
            </AnimatePresence>
        </button>
    );
}
