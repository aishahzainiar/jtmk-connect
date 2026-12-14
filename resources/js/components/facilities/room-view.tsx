import { useEffect, useRef, useState, type KeyboardEvent } from 'react';
import type { FacilityKey } from '@/lib/facilities/list';
import { createStage, type Stage, type View } from '@/lib/facilities/stage';

/** One room in 3D. Drag to turn it, and scroll or pinch to come closer. */
export default function RoomView({
    room,
    view,
    isTurning,
    label,
    picture,
}: {
    room: FacilityKey;
    view: View;
    isTurning: boolean;
    label: string;
    /** Shown when the browser cannot draw in 3D. */
    picture: string;
}) {
    const frame = useRef<HTMLDivElement>(null);
    const stage = useRef<Stage | null>(null);
    const [hasFailed, setHasFailed] = useState(false);

    useEffect(() => {
        const parent = frame.current;

        if (!parent) {
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.className = 'absolute inset-0 size-full';
        parent.append(canvas);

        try {
            stage.current = createStage(canvas, room, {
                isCalm: matchMedia('(prefers-reduced-motion: reduce)').matches,
            });
        } catch {
            canvas.remove();
            setHasFailed(true);

            return;
        }

        const current = stage.current;
        const observer = new ResizeObserver(() =>
            current.resize(parent.clientWidth, parent.clientHeight),
        );
        observer.observe(parent);
        current.resize(parent.clientWidth, parent.clientHeight);
        current.start();

        return () => {
            observer.disconnect();
            current.dispose();
            canvas.remove();
            stage.current = null;
        };
    }, [room]);

    useEffect(() => stage.current?.setView(view), [view]);
    useEffect(() => stage.current?.setTurning(isTurning), [isTurning]);

    if (hasFailed) {
        return (
            <img
                src={picture}
                alt={label}
                className="absolute inset-0 size-full object-contain"
            />
        );
    }

    const onKeyDown = (event: KeyboardEvent) => {
        const actions: Record<string, () => void> = {
            ArrowLeft: () => stage.current?.turn(-0.12, 0),
            ArrowRight: () => stage.current?.turn(0.12, 0),
            ArrowUp: () => stage.current?.turn(0, -0.08),
            ArrowDown: () => stage.current?.turn(0, 0.08),
            '+': () => stage.current?.zoom(0.9),
            '=': () => stage.current?.zoom(0.9),
            '-': () => stage.current?.zoom(1.1),
        };
        const action = actions[event.key];

        if (action) {
            event.preventDefault();
            action();
        }
    };

    return (
        <div
            ref={frame}
            role="application"
            aria-label={label}
            tabIndex={0}
            onKeyDown={onKeyDown}
            className="absolute inset-0 cursor-grab overflow-hidden outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-inset active:cursor-grabbing"
        />
    );
}
