/**
 * House Rules - Romaniuk Distinctive Asset Grid Interactive Chart
 */

class RomaniukGrid {
    constructor(containerId, assets = []) {
        this.container = document.getElementById(containerId);
        this.assets = assets;
        if (this.container) {
            this.render();
        }
    }

    render() {
        this.container.innerHTML = `
            <div class="w-full select-none space-y-2">
                <!-- Axis Top Label -->
                <div class="flex items-center justify-between text-[11px] font-mono text-slate-400 px-1 pb-1">
                    <span class="flex items-center gap-1.5 text-cyan-400 font-bold">
                        <span>▲</span>
                        <span>FAME (Audience Recognition)</span>
                    </span>
                    <span class="text-slate-500 text-[10px]">100%</span>
                </div>

                <!-- Matrix Box -->
                <div class="romaniuk-matrix relative shadow-2xl bg-slate-950 border border-slate-700/80 rounded-2xl overflow-hidden aspect-square max-w-[480px] mx-auto">
                    
                    <!-- Quadrant 1: Maintain (Top Left) -->
                    <div class="quadrant quadrant-maintain">
                        <div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-amber-950/80 text-amber-300 border border-amber-800/80">
                                Maintain
                            </span>
                        </div>
                    </div>

                    <!-- Quadrant 2: Capitalize (Top Right) -->
                    <div class="quadrant quadrant-capitalize">
                        <div class="flex items-center justify-end">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-emerald-950/80 text-emerald-300 border border-emerald-800/80">
                                Capitalize
                            </span>
                        </div>
                    </div>

                    <!-- Quadrant 3: Ignore / Low Priority (Bottom Left) -->
                    <div class="quadrant quadrant-ignore">
                        <div class="flex items-center justify-between mt-auto">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-slate-900 text-slate-400 border border-slate-800">
                                Ignore / Low Priority
                            </span>
                        </div>
                    </div>

                    <!-- Quadrant 4: Invest & Build (Bottom Right) -->
                    <div class="quadrant quadrant-invest">
                        <div class="flex items-center justify-end mt-auto">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-cyan-950/80 text-cyan-300 border border-cyan-800/80">
                                Invest & Build
                            </span>
                        </div>
                    </div>

                    <!-- Center Crosshair Dividing Lines -->
                    <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                        <div class="w-full h-[1px] bg-slate-700/60 border-t border-dashed border-slate-600/80"></div>
                        <div class="h-full w-[1px] bg-slate-700/60 border-l border-dashed border-slate-600/80 absolute"></div>
                    </div>

                    <!-- Center Threshold 50% Marker -->
                    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 px-1.5 py-0.5 rounded-full bg-slate-900/90 text-slate-500 font-mono text-[9px] pointer-events-none border border-slate-800 z-0">
                        50%
                    </div>

                    <!-- Asset Pins Layer -->
                    <div id="romaniuk-pins" class="absolute inset-0"></div>
                </div>

                <!-- Axis Bottom Label -->
                <div class="flex items-center justify-between text-[11px] font-mono text-slate-400 px-1 pt-1">
                    <span class="text-slate-500 text-[10px]">0%</span>
                    <span class="flex items-center gap-1.5 text-emerald-400 font-bold">
                        <span>UNIQUENESS (Exclusive Attribution)</span>
                        <span>▶</span>
                    </span>
                    <span class="text-slate-500 text-[10px]">100%</span>
                </div>
            </div>

            <!-- Asset Detail Drawer / Card -->
            <div id="romaniuk-detail-card" class="mt-4 p-4 rounded-2xl bg-slate-950 border border-slate-800 text-xs hidden transition shadow-lg">
                <div class="flex items-center justify-between border-b border-slate-800 pb-2 mb-2">
                    <div class="flex items-center space-x-2">
                        <span id="detail-badge" class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"></span>
                        <span id="detail-name" class="font-bold text-white text-sm"></span>
                    </div>
                    <span id="detail-type" class="text-slate-400 font-mono text-[11px]"></span>
                </div>
                <div class="grid grid-cols-2 gap-3 text-slate-300 mb-2">
                    <div class="p-2 rounded-lg bg-slate-900/80 border border-slate-800">
                        <span class="text-slate-500 block text-[10px] uppercase font-mono">Fame Score</span>
                        <strong id="detail-fame" class="text-cyan-400 text-sm"></strong><span class="text-slate-500 text-xs">/100</span>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-900/80 border border-slate-800">
                        <span class="text-slate-500 block text-[10px] uppercase font-mono">Uniqueness Score</span>
                        <strong id="detail-unique" class="text-emerald-400 text-sm"></strong><span class="text-slate-500 text-xs">/100</span>
                    </div>
                </div>
                <div id="detail-rules" class="text-slate-300 leading-relaxed bg-slate-900/60 p-2.5 rounded-xl border border-slate-800/60"></div>
            </div>
        `;

        this.plotPins();
    }

    plotPins() {
        const pinsLayer = document.getElementById('romaniuk-pins');
        if (!pinsLayer) return;

        pinsLayer.innerHTML = '';

        this.assets.forEach(asset => {
            const fame = Math.max(8, Math.min(92, parseInt(asset.fame_score) || 50));
            const uniqueness = Math.max(8, Math.min(92, parseInt(asset.uniqueness_score) || 50));

            // X-axis: uniqueness (0% left, 100% right)
            // Y-axis: fame (0% bottom, 100% top -> top is 100 - fame)
            const leftPct = uniqueness;
            const topPct = 100 - fame;

            const pin = document.createElement('div');
            pin.className = 'romaniuk-pin group';
            pin.style.left = `${leftPct}%`;
            pin.style.top = `${topPct}%`;

            let colorBg = 'bg-cyan-500 shadow-cyan-500/60';
            let pulseColor = 'bg-cyan-400';
            if (asset.strategy_tag === 'capitalize') {
                colorBg = 'bg-emerald-500 shadow-emerald-500/60';
                pulseColor = 'bg-emerald-400';
            } else if (asset.strategy_tag === 'maintain') {
                colorBg = 'bg-amber-500 shadow-amber-500/60';
                pulseColor = 'bg-amber-400';
            } else if (asset.strategy_tag === 'ignore') {
                colorBg = 'bg-slate-500 shadow-slate-500/60';
                pulseColor = 'bg-slate-400';
            }

            const initial = (asset.name || 'A').trim().charAt(0).toUpperCase();

            pin.innerHTML = `
                <div class="relative flex items-center justify-center">
                    <span class="animate-ping absolute inline-flex h-6 w-6 rounded-full ${pulseColor} opacity-20 group-hover:opacity-60"></span>
                    <div class="w-6 h-6 rounded-full ${colorBg} shadow-lg flex items-center justify-center text-[11px] font-black text-slate-950 border-2 border-slate-950 cursor-pointer">
                        ${initial}
                    </div>
                </div>
                <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 px-2.5 py-1 rounded-xl bg-slate-950 text-white text-[11px] font-semibold whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all pointer-events-none border border-slate-700 shadow-2xl z-30 flex items-center gap-1.5">
                    <span>${asset.name}</span>
                    <span class="font-mono text-[10px] text-cyan-400">(${asset.fame_score}/${asset.uniqueness_score})</span>
                </div>
            `;

            pin.addEventListener('click', () => {
                this.showDetail(asset);
            });

            pinsLayer.appendChild(pin);
        });
    }

    showDetail(asset) {
        const card = document.getElementById('romaniuk-detail-card');
        const badge = document.getElementById('detail-badge');
        const name = document.getElementById('detail-name');
        const type = document.getElementById('detail-type');
        const fame = document.getElementById('detail-fame');
        const unique = document.getElementById('detail-unique');
        const rules = document.getElementById('detail-rules');

        if (!card) return;

        name.innerText = asset.name;
        type.innerText = `Type: ${asset.type}`;
        fame.innerText = asset.fame_score;
        unique.innerText = asset.uniqueness_score;
        rules.innerText = asset.usage_rules ? `Deployment Rules: ${asset.usage_rules}` : 'No specific usage rules documented.';

        badge.innerText = asset.strategy_tag;
        badge.className = 'px-2.5 py-0.5 rounded text-[10px] font-bold uppercase ';
        if (asset.strategy_tag === 'capitalize') badge.className += 'bg-emerald-950 text-emerald-300 border border-emerald-800';
        else if (asset.strategy_tag === 'maintain') badge.className += 'bg-amber-950 text-amber-300 border border-amber-800';
        else if (asset.strategy_tag === 'invest') badge.className += 'bg-cyan-950 text-cyan-300 border border-cyan-800';
        else badge.className += 'bg-slate-800 text-slate-300 border border-slate-700';

        card.classList.remove('hidden');
    }
}
