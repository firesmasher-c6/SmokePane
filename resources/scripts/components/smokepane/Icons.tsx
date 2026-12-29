import React from 'react';

const make = (d: string) =>
    function Icon({ size = 16, className }: { size?: number; className?: string }) {
        return (
            <svg width={size} height={size} viewBox={'0 0 24 24'} fill={'none'} stroke={'currentColor'} strokeWidth={2}
                strokeLinecap={'round'} strokeLinejoin={'round'} className={className} aria-hidden>
                <path d={d} />
            </svg>
        );
    };

export const LayoutGrid = make('M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z');
export const List = make('M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01');
export const Search = make('M11 3a8 8 0 1 0 0 16 8 8 0 0 0 0-16zM21 21l-4.3-4.3');
export const Menu = make('M4 6h16M4 12h16M4 18h16');
export const X = make('M18 6 6 18M6 6l12 12');
export const PanelClose = make('M3 3h18v18H3zM9 3v18M16 15l-3-3 3-3');
export const PanelOpen = make('M3 3h18v18H3zM9 3v18M14 9l3 3-3 3');
export const ChevronLeft = make('M15 18l-6-6 6-6');
export const User = make('M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8z');
export const Shield = make('M20 13c0 5-3.5 7.5-8 9-4.5-1.5-8-4-8-9V5l8-3 8 3z');
export const LogOut = make('M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9');
export const Terminal = make('M4 17l6-6-6-6M12 19h8');
export const Folder = make('M4 20a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2z');
export const Database = make('M12 2c5 0 9 1.3 9 3s-4 3-9 3-9-1.3-9-3 4-3 9-3zM3 5v14c0 1.7 4 3 9 3s9-1.3 9-3V5M3 12c0 1.7 4 3 9 3s9-1.3 9-3');
export const Calendar = make('M3 5h18v16H3zM16 3v4M8 3v4M3 11h18');
export const Users = make('M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8');
export const Archive = make('M2 3h20v5H2zM4 8v13h16V8M10 12h4');
export const Network = make('M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zM2 12h20M12 2c3 3 4 6 4 10s-1 7-4 10c-3-3-4-6-4-10s1-7 4-10z');
export const Rocket = make('M4.5 16.5c-1.5 1.3-2 5-2 5s3.7-.5 5-2c.7-.8.7-2.1-.1-2.9a2.2 2.2 0 0 0-2.9-.1zM12 15l-3-3a22 22 0 0 1 2-4A13 13 0 0 1 22 2c0 2.7-.8 7.5-6 11a22 22 0 0 1-4 2zM9 12H4s.5-3 2-4c1.6-1.1 5 0 5 0M12 15v5s3-.5 4-2c1.1-1.6 0-5 0-5');
export const Settings = make('M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6');
export const History = make('M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l4 2');
export const Key = make('M15.5 7.5 19 4M21 2l-9.6 9.6M7.5 10a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11z');
export const Play = make('M6 3l14 9-14 9z');
export const Square = make('M4 4h16v16H4z');
export const Restart = make('M21 12a9 9 0 1 1-3-6.7L21 8M21 3v5h-5');
export const Server = make('M2 3h20v7H2zM2 14h20v7H2zM6 6.5h.01M6 17.5h.01');
export const Plus = make('M5 12h14M12 5v14');
export const Copy = make('M9 9h12v12H9zM5 15H3V3h12v2');
export const Download = make('M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3');
export const Check = make('M20 6 9 17l-5-5');
export const Alert = make('M12 3 2 21h20zM12 10v4M12 17h.01');
export const Puzzle = make('M10 4a2 2 0 0 1 4 0v2h4v4h2a2 2 0 0 1 0 4h-2v6h-5v-2a2 2 0 0 0-4 0v2H4v-5h2a2 2 0 0 0 0-4H4V6h6z');
export const Package = make('M21 16V8l-9-5-9 5v8l9 5zM3 8l9 5 9-5M12 13v8M7.5 5.5l9 5');
export const Layers = make('m12 2 10 5-10 5L2 7zM2 17l10 5 10-5M2 12l10 5 10-5');
