import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import type { FacilityKey } from '@/lib/facilities/list';
import { rooms } from '@/lib/facilities/rooms';

export type View = 'outside' | 'inside';

type Position = { eye: THREE.Vector3; target: THREE.Vector3; fov: number };

const MOVE_SECONDS = 1.1;

/** Draws one room on a canvas, and lets the user turn it. */
export function createStage(
    canvas: HTMLCanvasElement,
    key: FacilityKey,
    { isCalm = false }: { isCalm?: boolean } = {},
) {
    const renderer = new THREE.WebGLRenderer({
        canvas,
        antialias: true,
        alpha: true,
    });
    renderer.setPixelRatio(Math.min(globalThis.devicePixelRatio, 2));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    const scene = new THREE.Scene();
    const room = rooms[key]();
    scene.add(room.group);

    scene.add(new THREE.HemisphereLight('#ffffff', '#b8a0d8', 1.7));
    const sun = new THREE.DirectionalLight('#fff4e0', 2.2);
    sun.position.set(5, 12, 7);
    sun.castShadow = true;
    sun.shadow.mapSize.set(2048, 2048);
    sun.shadow.bias = -0.0004;
    sun.shadow.normalBias = 0.03;
    Object.assign(sun.shadow.camera, {
        left: -10,
        right: 10,
        top: 10,
        bottom: -10,
    });
    scene.add(sun);

    for (const [colour, x, z] of [
        ['#21e6f7', -4, 2],
        ['#ff4fd8', 4, -2],
    ] as const) {
        const lamp = new THREE.PointLight(colour, 9, 9);
        lamp.position.set(x, 2.6, z);
        scene.add(lamp);
    }

    const camera = new THREE.PerspectiveCamera(32, 1, 0.05, 120);
    const controls = new OrbitControls(camera, canvas);
    controls.enablePan = false;
    controls.enableDamping = !isCalm;

    let view: View = 'outside';
    let isTurning = !isCalm;
    let frame = 0;
    let move: { from: Position; to: Position; start: number } | null = null;
    const clock = new THREE.Clock();

    const positionOf = (wanted: View): Position => {
        if (wanted === 'inside') {
            // Almost at the place of the camera, so that a drag looks around.
            const eye = new THREE.Vector3(0, 1.95, room.depth / 2 - 1);

            return {
                eye,
                target: eye.clone().add(new THREE.Vector3(0, -0.015, -0.1)),
                fov: 72,
            };
        }

        // A narrow screen needs more distance.
        const distance = 24.5 * Math.max(1, 1.45 / camera.aspect);

        return {
            eye: new THREE.Vector3(0.62, 0.62, 0.78)
                .normalize()
                .multiplyScalar(distance),
            target: new THREE.Vector3(0, 0.3, 0),
            fov: 32,
        };
    };

    const limits = () => {
        const isInside = view === 'inside';
        controls.enableZoom = !isInside;
        controls.minDistance = isInside ? 0 : 8;
        controls.maxDistance = isInside ? 1 : 60;
        controls.minPolarAngle = isInside ? Math.PI * 0.25 : 0.15;
        controls.maxPolarAngle = isInside ? Math.PI * 0.75 : Math.PI * 0.47;
        // Inside, the room follows the finger.
        controls.rotateSpeed = isInside ? -0.35 : 0.8;
        controls.autoRotate = isTurning && !isCalm;
        controls.autoRotateSpeed = isInside ? -0.5 : 0.9;
    };

    const place = ({ eye, target, fov }: Position) => {
        camera.position.copy(eye);
        controls.target.copy(target);
        camera.fov = fov;
        camera.updateProjectionMatrix();
        camera.lookAt(target);
    };

    const point = new THREE.Vector3();
    const hideWalls = () => {
        for (const wall of Object.values(room.walls)) {
            // In the group of a wall, the inside of the room is at +z.
            point.copy(camera.position);
            wall.visible = wall.worldToLocal(point).z > 0;
        }

        room.ceiling.visible = camera.position.y < room.height;
    };

    const draw = () => {
        const time = clock.getElapsedTime();

        if (move) {
            const part = Math.min((time - move.start) / MOVE_SECONDS, 1);
            const eased = part * part * (3 - 2 * part);
            place({
                eye: move.from.eye.clone().lerp(move.to.eye, eased),
                target: move.from.target.clone().lerp(move.to.target, eased),
                fov: THREE.MathUtils.lerp(move.from.fov, move.to.fov, eased),
            });

            if (part === 1) {
                move = null;
                controls.enabled = true;
                limits();
            }
        } else {
            controls.update();
        }

        for (const animate of isCalm ? [] : room.moves) {
            animate(time);
        }

        hideWalls();
        renderer.render(scene, camera);
    };

    const loop = () => {
        draw();
        frame = requestAnimationFrame(loop);
    };

    return {
        resize(width: number, height: number) {
            if (width === 0 || height === 0) {
                return;
            }

            renderer.setSize(width, height, false);
            const isFirst = camera.aspect === 1;
            camera.aspect = width / height;
            camera.updateProjectionMatrix();

            if (isFirst) {
                place(positionOf(view));
                limits();
            }
        },
        start: loop,
        draw,
        setTurning(value: boolean) {
            isTurning = value;
            limits();
        },
        setView(value: View) {
            if (value === view) {
                return;
            }

            view = value;

            if (isCalm) {
                place(positionOf(view));
                limits();

                return;
            }

            controls.enabled = false;
            move = {
                from: {
                    eye: camera.position.clone(),
                    target: controls.target.clone(),
                    fov: camera.fov,
                },
                to: positionOf(view),
                start: clock.getElapsedTime(),
            };
        },
        /** For the keyboard. The angles are in radians. */
        turn(sideways: number, upwards: number) {
            if (move) {
                return;
            }

            const offset = camera.position.clone().sub(controls.target);
            const angle = new THREE.Spherical().setFromVector3(offset);
            angle.theta += sideways;
            angle.phi = THREE.MathUtils.clamp(
                angle.phi + upwards,
                controls.minPolarAngle,
                controls.maxPolarAngle,
            );
            camera.position.setFromSpherical(angle).add(controls.target);
        },
        zoom(factor: number) {
            if (move || view === 'inside') {
                return;
            }

            const offset = camera.position.clone().sub(controls.target);
            offset.setLength(
                THREE.MathUtils.clamp(
                    offset.length() * factor,
                    controls.minDistance,
                    controls.maxDistance,
                ),
            );
            camera.position.copy(controls.target).add(offset);
        },
        dispose() {
            cancelAnimationFrame(frame);
            controls.dispose();
            scene.traverse((thing) => {
                if (thing instanceof THREE.Mesh) {
                    const material =
                        thing.material as THREE.MeshStandardMaterial;
                    thing.geometry.dispose();
                    material.map?.dispose();
                    material.emissiveMap?.dispose();
                    material.dispose();
                }
            });
            sun.shadow.map?.dispose();
            renderer.dispose();
            renderer.forceContextLoss();
        },
    };
}

export type Stage = ReturnType<typeof createStage>;
