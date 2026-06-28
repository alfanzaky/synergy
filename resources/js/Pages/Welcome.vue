<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/Layout/ApplicationLogo.vue';
import { ArrowRight, Zap, BarChart2, Target } from 'lucide-vue-next';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    laravelVersion: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <div class="min-h-screen bg-slate-950 text-slate-300 font-sans antialiased selection:bg-indigo-500/30 selection:text-indigo-200 overflow-x-hidden">
        <Head title="Welcome" />
        
        <!-- Navigation -->
        <nav class="absolute top-0 w-full z-50 px-6 py-8 lg:px-12">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <Link href="/" class="flex items-center gap-3 group">
                    <ApplicationLogo class="h-9 w-9 fill-indigo-400 group-hover:scale-105 transition-transform duration-500 ease-out" />
                    <span class="text-2xl font-bold tracking-tight text-white">Synergy<span class="text-indigo-400">.</span></span>
                </Link>

                <div v-if="canLogin" class="flex gap-5 items-center">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                        class="text-sm font-medium tracking-wide text-slate-300 hover:text-white transition-colors"
                    >
                        Dashboard
                    </Link>

                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="text-sm font-medium tracking-wide text-slate-300 hover:text-indigo-400 transition-colors"
                        >
                            Masuk
                        </Link>

                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="inline-flex items-center px-5 py-2.5 bg-indigo-500 hover:bg-indigo-400 text-white font-semibold text-sm rounded-xl shadow-[0_4px_14px_0_rgba(99,102,241,0.39)] hover:shadow-[0_6px_20px_rgba(99,102,241,0.23)] hover:-translate-y-0.5 active:scale-95 transition-all duration-300 ease-out"
                        >
                            Daftar Gratis
                        </Link>
                    </template>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <main class="relative flex min-h-screen items-center justify-center pt-24 px-6 lg:pt-0 pb-20">
            <!-- Subtle Background Noise / Grain -->
            <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MDAiIGhlaWdodD0iNDAwIj48ZmlsdGVyIGlkPSJuIj48ZmVUdXJidWxlbmNlIHR5cGU9ImZyYWN0YWxOb2lzZSIgYmFzZUZyZXF1ZW5jeT0iLjgiIG51bU9jdGF2ZXM9IjMiIHN0aXRjaFRpbGVzPSJzdGl0Y2giLz48L2ZpbHRlcj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWx0ZXI9InVybCgjbikiIG9wYWNpdHk9IjAuMDUiLz48L3N2Zz4=')] opacity-20 mix-blend-overlay pointer-events-none"></div>
            
            <!-- Refined Background Gradients -->
            <div class="absolute inset-0 overflow-hidden pointer-events-none">
                <div class="absolute top-1/4 left-1/4 w-[40vw] h-[40vw] rounded-full bg-indigo-900/20 blur-[100px] mix-blend-screen"></div>
                <div class="absolute bottom-1/4 right-1/4 w-[30vw] h-[30vw] rounded-full bg-indigo-800/10 blur-[100px] mix-blend-screen"></div>
            </div>

            <div class="relative z-10 w-full max-w-5xl mx-auto text-center flex flex-col items-center">
                <!-- Premium Badge -->
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/5 border border-white/10 backdrop-blur-md text-slate-300 text-sm font-medium tracking-wide mb-10 hover:bg-white/10 transition-colors duration-300">
                    <span class="flex h-2 w-2 rounded-full bg-indigo-400"></span>
                    Synergy 2.0 kini tersedia
                </div>

                <h1 class="text-6xl md:text-8xl font-black text-white tracking-tighter leading-[1.1] mb-8">
                    Jurnal Trading Profesional.<br class="hidden md:block"/>
                    <span class="text-indigo-400">Tanpa Lag Data.</span>
                </h1>
                
                <p class="max-w-2xl text-lg md:text-xl text-slate-400 mb-12 leading-relaxed">
                    Sinkronisasi waktu nyata dengan MetaTrader 5. Catat, analisis, dan tingkatkan performa trading Anda dengan presisi tinggi dan wawasan mendalam.
                </p>

                <div class="flex flex-col sm:flex-row gap-4 items-center justify-center">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                        class="w-full sm:w-auto px-8 py-4 bg-indigo-500 hover:bg-indigo-400 text-white font-semibold text-base rounded-2xl shadow-[0_8px_30px_rgb(99,102,241,0.2)] hover:-translate-y-1 active:scale-95 transition-all duration-300 ease-out flex items-center justify-center gap-2"
                    >
                        Buka Dashboard
                        <ArrowRight class="w-5 h-5 transition-transform group-hover:translate-x-1" />
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('register')"
                            class="w-full sm:w-auto px-8 py-4 bg-indigo-500 hover:bg-indigo-400 text-white font-semibold text-base rounded-2xl shadow-[0_8px_30px_rgb(99,102,241,0.2)] hover:-translate-y-1 active:scale-95 transition-all duration-300 ease-out flex items-center justify-center gap-2"
                        >
                            Mulai Sekarang Gratis
                            <ArrowRight class="w-5 h-5 transition-transform group-hover:translate-x-1" />
                        </Link>
                        <Link
                            :href="route('login')"
                            class="w-full sm:w-auto px-8 py-4 bg-white/5 hover:bg-white/10 border border-white/10 text-white font-semibold text-base rounded-2xl backdrop-blur-md active:scale-95 transition-all duration-300 ease-out text-center"
                        >
                            Masuk ke Akun
                        </Link>
                    </template>
                </div>
            </div>
            
            <!-- Abstract decorative element instead of generic window -->
            <div class="absolute -bottom-32 left-1/2 -translate-x-1/2 w-[800px] h-[300px] opacity-40 pointer-events-none hidden lg:block perspective-1000">
                <div class="w-full h-full bg-gradient-to-t from-indigo-500/10 to-transparent border-t border-indigo-500/20 rounded-t-full blur-3xl transform rotate-x-60"></div>
            </div>
        </main>

        <!-- Features Bento Grid -->
        <section class="py-32 relative z-10 bg-[#050505] border-t border-white/5">
            <div class="max-w-7xl mx-auto px-6 lg:px-12">
                <div class="mb-20">
                    <h2 class="text-4xl md:text-5xl font-bold tracking-tight text-white mb-4">Lebih dari sekadar jurnal.</h2>
                    <p class="text-xl text-slate-400 max-w-2xl">Ekosistem lengkap yang dirancang khusus untuk trader serius yang bergantung pada data real-time.</p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 auto-rows-[320px]">
                    <!-- Large Feature Block -->
                    <div class="md:col-span-8 p-10 rounded-[2rem] bg-slate-900/40 border border-white/5 hover:border-white/10 hover:bg-slate-900/60 transition-all duration-500 flex flex-col justify-end relative overflow-hidden group">
                        <div class="absolute top-0 right-0 p-10 opacity-50 group-hover:opacity-100 transition-opacity duration-500 group-hover:scale-110 ease-out">
                            <Zap class="w-24 h-24 text-indigo-500/20 group-hover:text-indigo-400/30" stroke-width="1" />
                        </div>
                        <div class="relative z-10">
                            <div class="w-12 h-12 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center mb-6">
                                <Zap class="w-6 h-6" />
                            </div>
                            <h3 class="text-3xl font-bold text-white mb-4 tracking-tight">MT5 Real-time Sync</h3>
                            <p class="text-slate-400 text-lg leading-relaxed max-w-md">Eksekusi trading langsung tersinkronisasi. Pantau PNL, margin, dan ekuitas tanpa jeda refresh yang mengganggu ritme Anda.</p>
                        </div>
                    </div>

                    <!-- Small Feature Block 1 -->
                    <div class="md:col-span-4 p-10 rounded-[2rem] bg-slate-900/40 border border-white/5 hover:border-white/10 hover:bg-slate-900/60 transition-all duration-500 flex flex-col justify-end group">
                        <div class="w-12 h-12 rounded-xl bg-white/5 text-slate-300 flex items-center justify-center mb-6 group-hover:scale-110 transition-transform duration-500 ease-out">
                            <BarChart2 class="w-6 h-6" />
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3 tracking-tight">Analisis Lanjutan</h3>
                        <p class="text-slate-400 text-base leading-relaxed">Pahami probabilitas dengan Winrate, Average RR, hingga Profit Factor otomatis.</p>
                    </div>

                    <!-- Small Feature Block 2 -->
                    <div class="md:col-span-12 p-10 rounded-[2rem] bg-indigo-900/10 border border-indigo-500/10 hover:border-indigo-500/20 transition-all duration-500 flex flex-col md:flex-row md:items-end justify-between gap-8 group">
                        <div class="max-w-xl">
                            <div class="w-12 h-12 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center mb-6 group-hover:-translate-y-1 transition-transform duration-500 ease-out">
                                <Target class="w-6 h-6" />
                            </div>
                            <h3 class="text-2xl font-bold text-white mb-3 tracking-tight">Jurnal Presisi & Evaluasi Mental</h3>
                            <p class="text-indigo-200/70 text-lg leading-relaxed">Catat rencana dan evaluasi psikologi trading. Sisipkan tangkapan layar langsung pada entri Anda untuk referensi di masa depan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="py-10 border-t border-slate-900 text-center relative z-10">
            <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-xs text-slate-500 font-medium">
                    &copy; 2026 Synergy. All rights reserved.
                </p>
                <div class="text-2xs text-slate-600 font-bold uppercase tracking-widest">
                    Laravel v{{ laravelVersion }} &bull; PHP v{{ phpVersion }}
                </div>
            </div>
        </footer>
    </div>
</template>
