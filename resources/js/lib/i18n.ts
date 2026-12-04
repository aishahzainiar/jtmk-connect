/**
 * Interface text comes from lang/{ms,en}/{ui,account}.php. The server embeds the
 * chosen language in the first HTML response, so it is ready before any module runs.
 */
type Messages = { [key: string]: string | Messages };

type I18n = { locale: 'ms' | 'en'; messages: Messages };

const { locale: currentLocale, messages } = JSON.parse(
    document.getElementById('i18n')?.textContent ??
        '{"locale":"ms","messages":{}}',
) as I18n;

export const locale = currentLocale;

export function t(
    key: string,
    params: Record<string, string | number> = {},
): string {
    let value: string | Messages | undefined = messages;

    for (const part of key.split('.')) {
        value = typeof value === 'object' ? value[part] : undefined;
    }

    if (typeof value !== 'string') {
        return key;
    }

    return Object.entries(params).reduce(
        (text, [name, replacement]) =>
            text.replaceAll(`:${name}`, String(replacement)),
        value,
    );
}
