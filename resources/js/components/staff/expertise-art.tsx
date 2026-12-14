import {
    AppWindow,
    BrainCircuit,
    Cloud,
    Code,
    Cpu,
    Database,
    Network,
    Palette,
    Server,
    ShieldCheck,
    Smartphone,
    Wifi,
    type LucideIcon,
} from 'lucide-react';

type Art = {
    icon: LucideIcon;
    /** Dark enough for white text. */
    background: string;
};

const art: Record<string, Art> = {
    networking: {
        icon: Network,
        background: 'linear-gradient(130deg, #172554, #1d4ed8)',
    },
    iot: {
        icon: Cpu,
        background: 'linear-gradient(130deg, #022c22, #047857)',
    },
    cybersecurity: {
        icon: ShieldCheck,
        background: 'linear-gradient(130deg, #4c0519, #be123c)',
    },
    cloud: {
        icon: Cloud,
        background: 'linear-gradient(130deg, #083344, #0e7490)',
    },
    servers: {
        icon: Server,
        background: 'linear-gradient(130deg, #260c4d, #5b21b6)',
    },
    wireless: {
        icon: Wifi,
        background: 'linear-gradient(130deg, #451a03, #b45309)',
    },
    web: {
        icon: AppWindow,
        background: 'linear-gradient(130deg, #172554, #1d4ed8)',
    },
    mobile: {
        icon: Smartphone,
        background: 'linear-gradient(130deg, #022c22, #047857)',
    },
    database: {
        icon: Database,
        background: 'linear-gradient(130deg, #451a03, #b45309)',
    },
    ai: {
        icon: BrainCircuit,
        background: 'linear-gradient(130deg, #3b0764, #a21caf)',
    },
    design: {
        icon: Palette,
        background: 'linear-gradient(130deg, #4c0519, #be123c)',
    },
    engineering: {
        icon: Code,
        background: 'linear-gradient(130deg, #260c4d, #5b21b6)',
    },
};

export const artOf = (area: string): Art => art[area] ?? art.engineering;

/** Lines of a circuit board, behind the text. */
export function Circuit() {
    return (
        <svg
            viewBox="0 0 240 150"
            preserveAspectRatio="xMaxYMid slice"
            className="absolute inset-0 -z-10 size-full"
            aria-hidden="true"
        >
            <g fill="none" stroke="white" strokeOpacity="0.2" strokeWidth="2.5">
                <path d="M240 24h-54l-22 22h-40" />
                <path d="M240 62h-30l-26 26h-74" />
                <path d="M240 104h-64l-20 20h-52" />
                <path d="M196 0v34l-18 18v34" />
                <path d="M140 150v-22l-22-22" />
            </g>
            <g fill="white" fillOpacity="0.35">
                <circle cx="124" cy="46" r="5" />
                <circle cx="110" cy="88" r="5" />
                <circle cx="104" cy="124" r="5" />
                <circle cx="178" cy="86" r="5" />
                <circle cx="118" cy="106" r="5" />
            </g>
        </svg>
    );
}
