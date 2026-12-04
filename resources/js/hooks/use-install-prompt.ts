import { useSyncExternalStore } from 'react';

type InstallPromptEvent = Event & { prompt: () => Promise<unknown> };

let prompt: InstallPromptEvent | null = null;
const listeners = new Set<() => void>();

function set(next: InstallPromptEvent | null) {
    prompt = next;
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void) {
    listeners.add(listener);

    return () => {
        listeners.delete(listener);
    };
}

/** The browser offers this once, soon after loading, so app.tsx listens from the start. */
export function listenForInstallPrompt(): void {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        set(event as InstallPromptEvent);
    });
    window.addEventListener('appinstalled', () => set(null));
}

export function useInstallPrompt() {
    const available = useSyncExternalStore(subscribe, () => prompt);

    return {
        installed: window.matchMedia('(display-mode: standalone)').matches,
        /** Null where the browser has no install prompt, such as Safari. */
        install:
            available === null
                ? null
                : () => {
                      void available.prompt();
                      set(null);
                  },
    };
}
