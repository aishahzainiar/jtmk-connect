import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

/** Everything is measured in metres, and y is the height of the bottom of a shape. */
type Size = [width: number, height: number, depth: number];
type Place = [x: number, y: number, z: number];
type Parent = THREE.Object3D;

type Finish = {
    /** Shines by itself, like a screen or a lamp. */
    glow?: number;
    texture?: THREE.Texture;
    opacity?: number;
    metal?: boolean;
};

export type Side = 'north' | 'south' | 'west' | 'east';

export type Room = {
    group: THREE.Group;
    /** Hidden while the camera is behind them, so that the inside stays visible. */
    walls: Record<Side, THREE.Group>;
    ceiling: THREE.Group;
    width: number;
    depth: number;
    height: number;
    /** Called for every picture, with the time in seconds. */
    moves: ((time: number) => void)[];
};

function finish(colour: string, options: Finish = {}) {
    const { glow = 0, texture, opacity = 1, metal } = options;

    return new THREE.MeshStandardMaterial({
        color: glow && texture ? '#000000' : colour,
        map: glow ? null : (texture ?? null),
        emissive: glow ? (texture ? '#ffffff' : colour) : '#000000',
        emissiveMap: glow ? (texture ?? null) : null,
        // Brighter than this, a colour turns white.
        emissiveIntensity: texture ? glow : Math.min(glow, 1),
        roughness: metal ? 0.3 : 0.75,
        metalness: metal ? 0.6 : 0,
        transparent: opacity < 1,
        opacity,
    });
}

function add(
    parent: Parent,
    geometry: THREE.BufferGeometry,
    [x, y, z]: Place,
    colour: string,
    options?: Finish,
): THREE.Mesh {
    const mesh = new THREE.Mesh(geometry, finish(colour, options));
    mesh.position.set(x, y, z);
    mesh.castShadow = !options?.glow && (options?.opacity ?? 1) === 1;
    mesh.receiveShadow = true;
    parent.add(mesh);

    return mesh;
}

export function box(
    parent: Parent,
    size: Size,
    [x, y, z]: Place,
    colour: string,
    options?: Finish,
) {
    return add(
        parent,
        new THREE.BoxGeometry(...size),
        [x, y + size[1] / 2, z],
        colour,
        options,
    );
}

/** A box with round edges, for furniture. */
export function soft(
    parent: Parent,
    size: Size,
    [x, y, z]: Place,
    colour: string,
    radius = 0.05,
    options?: Finish,
) {
    const most = Math.min(...size) / 2 - 0.001;

    return add(
        parent,
        new RoundedBoxGeometry(...size, 3, Math.min(radius, most)),
        [x, y + size[1] / 2, z],
        colour,
        options,
    );
}

export function tube(
    parent: Parent,
    radius: number,
    height: number,
    [x, y, z]: Place,
    colour: string,
    options?: Finish & { top?: number },
) {
    return add(
        parent,
        new THREE.CylinderGeometry(options?.top ?? radius, radius, height, 28),
        [x, y + height / 2, z],
        colour,
        options,
    );
}

/** Here y is the height of the middle. */
export function ball(
    parent: Parent,
    radius: number,
    place: Place,
    colour: string,
    options?: Finish,
) {
    return add(
        parent,
        new THREE.SphereGeometry(radius, 24, 16),
        place,
        colour,
        options,
    );
}

export function ring(
    parent: Parent,
    radius: number,
    thickness: number,
    place: Place,
    colour: string,
    { glow = 2, corners = 48 }: { glow?: number; corners?: number } = {},
) {
    return add(
        parent,
        new THREE.TorusGeometry(radius, thickness, 10, corners),
        place,
        colour,
        { glow },
    );
}

/** A group that can be placed and turned as one thing. */
export function at(parent: Parent, x: number, z: number, turn = 0, y = 0) {
    const group = new THREE.Group();
    group.position.set(x, y, z);
    group.rotation.y = turn;
    parent.add(group);

    return group;
}

/** The same numbers every time, so that a room always looks the same. */
function dice(seed: number) {
    let state = seed * 7919 + 17;

    return () => {
        state = (state * 16807) % 2147483647;

        return state / 2147483647;
    };
}

function paint(
    width: number,
    height: number,
    draw: (context: CanvasRenderingContext2D) => void,
) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d');

    if (context) {
        draw(context);
    }

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;

    return texture;
}

const NEON = ['#21e6f7', '#ff4fd8', '#9d6bff', '#ffc83d', '#3df0a2'];

/** Lines of code in colours. There are no words in the rooms. */
export function codeScreen(seed: number) {
    const next = dice(seed);

    return paint(256, 160, (c) => {
        c.fillStyle = '#0c1230';
        c.fillRect(0, 0, 256, 160);
        c.fillStyle = '#1b2554';
        c.fillRect(0, 0, 44, 160);

        for (let row = 0; row < 11; row++) {
            let x = 56 + Math.floor(next() * 3) * 14;

            for (let word = 0; word < 1 + next() * 3 && x < 220; word++) {
                const length = 14 + next() * 44;
                c.fillStyle = NEON[Math.floor(next() * NEON.length)];
                c.fillRect(x, 12 + row * 13, Math.min(length, 244 - x), 6);
                x += length + 8;
            }
        }
    });
}

/** A slide with a chart on it. */
export function chartScreen() {
    return paint(512, 288, (c) => {
        const background = c.createLinearGradient(0, 0, 512, 288);
        background.addColorStop(0, '#1a0f45');
        background.addColorStop(1, '#0a4a78');
        c.fillStyle = background;
        c.fillRect(0, 0, 512, 288);

        [90, 140, 110, 180, 210].forEach((height, i) => {
            c.fillStyle = NEON[i];
            c.fillRect(48 + i * 46, 250 - height, 30, height);
        });

        c.lineWidth = 26;
        [0.5, 0.3, 0.2].reduce((from, part, i) => {
            const to = from + part * Math.PI * 2;
            c.strokeStyle = NEON[i];
            c.beginPath();
            c.arc(400, 140, 62, from, to - 0.06);
            c.stroke();

            return to;
        }, -Math.PI / 2);
    });
}

function bookTexture(seed: number) {
    const next = dice(seed);
    const colours = [
        '#6a1bd1',
        '#0d9488',
        '#c2185b',
        '#e0a526',
        '#2456c8',
        '#f1e4d0',
        '#3b2a5c',
    ];

    return paint(256, 64, (c) => {
        c.fillStyle = '#2a1c12';
        c.fillRect(0, 0, 256, 64);

        for (let x = 2; x < 244;) {
            const width = 7 + next() * 10;
            const height = 38 + next() * 22;
            c.fillStyle = colours[Math.floor(next() * colours.length)];
            c.fillRect(x, 64 - height, width - 1.5, height);
            c.fillStyle = 'rgba(255,255,255,0.45)';
            c.fillRect(x + 2, 64 - height + 8, width - 5.5, 4);
            x += next() > 0.9 ? width + 12 : width;
        }
    });
}

function floorTexture(colour: string, line: string, planks: boolean) {
    const texture = paint(256, 256, (c) => {
        const next = dice(5);
        c.fillStyle = colour;
        c.fillRect(0, 0, 256, 256);

        if (planks) {
            for (let row = 0; row < 8; row++) {
                c.fillStyle = `rgba(60,25,0,${next() * 0.16})`;
                c.fillRect(0, row * 32, 256, 32);
                c.fillStyle = line;
                c.fillRect(0, row * 32, 256, 1.5);
                c.fillRect((row * 97) % 256, row * 32, 1.5, 32);
            }
        } else {
            c.strokeStyle = line;
            c.lineWidth = 3;
            c.strokeRect(0, 0, 256, 256);
        }
    });
    texture.wrapS = THREE.RepeatWrapping;
    texture.wrapT = THREE.RepeatWrapping;

    return texture;
}

/** A floor, four walls with a glowing line along the floor, and a ceiling with lamps. */
export function emptyRoom({
    width,
    depth,
    height = 3.4,
    floor,
    floorLine,
    planks = false,
    wall,
    accentWall = wall,
    light,
}: {
    width: number;
    depth: number;
    height?: number;
    floor: string;
    floorLine: string;
    planks?: boolean;
    wall: string;
    /** The colour of the wall at the front. */
    accentWall?: string;
    light: string;
}): Room {
    const group = new THREE.Group();
    const thickness = 0.16;

    box(
        group,
        [width + thickness * 2, 0.3, depth + thickness * 2],
        [0, -0.32, 0],
        '#241440',
    );
    const ground = floorTexture(floor, floorLine, planks);
    const tile = planks ? 2.4 : 1.2;
    ground.repeat.set(width / tile, depth / tile);
    box(group, [width, 0.02, depth], [0, -0.02, 0], '#ffffff', {
        texture: ground,
    }).castShadow = false;

    // Seen from its own group, every wall runs along x and faces +z.
    const side = (x: number, z: number, turn: number, length: number) => {
        const face = at(group, x, z, turn);
        const isFront = turn === 0;
        box(
            face,
            [length + thickness * 2, height, thickness],
            [0, 0, -thickness / 2],
            isFront ? accentWall : wall,
        ).castShadow = false;
        box(face, [length, 0.05, 0.03], [0, 0.04, 0.015], light, { glow: 2 });

        return face;
    };

    const ceiling = at(group, 0, 0, 0, height);
    box(ceiling, [width, 0.1, depth], [0, 0, 0], '#f3eefb').castShadow = false;

    for (const x of [-width / 4, width / 4]) {
        for (const z of [-depth / 4, depth / 4]) {
            box(ceiling, [1.6, 0.04, 0.5], [x, -0.04, z], '#ffffff', {
                glow: 1.6,
            });
        }
    }

    return {
        group,
        walls: {
            north: side(0, -depth / 2, 0, width),
            south: side(0, depth / 2, Math.PI, width),
            west: side(-width / 2, 0, Math.PI / 2, depth),
            east: side(width / 2, 0, -Math.PI / 2, depth),
        },
        ceiling,
        width,
        depth,
        height,
        moves: [],
    };
}

// On a wall

export function window(wall: Parent, x: number, width = 2.2) {
    box(wall, [width + 0.16, 1.66, 0.06], [x, 0.92, 0.03], '#f7f2ff');
    const sky = paint(8, 128, (c) => {
        const colours = c.createLinearGradient(0, 0, 0, 128);
        colours.addColorStop(0, '#59b7f5');
        colours.addColorStop(0.7, '#c9ecff');
        colours.addColorStop(1, '#ffe9c7');
        c.fillStyle = colours;
        c.fillRect(0, 0, 8, 128);
    });
    box(wall, [width, 1.5, 0.02], [x, 1, 0.07], '#ffffff', {
        glow: 0.9,
        texture: sky,
    });
    box(wall, [0.06, 1.5, 0.05], [x, 1, 0.08], '#f7f2ff');
}

export function whiteboard(wall: Parent, x: number, width = 2.2) {
    box(wall, [width + 0.1, 1.3, 0.05], [x, 0.95, 0.03], '#8d86a8');
    box(wall, [width, 1.2, 0.03], [x, 1, 0.06], '#ffffff');
    const lines: [string, number, number, number][] = [
        ['#2456c8', -0.25, 1.95, 0.4],
        ['#c2185b', -0.15, 1.75, 0.6],
        ['#0d9488', -0.3, 1.55, 0.3],
    ];

    for (const [colour, shift, y, length] of lines) {
        box(
            wall,
            [width * length, 0.035, 0.01],
            [x + width * shift * 0.5, y, 0.08],
            colour,
        );
    }

    box(wall, [width * 0.6, 0.04, 0.12], [x, 0.93, 0.1], '#8d86a8');
}

export function bigScreen(
    wall: Parent,
    x: number,
    width: number,
    texture: THREE.Texture,
    y = 1,
) {
    const height = (width * 9) / 16;
    box(
        wall,
        [width + 0.14, height + 0.14, 0.08],
        [x, y - 0.07, 0.05],
        '#140b26',
    );
    box(wall, [width, height, 0.02], [x, y, 0.1], '#ffffff', {
        glow: 1.1,
        texture,
    });
}

export function airConditioner(wall: Parent, x: number) {
    soft(wall, [1.3, 0.36, 0.28], [x, 2.75, 0.16], '#ffffff', 0.08);
    box(wall, [1.05, 0.03, 0.02], [x, 2.83, 0.31], '#21e6f7', { glow: 1.5 });
}

export function door(wall: Parent, x: number, colour = '#7a4a2b') {
    box(wall, [1.12, 2.3, 0.06], [x, 0, 0.03], '#f7f2ff');
    box(wall, [0.96, 2.2, 0.06], [x, 0, 0.06], colour);
    box(wall, [0.2, 0.9, 0.02], [x + 0.2, 1.05, 0.1], '#bfe9ff', {
        glow: 0.6,
    });
    ball(wall, 0.05, [x - 0.36, 1.05, 0.13], '#e8c15a', { metal: true });
}

/** Papers in many colours, pinned on a board. */
export function pinBoard(wall: Parent, x: number, width = 2.2) {
    const next = dice(width * 10);
    box(wall, [width + 0.12, 1.42, 0.05], [x, 0.94, 0.03], '#6b4528');
    box(wall, [width, 1.3, 0.03], [x, 1, 0.06], '#d9a868');
    const columns = Math.floor(width / 0.42);

    for (let column = 0; column < columns; column++) {
        for (let row = 0; row < 3; row++) {
            const paper = box(
                wall,
                [0.28, 0.32, 0.01],
                [
                    x - width / 2 + 0.24 + column * 0.42,
                    1.06 + row * 0.41,
                    0.085,
                ],
                ['#ffffff', ...NEON][Math.floor(next() * 6)],
            );
            paper.rotation.z = (next() - 0.5) * 0.2;
        }
    }
}

// On the floor. Whoever uses a thing looks towards -z.

export function plant(parent: Parent, x: number, z: number, size = 1) {
    const group = at(parent, x, z);
    group.scale.setScalar(size);
    tube(group, 0.2, 0.42, [0, 0, 0], '#f7f2ff', { top: 0.27 });
    tube(group, 0.235, 0.02, [0, 0.41, 0], '#4a2f1d');

    for (let i = 0; i < 11; i++) {
        const leaf = ball(
            group,
            0.34,
            [0, 0.8 + (i % 3) * 0.16, 0],
            ['#2fa866', '#1c8750', '#4cc27d'][i % 3],
        );
        leaf.scale.set(0.24, 1.05, 0.1);
        leaf.rotation.set(0, (i * Math.PI * 2) / 5.5, 0);
        leaf.rotateX(0.35 + (i % 3) * 0.2);
        leaf.translateY(0.12);
    }
}

export function chair(
    parent: Parent,
    x: number,
    z: number,
    turn = 0,
    colour = '#6a1bd1',
) {
    const group = at(parent, x, z, turn);

    for (let i = 0; i < 5; i++) {
        const foot = box(group, [0.05, 0.04, 0.28], [0, 0.04, 0], '#2a2140');
        foot.rotation.y = (i * Math.PI * 2) / 5;
        foot.translateZ(0.14);
    }

    tube(group, 0.035, 0.36, [0, 0.06, 0], '#8d86a8', { metal: true });
    soft(group, [0.48, 0.09, 0.46], [0, 0.42, 0], colour, 0.04);
    const back = soft(group, [0.44, 0.52, 0.08], [0, 0.56, 0.23], colour);
    back.rotation.x = 0.12;
}

export function stool(parent: Parent, x: number, z: number, colour: string) {
    tube(parent, 0.19, 0.04, [x, 0, z], '#2a2140');
    tube(parent, 0.035, 0.42, [x, 0.03, z], '#8d86a8', { metal: true });
    tube(parent, 0.2, 0.08, [x, 0.44, z], colour);
}

export function desk(
    parent: Parent,
    width: number,
    depth: number,
    top = '#f4e3c8',
) {
    soft(parent, [width, 0.05, depth], [0, 0.7, 0], top, 0.02);

    for (const x of [-1, 1]) {
        box(
            parent,
            [0.05, 0.7, depth * 0.85],
            [(x * (width - 0.12)) / 2, 0, 0],
            '#3b2a5c',
        );
    }

    box(parent, [width - 0.16, 0.4, 0.03], [0, 0.28, -depth * 0.35], '#4f3a7a');
}

export function monitor(
    parent: Parent,
    x: number,
    z: number,
    seed: number,
    width = 0.6,
    y = 0.75,
) {
    box(parent, [0.24, 0.02, 0.18], [x, y, z], '#1d1433');
    box(parent, [0.04, 0.16, 0.03], [x, y, z], '#1d1433');
    box(
        parent,
        [width, width * 0.62, 0.035],
        [x, y + 0.12, z + 0.02],
        '#140b26',
    );
    box(
        parent,
        [width - 0.04, width * 0.62 - 0.04, 0.01],
        [x, y + 0.14, z + 0.04],
        '#ffffff',
        { glow: 1.1, texture: codeScreen(seed) },
    );
}

export function laptop(parent: Parent, x: number, z: number, seed: number) {
    box(parent, [0.36, 0.02, 0.25], [x, 0.75, z], '#b9b4cc', { metal: true });
    const lid = at(parent, x, z - 0.12, 0, 0.77);
    lid.rotation.x = -0.25;
    box(lid, [0.36, 0.24, 0.015], [0, 0, 0], '#b9b4cc', { metal: true });
    box(lid, [0.33, 0.21, 0.01], [0, 0.015, 0.01], '#ffffff', {
        glow: 1.1,
        texture: codeScreen(seed),
    });
}

export function keyboard(parent: Parent, x: number, z: number, glow?: string) {
    soft(parent, [0.42, 0.025, 0.14], [x, 0.75, z], '#2a2140', 0.01);

    if (glow) {
        box(parent, [0.38, 0.006, 0.1], [x, 0.775, z], glow, { glow: 1.3 });
    }

    soft(parent, [0.06, 0.03, 0.1], [x + 0.3, 0.75, z], '#2a2140', 0.014);
}

export function tower(
    parent: Parent,
    x: number,
    y: number,
    z: number,
    glow: string,
) {
    box(parent, [0.18, 0.4, 0.4], [x, y, z], '#1d1433');
    box(parent, [0.02, 0.32, 0.01], [x, y + 0.04, z + 0.205], glow, {
        glow: 2.4,
    });
}

/** A desk with a computer, and a chair in front of it. */
export function workstation(
    parent: Parent,
    x: number,
    z: number,
    turn: number,
    seed: number,
    colour: string,
) {
    const group = at(parent, x, z, turn);
    desk(group, 1.5, 0.7);
    monitor(group, -0.1, -0.12, seed);
    keyboard(group, -0.1, 0.17);
    tower(group, 0.55, 0.75, -0.08, colour);
    chair(group, -0.1, 0.72, (dice(seed)() - 0.5) * 0.7, colour);

    return group;
}

export function bookshelf(
    parent: Parent,
    x: number,
    z: number,
    turn = 0,
    width = 1.6,
    shelves = 4,
) {
    const group = at(parent, x, z, turn);
    const step = 0.46;
    const height = shelves * step + 0.06;
    box(group, [width, height, 0.03], [0, 0, -0.15], '#5c3a22');

    for (const side of [-1, 1]) {
        box(group, [0.05, height, 0.34], [(side * width) / 2, 0, 0], '#8a5a34');
    }

    for (let i = 0; i <= shelves; i++) {
        box(group, [width, 0.04, 0.34], [0, i * step, 0], '#8a5a34');

        if (i < shelves) {
            box(
                group,
                [width - 0.08, 0.34, 0.2],
                [0, i * step + 0.04, 0],
                '#ffffff',
                { texture: bookTexture(i + x * 3 + z) },
            );
        }
    }

    return group;
}

export function sofa(
    parent: Parent,
    x: number,
    z: number,
    turn: number,
    colour: string,
    seats = 3,
) {
    const group = at(parent, x, z, turn);
    const width = seats * 0.72;
    soft(group, [width + 0.4, 0.3, 0.85], [0, 0.1, 0], colour, 0.09);
    soft(group, [width + 0.4, 0.6, 0.24], [0, 0.3, 0.36], colour, 0.1);

    for (const side of [-1, 1]) {
        soft(
            group,
            [0.22, 0.52, 0.85],
            [side * (width / 2 + 0.12), 0.1, 0],
            colour,
            0.09,
        );
    }

    for (let i = 0; i < seats; i++) {
        soft(
            group,
            [0.69, 0.16, 0.62],
            [(i - (seats - 1) / 2) * 0.72, 0.38, -0.08],
            '#f7f2ff',
            0.07,
        );
    }
}

export function roundTable(
    parent: Parent,
    x: number,
    z: number,
    radius = 0.6,
    colour = '#f7f2ff',
) {
    tube(parent, radius * 0.5, 0.04, [x, 0, z], '#2a2140');
    tube(parent, 0.05, 0.7, [x, 0.02, z], '#8d86a8', { metal: true });
    tube(parent, radius, 0.05, [x, 0.7, z], colour);
}

export function rug(
    parent: Parent,
    x: number,
    z: number,
    radius: number,
    outside: string,
    inside: string,
) {
    tube(parent, radius, 0.015, [x, 0, z], outside).castShadow = false;
    tube(parent, radius * 0.8, 0.02, [x, 0, z], inside).castShadow = false;
}

export function cup(parent: Parent, x: number, z: number, colour: string) {
    tube(parent, 0.035, 0.09, [x, 0.75, z], colour, { top: 0.045 });
}

/** A cabinet for servers. Its lights blink. */
export function serverRack(room: Room, x: number, z: number, turn = 0) {
    const group = at(room.group, x, z, turn);
    box(group, [0.75, 2.1, 0.75], [0, 0, 0], '#140b26');

    for (let row = 0; row < 8; row++) {
        box(group, [0.63, 0.17, 0.02], [0, 0.18 + row * 0.23, 0.38], '#33245c');

        for (let i = 0; i < 4; i++) {
            const lamp = box(
                group,
                [0.045, 0.045, 0.01],
                [-0.22 + i * 0.1, 0.24 + row * 0.23, 0.395],
                NEON[(row + i) % NEON.length],
                { glow: 2.5 },
            );
            const material = lamp.material as THREE.MeshStandardMaterial;
            room.moves.push((time) => {
                material.emissiveIntensity =
                    Math.sin(time * (2 + i) + row * 1.7) > -0.2 ? 1 : 0.1;
            });
        }
    }
}
