<style>
    .hud-arena {
        background:
            radial-gradient(circle at 12% 0%, rgba(6, 182, 212, 0.14), transparent 36%),
            radial-gradient(circle at 88% 8%, rgba(245, 158, 11, 0.12), transparent 34%),
            linear-gradient(180deg, #060913 0%, #0A0F1D 100%);
    }
    .hud-grid-pattern {
        background-image:
            linear-gradient(to right, rgba(148, 163, 184, 0.05) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(148, 163, 184, 0.05) 1px, transparent 1px);
        background-size: 28px 28px;
    }
    .hud-lane {
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.92) 0%, rgba(9, 13, 24, 0.98) 100%);
        backdrop-filter: blur(12px);
    }
    .hud-card {
        background: linear-gradient(145deg, rgba(22, 31, 51, 0.97) 0%, rgba(12, 18, 32, 0.99) 100%);
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
        animation: hudCardEnter 0.18s ease-out;
    }
    .hud-card:hover {
        transform: translateY(-2px);
    }
    .hud-plate {
        background: linear-gradient(180deg, #1E293B 0%, #090D16 100%);
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.18), 0 2px 8px rgba(0,0,0,0.45);
    }
    .hud-scroll::-webkit-scrollbar {
        width: 6px;
    }
    .hud-scroll::-webkit-scrollbar-thumb {
        background: rgba(100, 116, 139, 0.55);
        border-radius: 9999px;
    }
    @keyframes hudCardEnter {
        from { opacity: 0; transform: translateY(5px) scale(0.99); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
</style>
