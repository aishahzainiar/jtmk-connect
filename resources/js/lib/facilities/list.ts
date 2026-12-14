/** In the order of the buttons. Each one needs a room in rooms.ts, a picture and a name in lang. */
export const facilities = [
    'lab',
    'lecture',
    'lobby',
    'office',
    'student',
    'club',
] as const;

export type FacilityKey = (typeof facilities)[number];
