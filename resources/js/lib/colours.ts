/**
 * Categories keep one colour in the database, and some colours are too light for the cream pages.
 * This makes a colour dark enough to see, and keeps its hue.
 */
export function neon(colour: string): string {
    return `oklch(from ${colour} min(l, 0.6) c h)`;
}
