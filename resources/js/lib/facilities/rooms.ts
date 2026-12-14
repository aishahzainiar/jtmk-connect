import type { FacilityKey } from '@/lib/facilities/list';
import {
    airConditioner,
    at,
    ball,
    bigScreen,
    bookshelf,
    box,
    chair,
    chartScreen,
    codeScreen,
    cup,
    desk,
    door,
    emptyRoom,
    keyboard,
    laptop,
    monitor,
    pinBoard,
    plant,
    ring,
    roundTable,
    rug,
    serverRack,
    sofa,
    soft,
    stool,
    tower,
    tube,
    whiteboard,
    window,
    workstation,
    type Room,
} from '@/lib/facilities/kit';

const CYAN = '#21e6f7';
const MAGENTA = '#ff4fd8';
const VIOLET = '#9d6bff';
const YELLOW = '#ffc83d';
const GREEN = '#3df0a2';

function lab(): Room {
    const room = emptyRoom({
        width: 12,
        depth: 9.4,
        floor: '#dfe6f5',
        floorLine: '#b9c5e0',
        wall: '#eef2fb',
        accentWall: '#2b1a5c',
        light: CYAN,
    });
    const { group, walls } = room;

    bigScreen(walls.north, 0, 3.4, chartScreen());
    whiteboard(walls.north, -3.8, 2.4);
    whiteboard(walls.north, 3.7, 2.2);
    window(walls.west, -2.6);
    window(walls.west, 0.4);
    airConditioner(walls.west, -1.1);
    door(walls.west, 3.4);
    window(walls.east, -2);
    window(walls.east, 1.5);
    airConditioner(walls.east, -0.2);
    whiteboard(walls.south, 0, 3);

    for (const [row, z] of [-1.5, 0.8, 3.1].entries()) {
        for (const [column, x] of [-3.5, -1.95, 1.95, 3.5].entries()) {
            workstation(
                group,
                x,
                z,
                0,
                row * 4 + column + 1,
                [CYAN, VIOLET, MAGENTA][row],
            );
        }
    }

    const teacher = at(group, -3.8, -3.4, Math.PI);
    desk(teacher, 1.8, 0.8, '#8a5a34');
    laptop(teacher, 0, 0, 40);
    cup(teacher, 0.6, 0.1, MAGENTA);
    chair(teacher, 0, 0.75, 0, '#2a2140');

    serverRack(room, 5.35, -4.1);
    plant(group, 5.4, 4.1, 1.1);
    plant(group, -5.5, -4.2);

    return room;
}

function lecture(): Room {
    const room = emptyRoom({
        width: 12,
        depth: 10.4,
        height: 4,
        floor: '#c99a6b',
        floorLine: '#a87a4c',
        planks: true,
        wall: '#f5ead8',
        accentWall: '#3d1a78',
        light: MAGENTA,
    });
    const { group, walls } = room;

    bigScreen(walls.north, 0, 4.6, chartScreen(), 1.05);
    whiteboard(walls.north, -4.2, 2.2);
    whiteboard(walls.north, 4.2, 2.2);
    window(walls.west, -0.5, 2);
    window(walls.west, 2.4, 2);
    airConditioner(walls.west, 1);
    door(walls.west, -3.4);
    window(walls.east, -1.5, 2);
    window(walls.east, 1.5, 2);

    // The place for the lecturer
    box(group, [8, 0.18, 2], [0, 0, -4], '#5c3a8f');
    box(group, [8, 0.03, 0.03], [0, 0.15, -2.99], MAGENTA, { glow: 2 });
    const stand = at(group, -2.9, -3.6, Math.PI, 0.18);
    soft(stand, [0.7, 1.05, 0.45], [0, 0, 0], '#8a5a34', 0.04);
    box(stand, [0.5, 0.04, 0.01], [0, 0.7, -0.23], CYAN, { glow: 2 });
    laptop(at(stand, 0, 0, 0, 0.3), 0, 0, 12);

    for (const x of [-3.2, 3.2]) {
        const speaker = at(group, x * 1.6, -4.7);
        box(speaker, [0.4, 1.5, 0.35], [0, 0, 0], '#1d1433');
        ring(speaker, 0.13, 0.02, [0, 1.15, 0.18], CYAN);
        ring(speaker, 0.13, 0.02, [0, 0.7, 0.18], MAGENTA);
    }

    // Each row stands higher than the one before it.
    for (let row = 0; row < 4; row++) {
        const z = -1.3 + row * 1.75;
        const height = row * 0.28;

        if (row > 0) {
            const depth = 5.2 - (z - 0.65);
            box(
                group,
                [12, 0.28, depth],
                [0, height - 0.28, z - 0.65 + depth / 2],
                row % 2 ? '#b98a5c' : '#c99a6b',
            );
            box(group, [12, 0.025, 0.025], [0, height - 0.04, z - 0.66], CYAN, {
                glow: 1.8,
            });
        }

        for (const side of [-1, 1]) {
            const bench = at(group, side * 2.95, z, 0, height);
            desk(bench, 4.3, 0.5);

            for (let seat = 0; seat < 5; seat++) {
                const x = (seat - 2) * 0.84;
                chair(
                    bench,
                    x,
                    0.58,
                    0,
                    ['#6a1bd1', '#0d9488', '#c2185b', '#2456c8'][row],
                );

                if ((seat + row * 2 + side) % 3 === 0) {
                    laptop(bench, x, 0.02, seat + row * 5);
                }
            }
        }
    }

    return room;
}

function lobby(): Room {
    const room = emptyRoom({
        width: 12,
        depth: 9,
        height: 3.8,
        floor: '#f1e8f7',
        floorLine: '#d3c1e6',
        wall: '#f7f0e2',
        accentWall: '#2a1257',
        light: MAGENTA,
    });
    const { group, walls, ceiling } = room;

    // The sign behind the counter: the hexagon of the logo
    ring(walls.north, 0.72, 0.045, [-2.6, 2.5, 0.1], CYAN, { corners: 6 });
    ring(walls.north, 0.5, 0.03, [-2.6, 2.5, 0.1], MAGENTA, { corners: 6 });
    ball(walls.north, 0.13, [-2.6, 2.5, 0.12], '#ffffff', { glow: 2 });

    for (const x of [-4.4, -0.8]) {
        box(walls.north, [0.06, 2.6, 0.04], [x, 0.7, 0.04], VIOLET, {
            glow: 2,
        });
    }

    bigScreen(walls.north, 3.2, 3, chartScreen(), 1.2);
    pinBoard(walls.west, 1.4, 3);
    window(walls.west, -2.4, 2.2);
    window(walls.east, -2, 2.4);
    window(walls.east, 1.6, 2.4);

    // The glass entrance
    for (const x of [-1, 1]) {
        box(walls.south, [1.9, 2.8, 0.06], [x, 0, 0.06], '#a5e4ff', {
            glow: 0.7,
        });
        box(walls.south, [0.05, 0.9, 0.06], [x * 0.16, 0.8, 0.14], '#e8c15a');
    }

    // The counter
    const counter = at(group, -2.6, -2.5);
    soft(counter, [3.6, 1.05, 0.6], [0, 0, 0], '#4b2a91', 0.08);
    soft(counter, [3.8, 0.07, 0.8], [0, 1.05, 0], '#ffffff', 0.03);
    box(counter, [3.3, 0.05, 0.02], [0, 0.22, 0.305], CYAN, { glow: 2.4 });
    box(counter, [3.3, 0.05, 0.02], [0, 0.82, 0.305], MAGENTA, { glow: 2.4 });
    monitor(counter, 0.8, 0.05, 3, 0.55, 1.12);
    monitor(counter, -0.9, 0.05, 7, 0.55, 1.12);
    tube(counter, 0.08, 0.2, [1.6, 1.12, 0], MAGENTA, { top: 0.11 });
    ball(counter, 0.16, [1.6, 1.42, 0], '#2fa866');
    chair(group, -3.4, -3.5, Math.PI, '#2a2140');
    chair(group, -1.8, -3.5, Math.PI, '#2a2140');

    // Where visitors wait
    rug(group, 2.6, 1.2, 2.3, '#6a1bd1', '#e7d6f5');
    sofa(group, 2.6, 2.9, 0, '#0d9488');
    sofa(group, 4.6, 0.9, Math.PI / 2, '#c2185b', 2);
    sofa(group, 0.6, 0.9, -Math.PI / 2, '#c2185b', 2);
    tube(group, 0.62, 0.05, [2.6, 0.38, 1], '#ffffff');
    tube(group, 0.3, 0.38, [2.6, 0, 1], '#4b2a91');
    box(group, [0.34, 0.03, 0.24], [2.45, 0.43, 0.95], CYAN);
    box(group, [0.3, 0.03, 0.22], [2.8, 0.43, 1.15], YELLOW);

    // A column with the globe of the department on it
    const globe = at(group, -2.6, 1.7);
    tube(globe, 0.5, 0.75, [0, 0, 0], '#4b2a91', { top: 0.4 });
    ring(globe, 0.42, 0.02, [0, 0.77, 0], CYAN).rotation.x = Math.PI / 2;
    const world = at(globe, 0, 0, 0, 1.5);
    ball(world, 0.42, [0, 0, 0], '#2456c8', { opacity: 0.85 });

    for (let i = 0; i < 4; i++) {
        ring(world, 0.45, 0.012, [0, 0, 0], i % 2 ? MAGENTA : CYAN).rotation.y =
            (i * Math.PI) / 4;
    }

    room.moves.push((time) => {
        world.rotation.y = time * 0.5;
        world.position.y = 1.5 + Math.sin(time * 1.5) * 0.06;
    });

    for (const x of [1.6, 2.6, 3.6]) {
        tube(ceiling, 0.012, 0.8, [x, -0.8, 1], '#1d1433');
        ball(ceiling, 0.16, [x, -0.9, 1], YELLOW, { glow: 1.6 });
    }

    plant(group, 5.4, -3.8, 1.35);
    plant(group, 5.4, 3.9, 1.2);
    plant(group, -5.4, -3.8, 1.35);
    plant(group, -5.4, 3.8, 1.2);

    return room;
}

function office(): Room {
    const room = emptyRoom({
        width: 12,
        depth: 9.4,
        floor: '#8d86ae',
        floorLine: '#7c759e',
        wall: '#f3eddf',
        accentWall: '#e4d8f3',
        light: VIOLET,
    });
    const { group, walls } = room;

    window(walls.west, -2.6);
    window(walls.west, 0.6);
    door(walls.west, 3.5);
    airConditioner(walls.west, -1);
    pinBoard(walls.north, 3.7, 2.6);
    window(walls.east, 0, 3);
    whiteboard(walls.south, 0, 3);

    for (const x of [-4.6, -2.85, -1.1]) {
        bookshelf(group, x, -4.45);
    }

    // Desks with a low screen around each one
    let seed = 60;

    for (const z of [-1.7, 1]) {
        for (const x of [-4.1, -1.7, 0.7]) {
            const booth = at(group, x, z);
            const colour = z < 0 ? '#0d9488' : '#6a1bd1';
            soft(booth, [2.3, 1.15, 0.07], [0, 0, -0.5], colour, 0.03);
            soft(booth, [0.07, 1.15, 1.5], [-1.15, 0, 0.22], '#efe7fb', 0.03);
            soft(booth, [0.07, 1.15, 1.5], [1.15, 0, 0.22], '#efe7fb', 0.03);
            desk(booth, 2.1, 0.75);
            monitor(booth, 0, -0.15, seed, 0.66);
            keyboard(booth, 0, 0.16);
            cup(booth, -0.6, 0.12, [MAGENTA, YELLOW, CYAN][seed % 3]);
            box(booth, [0.24, 0.07, 0.3], [0.72, 0.75, 0], YELLOW);
            box(booth, [0.22, 0.05, 0.28], [0.72, 0.82, 0], '#c2185b');
            // Notes on the screen
            box(booth, [0.14, 0.14, 0.01], [-0.8, 0.92, -0.455], YELLOW);
            box(booth, [0.14, 0.14, 0.01], [-0.6, 0.95, -0.455], MAGENTA);
            chair(booth, 0, 0.72, ((seed % 5) - 2) * 0.2, '#2a2140');
            seed++;
        }
    }

    // A table to talk
    rug(group, 4, 1.4, 1.65, '#2a1257', '#c9b5ea');
    roundTable(group, 4, 1.4, 0.8);

    for (let i = 0; i < 4; i++) {
        const angle = (i * Math.PI) / 2 + 0.5;
        chair(
            group,
            4 + Math.sin(angle) * 1.15,
            1.4 + Math.cos(angle) * 1.15,
            angle,
            '#c2185b',
        );
    }

    const table = at(group, 4, 1.4);
    laptop(table, 0, 0.35, 81);
    cup(table, -0.35, -0.1, CYAN);

    // Printer and drawers
    const cabinet = at(group, 3.1, -4.2);

    for (const x of [0, 0.62, 1.24]) {
        soft(cabinet, [0.58, 1.1, 0.55], [x, 0, 0], '#d8cfe8', 0.03);

        for (const y of [0.2, 0.53, 0.86]) {
            box(cabinet, [0.2, 0.03, 0.03], [x, y, 0.28], '#6b5b78');
        }
    }

    soft(cabinet, [0.75, 0.42, 0.5], [0.62, 1.1, 0], '#ffffff', 0.05);
    box(cabinet, [0.22, 0.1, 0.01], [0.82, 1.36, 0.252], CYAN, { glow: 1.6 });
    box(cabinet, [0.45, 0.02, 0.2], [0.55, 1.2, 0.3], '#ffffff');

    // A corner to rest
    sofa(group, 3, 4, 0, '#0d9488', 2);
    plant(group, 5.3, -4, 1.3);
    plant(group, 5.4, 4, 1.1);
    plant(group, 0.4, -4.3, 1.1);

    return room;
}

function student(): Room {
    const room = emptyRoom({
        width: 12,
        depth: 9.4,
        floor: '#dcb684',
        floorLine: '#bd9460',
        planks: true,
        wall: '#fdf3df',
        accentWall: '#0f766e',
        light: YELLOW,
    });
    const { group, walls, ceiling } = room;

    for (const [i, colour] of [YELLOW, MAGENTA, CYAN].entries()) {
        ring(walls.north, 0.32 + i * 0.2, 0.03, [3.4, 2.2, 0.08], colour);
    }

    bigScreen(walls.north, 0, 2.6, codeScreen(21), 1.3);
    window(walls.west, -2.2, 2.6);
    window(walls.west, 1.2, 2.6);
    pinBoard(walls.east, 0, 3);
    door(walls.south, 3);

    // Round tables
    const tables: [number, number][] = [
        [-1.6, 1.1],
        [1.5, 2.7],
        [2.2, -0.4],
    ];
    const colours = [MAGENTA, '#2456c8', YELLOW, '#0d9488'];

    for (const [i, [x, z]] of tables.entries()) {
        roundTable(group, x, z, 0.72, ['#ffffff', '#f4e3c8', '#ffffff'][i]);

        for (let seat = 0; seat < 4; seat++) {
            const angle = (seat * Math.PI) / 2 + i * 0.5;
            stool(
                group,
                x + Math.sin(angle) * 1.05,
                z + Math.cos(angle) * 1.05,
                colours[(seat + i) % 4],
            );
        }

        const top = at(group, x, z, i * 0.5);
        laptop(top, 0, 0.32, 30 + i);
        cup(top, 0.4, 0, colours[i]);
        box(top, [0.25, 0.04, 0.18], [-0.35, 0.75, -0.2], colours[i + 1]);
    }

    // A high table along the windows
    const bar = at(group, -5.4, -0.5, Math.PI / 2);
    soft(bar, [5.6, 0.07, 0.55], [0, 1, 0], '#8a5a34', 0.02);

    for (const x of [-2.6, 0, 2.6]) {
        box(bar, [0.08, 1, 0.4], [x, 0, 0], '#3b2a5c');
    }

    for (let i = 0; i < 5; i++) {
        const x = (i - 2) * 1.1;
        tube(bar, 0.2, 0.04, [x, 0, 0.65], '#2a2140');
        tube(bar, 0.03, 0.66, [x, 0.03, 0.65], '#8d86a8', { metal: true });
        tube(bar, 0.19, 0.08, [x, 0.68, 0.65], colours[i % 4]);

        if (i % 2 === 0) {
            laptop(at(bar, 0, 0, 0, 0.32), x, 0.02, 50 + i);
        }
    }

    // Bean bags
    rug(group, -3, -3, 1.5, MAGENTA, '#fbe3f5');

    for (const [i, [x, z]] of (
        [
            [-3.9, -3.2],
            [-2.2, -3.5],
            [-2.8, -2.1],
        ] as const
    ).entries()) {
        const bag = ball(group, 0.55, [x, 0.36, z], colours[i]);
        bag.scale.set(1, 0.66, 1);
        ball(group, 0.36, [x, 0.62, z - 0.14], colours[i]).scale.y = 0.75;
    }

    // Machines with snacks and drinks
    for (const [i, x] of [4.1, 5.15].entries()) {
        const machine = at(group, x, -4.2);
        soft(
            machine,
            [0.95, 1.95, 0.75],
            [0, 0, 0],
            ['#c2185b', '#2456c8'][i],
            0.05,
        );
        box(machine, [0.6, 1.3, 0.02], [-0.1, 0.5, 0.38], '#dff6ff', {
            glow: 0.9,
        });

        for (let row = 0; row < 4; row++) {
            for (let item = 0; item < 4; item++) {
                box(
                    machine,
                    [0.1, 0.19, 0.04],
                    [-0.31 + item * 0.14, 0.56 + row * 0.31, 0.4],
                    colours[(row + item + i) % 4],
                );
            }
        }

        box(machine, [0.12, 0.3, 0.02], [0.35, 1.1, 0.38], CYAN, { glow: 2 });
        box(machine, [0.6, 0.18, 0.02], [-0.1, 0.18, 0.38], '#140b26');
    }

    bookshelf(group, 5.75, 0.2, -Math.PI / 2, 1.8, 3);

    // Table tennis
    const tennis = at(group, 4.4, 3, Math.PI / 2);
    box(tennis, [2, 0.06, 1.15], [0, 0.72, 0], '#2456c8');
    box(tennis, [2.02, 0.065, 0.03], [0, 0.72, 0], '#ffffff');
    box(tennis, [0.02, 0.17, 1.25], [0, 0.78, 0], '#ffffff', { opacity: 0.7 });

    for (const x of [-0.8, 0.8]) {
        box(tennis, [0.06, 0.72, 0.9], [x, 0, 0], '#3b2a5c');
    }

    const ping = ball(tennis, 0.045, [0, 0.9, 0], YELLOW, { glow: 1 });
    room.moves.push((time) => {
        const step = time * 0.9;
        const across = Math.abs((step % 2) - 1) * 2 - 1;
        ping.position.x = across * 0.9;
        ping.position.z = Math.sin(step * 1.3) * 0.25;
        // Two jumps over each half of the table
        ping.position.y = 0.83 + Math.abs(Math.cos(across * Math.PI)) * 0.28;
    });

    for (const x of [-3, 0, 3]) {
        tube(ceiling, 0.012, 0.6, [x, -0.6, 1], '#1d1433');
        tube(ceiling, 0.28, 0.2, [x, -0.78, 1], YELLOW, { top: 0.1, glow: 1 });
    }

    plant(group, 5.4, -2.4, 1.1);
    plant(group, -5.4, 3.9, 1.3);

    return room;
}

/** A small robot that waves. */
function robot(room: Room, x: number, z: number) {
    const body = at(room.group, x, z, 0.5);
    tube(body, 0.95, 0.16, [0, 0, 0], '#2a1257');
    ring(body, 0.95, 0.025, [0, 0.16, 0], CYAN).rotation.x = Math.PI / 2;

    const figure = at(body, 0, 0, 0, 0.16);

    for (const side of [-1, 1]) {
        soft(figure, [0.24, 0.16, 0.4], [side * 0.18, 0, 0.04], '#4b2a91');
        tube(figure, 0.07, 0.35, [side * 0.18, 0.14, 0], '#b9b4cc', {
            metal: true,
        });
    }

    soft(figure, [0.68, 0.68, 0.46], [0, 0.46, 0], '#ffffff', 0.12);
    ring(figure, 0.13, 0.025, [0, 0.82, 0.24], MAGENTA);
    ball(figure, 0.07, [0, 0.82, 0.22], CYAN, { glow: 2.4 });

    const head = at(figure, 0, 0, 0, 1.2);
    soft(head, [0.6, 0.44, 0.44], [0, 0, 0], '#ffffff', 0.13);
    soft(head, [0.48, 0.27, 0.05], [0, 0.08, 0.2], '#140b26', 0.02);
    ball(head, 0.05, [-0.11, 0.22, 0.23], CYAN, { glow: 3 });
    ball(head, 0.05, [0.11, 0.22, 0.23], CYAN, { glow: 3 });
    tube(head, 0.015, 0.2, [0, 0.43, 0], '#b9b4cc');
    ball(head, 0.05, [0, 0.66, 0], MAGENTA, { glow: 3 });

    const arm = (side: number) => {
        const shoulder = at(figure, side * 0.4, 0, 0, 1);
        ball(shoulder, 0.1, [0, 0, 0], '#4b2a91');
        tube(shoulder, 0.06, 0.42, [0, -0.45, 0], '#b9b4cc', { metal: true });
        ball(shoulder, 0.1, [0, -0.5, 0], MAGENTA);

        return shoulder;
    };

    arm(-1).rotation.z = -0.25;
    const waving = arm(1);
    waving.rotation.z = 2.6;
    room.moves.push((time) => {
        waving.rotation.z = 2.6 + Math.sin(time * 5) * 0.3;
        head.rotation.y = Math.sin(time * 0.9) * 0.35;
    });
}

/** A drone that stays in the air. */
function drone(room: Room, x: number, z: number) {
    const body = at(room.group, x, z, 0, 2.3);
    soft(body, [0.34, 0.12, 0.34], [0, 0, 0], '#1d1433', 0.05);
    ball(body, 0.05, [0, 0.02, 0.17], MAGENTA, { glow: 3 });
    const blades: ReturnType<typeof box>[] = [];

    for (const [side, end] of [
        [1, 1],
        [1, -1],
        [-1, 1],
        [-1, -1],
    ]) {
        const beam = box(body, [0.04, 0.03, 0.5], [0, 0.05, 0], '#4b2a91');
        beam.rotation.y = Math.atan2(side, end);
        beam.translateZ(0.25);
        ring(
            body,
            0.17,
            0.014,
            [side * 0.35, 0.1, end * 0.35],
            side === end ? CYAN : MAGENTA,
        ).rotation.x = Math.PI / 2;
        blades.push(
            box(
                body,
                [0.3, 0.01, 0.03],
                [side * 0.35, 0.1, end * 0.35],
                '#ffffff',
            ),
        );
    }

    room.moves.push((time) => {
        body.position.y = 2.3 + Math.sin(time * 1.6) * 0.14;
        body.position.x = x + Math.sin(time * 0.6) * 0.35;
        body.rotation.y = Math.sin(time * 0.4) * 0.6;

        for (const blade of blades) {
            blade.rotation.y = time * 18;
        }
    });
}

function club(): Room {
    const room = emptyRoom({
        width: 12,
        depth: 9.4,
        floor: '#2c1f52',
        floorLine: '#553c94',
        wall: '#3a2470',
        accentWall: '#1b0d3d',
        light: MAGENTA,
    });
    const { group, walls } = room;

    // A game controller in neon
    const sign = at(walls.north, 0, 0.1, 0, 2.35);
    ring(sign, 0.42, 0.035, [-0.75, 0, 0], CYAN);
    ring(sign, 0.42, 0.035, [0.75, 0, 0], MAGENTA);
    box(sign, [0.8, 0.06, 0.05], [0, 0.28, 0], VIOLET, { glow: 2.4 });
    box(sign, [0.8, 0.06, 0.05], [0, -0.3, 0], VIOLET, { glow: 2.4 });
    box(sign, [0.4, 0.08, 0.05], [-0.75, -0.04, 0], CYAN, { glow: 2.4 });
    box(sign, [0.08, 0.4, 0.05], [-0.75, -0.2, 0], CYAN, { glow: 2.4 });
    const buttons: [number, number, string][] = [
        [0.75, 0.17, YELLOW],
        [0.75, -0.17, GREEN],
        [0.58, 0, CYAN],
        [0.92, 0, MAGENTA],
    ];

    for (const [x, y, colour] of buttons) {
        ball(sign, 0.065, [x, y, 0], colour, { glow: 2.4 });
    }

    // Computers for games
    for (const [i, x] of [-4.2, -2.1, 2.1, 4.2].entries()) {
        const colour = [CYAN, MAGENTA, GREEN, YELLOW][i];
        const place = at(group, x, -3.8);
        desk(place, 1.8, 0.8, '#1d1433');
        box(place, [1.78, 0.025, 0.02], [0, 0.69, 0.4], colour, { glow: 2.4 });
        monitor(place, -0.1, -0.15, 90 + i, 0.95);
        keyboard(place, -0.1, 0.2, colour);
        tower(place, 0.72, 0.75, -0.1, colour);
        chair(place, -0.1, 0.85, (i - 1.5) * 0.2, colour);
    }

    robot(room, 0, 0.5);
    drone(room, 3, 0.6);

    // The workbench, with a 3D printer that is busy
    const bench = at(group, -5.3, 0.6, Math.PI / 2);
    desk(bench, 4.2, 0.9, '#8a5a34');
    const printer = at(bench, -1.2, 0, 0, 0.75);
    box(printer, [0.75, 0.07, 0.65], [0, 0, 0], '#1d1433');

    for (const side of [-1, 1]) {
        box(printer, [0.05, 0.8, 0.05], [side * 0.34, 0.07, -0.2], '#b9b4cc');
    }

    box(printer, [0.75, 0.06, 0.06], [0, 0.84, -0.2], '#1d1433');
    tube(printer, 0.14, 0.26, [0, 0.08, 0.02], MAGENTA, { top: 0.06 });
    box(printer, [0.7, 0.03, 0.04], [0, 0.46, -0.16], '#b9b4cc');
    const nozzle = box(printer, [0.12, 0.14, 0.14], [0, 0.4, -0.05], CYAN, {
        glow: 1.4,
    });
    room.moves.push((time) => {
        nozzle.position.x = Math.sin(time * 2.2) * 0.2;
    });

    laptop(bench, 0.1, 0, 77);
    box(bench, [0.4, 0.04, 0.28], [0.9, 0.75, 0], '#0d7a4f');

    for (let i = 0; i < 4; i++) {
        box(
            bench,
            [0.06, 0.04, 0.06],
            [0.77 + i * 0.09, 0.79, 0.03],
            NEONS[i],
            {
                glow: 1.6,
            },
        );
    }

    soft(bench, [0.4, 0.25, 0.3], [1.6, 0.75, 0], '#c2185b', 0.03);
    stool(group, -4.3, -0.5, CYAN);
    stool(group, -4.3, 0.8, MAGENTA);
    pinBoard(walls.west, -1.2, 2.6);
    airConditioner(walls.west, 2.6);

    // Prizes
    const shelf = bookshelf(group, 5.75, -1.2, -Math.PI / 2, 2, 2);

    for (const [i, x] of [-0.65, 0, 0.65].entries()) {
        const size = i === 1 ? 1.3 : 1;
        tube(shelf, 0.1 * size, 0.07, [x, 0.96, 0], '#1d1433');
        tube(shelf, 0.025, 0.14 * size, [x, 1.02, 0], '#f0b429');
        tube(shelf, 0.05, 0.2 * size, [x, 1.13, 0], '#f0b429', {
            top: 0.13 * size,
            metal: true,
        });
    }

    bigScreen(walls.east, 1.9, 2.4, codeScreen(99), 1.1);
    door(walls.south, -3, '#4b2a91');
    rug(group, 3.4, 2.7, 1.5, CYAN, '#24144a');

    for (const [i, [bx, bz]] of (
        [
            [2.8, 3.3],
            [4.2, 2.9],
            [3.1, 1.9],
        ] as const
    ).entries()) {
        const bag = ball(group, 0.52, [bx, 0.34, bz], NEONS[i]);
        bag.scale.set(1, 0.66, 1);
    }

    serverRack(room, -5.4, 3.9, Math.PI / 2);

    return room;
}

const NEONS = [MAGENTA, VIOLET, GREEN, YELLOW];

export const rooms: Record<FacilityKey, () => Room> = {
    lab,
    lecture,
    lobby,
    office,
    student,
    club,
};
