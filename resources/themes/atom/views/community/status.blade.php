<x-app-layout>
    @push('title', __('Hotel status'))

    <div class="col-span-12 flex flex-col gap-y-3">
        <x-content.content-card icon="hotel-icon" classes="border dark:border-gray-900">
            <x-slot:title>{{ __('Hotel status') }}</x-slot:title>
            <x-slot:under-title>{{ __('How busy :hotel is right now.', ['hotel' => setting('hotel_name')]) }}</x-slot:under-title>

            @php
                $tiles = array_filter([
                    [__('Players online'), number_format($online), $online > 0 ? __('The hotel is open') : __('Quiet right now')],
                    $stats['inRooms'] !== null ? [__('Players in rooms'), number_format($stats['inRooms']), null] : null,
                    $stats['rooms'] !== null ? [__('Rooms created'), number_format($stats['rooms']), null] : null,
                    [__('Registered players'), number_format($stats['players']), null],
                ]);
            @endphp

            <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))" class="px-2">
                @foreach ($tiles as [$label, $value, $note])
                    <div class="rounded bg-gray-100 p-4 dark:bg-gray-700">
                        <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">{{ $label }}</p>
                        <p class="mt-1 text-3xl font-bold dark:text-gray-100">{{ $value }}</p>
                        @if ($note)
                            <p class="mt-1 text-xs font-semibold text-green-700 dark:text-green-400">{{ $note }}</p>
                        @endif
                    </div>
                @endforeach
            </div>


            <div class="mt-5 px-2" x-data="onlineChart(@js($history))">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-sm font-semibold dark:text-gray-100">{{ __('Players online over time') }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            @if ($history['peakToday'])
                                {{ __('Busiest today: :count', ['count' => number_format($history['peakToday']['v'])]) }}
                            @endif
                            @if ($history['peakEver'])
                                <span class="mx-1">·</span> {{ __('Record: :count', ['count' => number_format($history['peakEver']['v'])]) }}
                                <span x-text="'(' + new Date(@js($history['peakEver']['t'])).toLocaleDateString() + ')'"></span>
                            @endif
                        </p>
                    </div>
                    <div class="flex gap-1" role="tablist">
                        <button type="button" class="rounded border-2 px-3 py-1 text-xs font-semibold" :class="range === 'day' ? 'online-chart-on' : 'border-gray-300 bg-gray-100 text-gray-800 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100'" :aria-pressed="range === 'day'" x-on:click="range = 'day'; draw()">{{ __('24 hours') }}</button>
                        <button type="button" class="rounded border-2 px-3 py-1 text-xs font-semibold" :class="range === 'week' ? 'online-chart-on' : 'border-gray-300 bg-gray-100 text-gray-800 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100'" :aria-pressed="range === 'week'" x-on:click="range = 'week'; draw()">{{ __('7 days') }}</button>
                    </div>
                </div>

                <div class="online-chart relative rounded bg-gray-100 p-2 dark:bg-gray-700" x-ref="box">
                    <p x-show="!points().length" class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('The chart fills in as the hotel records who is online. Check back soon.') }}</p>
                    <svg x-ref="svg" x-show="points().length" class="block h-56 w-full" role="img" aria-label="{{ __('Players online over time') }}"></svg>
                    <div x-ref="tip" class="pointer-events-none absolute hidden rounded bg-gray-900 px-2 py-1 text-xs font-semibold text-white shadow"></div>
                </div>
            </div>

            <style>
                .online-chart-on { border-color: #2f86b8 !important; background: #2f86b8 !important; color: #fff !important; }
                .online-chart { --line: #2f86b8; --grid: #d1d5db; --ink: #6b7280; }
                html.dark .online-chart { --line: #4aa3d8; --grid: #4b5563; --ink: #9ca3af; }
            </style>
            <script>
                function onlineChart(history) {
                    return {
                        range: 'day',
                        points() { return history[this.range] || []; },
                        init() { this.$nextTick(() => this.draw()); new ResizeObserver(() => this.draw()).observe(this.$refs.box); },
                        draw() {
                            const svg = this.$refs.svg, tip = this.$refs.tip, pts = this.points();
                            if (!pts.length) { svg.innerHTML = ''; return; }
                            const W = svg.clientWidth || 600, H = svg.clientHeight || 224, L = 36, R = 8, T = 8, B = 22;
                            const ts = pts.map(p => new Date(p.t).getTime()), t0 = Math.min(...ts), t1 = Math.max(...ts) || t0 + 1;
                            const step = Math.max(1, Math.ceil(Math.max(...pts.map(p => p.v)) * 1.1 / 4)), top = step * 4;
                            const x = t => L + (t1 === t0 ? (W - L - R) / 2 : (t - t0) / (t1 - t0) * (W - L - R));
                            const y = v => T + (1 - v / top) * (H - T - B);
                            const ns = 'http://www.w3.org/2000/svg', el = (n, a) => { const e = document.createElementNS(ns, n); for (const k in a) e.setAttribute(k, a[k]); return e; };
                            svg.innerHTML = '';
                            svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
                            for (let i = 0; i <= 4; i++) {
                                const v = step * i, yy = y(v);
                                svg.append(el('line', { x1: L, x2: W - R, y1: yy, y2: yy, stroke: 'var(--grid)', 'stroke-width': 1 }));
                                const lab = el('text', { x: L - 6, y: yy + 4, 'text-anchor': 'end', 'font-size': 11, fill: 'var(--ink)' }); lab.textContent = v; svg.append(lab);
                            }
                            const fmt = t => this.range === 'day' ? new Date(t).toLocaleTimeString([], { hour: 'numeric' }) : new Date(t).toLocaleDateString([], { weekday: 'short' });
                            for (let i = 0; i <= 4; i++) {
                                const t = t0 + (t1 - t0) * i / 4, lab = el('text', { x: x(t), y: H - 6, 'text-anchor': i === 0 ? 'start' : i === 4 ? 'end' : 'middle', 'font-size': 11, fill: 'var(--ink)' });
                                lab.textContent = fmt(t); svg.append(lab);
                            }
                            svg.append(el('path', { d: pts.map((p, i) => `${i ? 'L' : 'M'}${x(ts[i]).toFixed(1)},${y(p.v).toFixed(1)}`).join(''), fill: 'none', stroke: 'var(--line)', 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));
                            const cross = el('line', { y1: T, y2: H - B, stroke: 'var(--ink)', 'stroke-width': 1, 'stroke-dasharray': '3 3', visibility: 'hidden' });
                            const dot = el('circle', { r: 5, fill: 'var(--line)', stroke: 'white', 'stroke-width': 2, visibility: 'hidden' });
                            const hit = el('rect', { x: L, y: T, width: W - L - R, height: H - T - B, fill: 'transparent' });
                            svg.append(cross, dot, hit);
                            const show = ev => {
                                const r = svg.getBoundingClientRect(), mx = (ev.touches ? ev.touches[0].clientX : ev.clientX) - r.left;
                                let best = 0; ts.forEach((t, i) => { if (Math.abs(x(t) - mx) < Math.abs(x(ts[best]) - mx)) best = i; });
                                const px = x(ts[best]), py = y(pts[best].v);
                                cross.setAttribute('x1', px); cross.setAttribute('x2', px); cross.setAttribute('visibility', 'visible');
                                dot.setAttribute('cx', px); dot.setAttribute('cy', py); dot.setAttribute('visibility', 'visible');
                                const when = new Date(ts[best]).toLocaleString([], this.range === 'day' ? { hour: 'numeric', minute: '2-digit' } : { weekday: 'short', hour: 'numeric' });
                                tip.textContent = `${when}: ${pts[best].v} ${pts[best].v === 1 ? @js(__('player')) : @js(__('players'))}`;
                                tip.classList.remove('hidden');
                                tip.style.left = Math.min(Math.max(px - tip.offsetWidth / 2, 0), r.width - tip.offsetWidth) + 8 + 'px';
                                tip.style.top = Math.max(py - 34, 0) + 'px';
                            };
                            const hide = () => { cross.setAttribute('visibility', 'hidden'); dot.setAttribute('visibility', 'hidden'); tip.classList.add('hidden'); };
                            hit.addEventListener('mousemove', show); hit.addEventListener('touchstart', show, { passive: true }); hit.addEventListener('mouseleave', hide);
                        },
                    };
                }
            </script>

            <div class="mt-4 flex flex-wrap gap-2 px-2">
                <a href="{{ route('online.index') }}" class="rounded border-2 border-gray-300 bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">{{ __('Who is online') }}</a>
                <a href="{{ route('rooms.index') }}" class="rounded border-2 border-gray-300 bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">{{ __('Browse rooms') }}</a>
            </div>
        </x-content.content-card>
    </div>
</x-app-layout>
