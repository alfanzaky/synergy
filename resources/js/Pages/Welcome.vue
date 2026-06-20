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
    <Head title="Welcome" />

    <div class="min-h-screen bg-slate-950 text-slate-300 font-sans antialiased selection:bg-indigo-500/30 selection:text-indigo-200 overflow-x-hidden">
        <!-- Navigation -->
        <nav class="absolute top-0 w-full z-50 px-6 py-6 lg:px-12">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <Link href="/" class="flex items-center gap-3 group">
                    <ApplicationLogo class="h-10 w-10 fill-indigo-500 drop-shadow-[0_0_10px_rgba(99,102,241,0.5)] group-hover:drop-shadow-[0_0_15px_rgba(99,102,241,0.8)] transition-all duration-300" />
                    <span class="text-2xl font-bold tracking-tight text-white italic">ULTRA<span class="text-indigo-400">TRADER</span></span>
                </Link>

                <div v-if="canLogin" class="flex gap-4 items-center">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                        class="text-sm font-bold uppercase tracking-widest text-slate-300 hover:text-white transition-colors"
                    >
                        Dashboard
                    </Link>

                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="text-xs font-black uppercase tracking-widest text-slate-300 hover:text-indigo-400 transition-colors"
                        >
                            Masuk
                        </Link>

                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="inline-flex items-center px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 text-white font-black text-xs uppercase tracking-widest rounded-full shadow-lg shadow-indigo-500/20 transition-all duration-300 hover:-translate-y-0.5"
                        >
                            Daftar Gratis
                        </Link>
                    </template>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <main class="relative flex min-h-screen items-center justify-center pt-20 px-6 lg:pt-0 pb-20">
            <!-- Background Elements -->
            <div class="absolute inset-0 overflow-hidden pointer-events-none">
                <div class="absolute -top-[20%] -left-[10%] w-[50%] h-[50%] rounded-full bg-indigo-600/10 blur-[120px]"></div>
                <div class="absolute top-[20%] -right-[10%] w-[40%] h-[40%] rounded-full bg-violet-600/10 blur-[120px]"></div>
                <div class="absolute -bottom-[20%] left-[20%] w-[60%] h-[60%] rounded-full bg-emerald-600/5 blur-[120px]"></div>
                
                <div class="absolute inset-0 bg-[url('/images/grid.svg')] bg-center [mask-image:linear-gradient(180deg,white,rgba(255,255,255,0))] opacity-10"></div>
            </div>

            <div class="relative z-10 w-full max-w-5xl mx-auto text-center flex flex-col items-center">
                <!-- Badge -->
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-300 text-xs font-bold uppercase tracking-widest mb-8">
                    <span class="flex h-2 w-2 rounded-full bg-indigo-500"></span>
                    Versi 2.0 Kini Tersedia
                </div>

                <h1 class="text-5xl md:text-7xl font-black text-white tracking-tight leading-tight mb-8">
                    Jurnal Trading Profesional <br class="hidden md:block"/>
                    Tanpa <span class="bg-gradient-to-r from-indigo-400 to-violet-400 bg-clip-text text-transparent italic">Lag Data</span>
                </h1>
                
                <p class="max-w-2xl text-lg md:text-xl text-slate-400 mb-12 leading-relaxed">
                    Sinkronisasi waktu nyata dengan MetaTrader 5. Catat, analisis, dan tingkatkan performa trading Anda dengan presisi tinggi dan wawasan mendalam.
                </p>

                <div class="flex flex-col sm:flex-row gap-4 items-center justify-center">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                        class="w-full sm:w-auto px-8 py-4 bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 text-white font-black text-sm uppercase tracking-widest rounded-xl shadow-xl shadow-indigo-500/20 transition-all duration-300 hover:-translate-y-1 flex items-center justify-center gap-2"
                    >
                        Buka Dashboard
                        <ArrowRight class="w-5 h-5" />
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('register')"
                            class="w-full sm:w-auto px-8 py-4 bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 text-white font-black text-sm uppercase tracking-widest rounded-xl shadow-xl shadow-indigo-500/20 transition-all duration-300 hover:-translate-y-1 flex items-center justify-center gap-2"
                        >
                            Mulai Sekarang Gratis
                            <ArrowRight class="w-5 h-5" />
                        </Link>
                        <Link
                            :href="route('login')"
                            class="w-full sm:w-auto px-8 py-4 bg-slate-800/50 hover:bg-slate-700/50 border border-slate-700 text-slate-300 hover:text-white font-black text-sm uppercase tracking-widest rounded-xl backdrop-blur-sm transition-all duration-300 text-center"
                        >
                            Masuk ke Akun
                        </Link>
                    </template>
                </div>
            </div>
            
            <!-- Floating Preview Card (Optional/Decorative) -->
            <div class="absolute bottom-0 left-1/2 -translate-x-1/2 translate-y-1/2 w-full max-w-4xl mx-auto px-6 opacity-40 blur-sm pointer-events-none hidden lg:block">
                <div class="h-64 rounded-t-3xl border-t border-x border-slate-800 bg-slate-900 shadow-2xl flex items-start justify-center pt-8">
                    <div class="w-3/4 h-32 rounded-xl bg-slate-800/50 border border-slate-700/50"></div>
                </div>
            </div>
        </main>

        <!-- Features Quick Look -->
        <section class="py-24 relative z-10 bg-slate-950 border-t border-slate-900">
            <div class="max-w-7xl mx-auto px-6 lg:px-12">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="p-8 rounded-3xl bg-slate-900/50 border border-slate-800 hover:bg-slate-800/50 transition-colors">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center mb-6">
                            <Zap class="w-6 h-6" />
                        </div>
                        <h3 class="text-xl font-bold text-white mb-3">MT5 Real-time Sync</h3>
                        <p class="text-slate-400 text-sm leading-relaxed">Eksekusi trading langsung tersinkronisasi. Pantau PNL, margin, dan ekuitas tanpa jeda refresh.</p>
                    </div>
                    <div class="p-8 rounded-3xl bg-slate-900/50 border border-slate-800 hover:bg-slate-800/50 transition-colors">
                        <div class="w-12 h-12 rounded-2xl bg-violet-500/10 text-violet-400 flex items-center justify-center mb-6">
                            <BarChart2 class="w-6 h-6" />
                        </div>
                        <h3 class="text-xl font-bold text-white mb-3">Analisis Lanjutan</h3>
                        <p class="text-slate-400 text-sm leading-relaxed">Pahami probabilitas kemenangan Anda. Hitung Winrate, Average RR, hingga Profit Factor secara otomatis.</p>
                    </div>
                    <div class="p-8 rounded-3xl bg-slate-900/50 border border-slate-800 hover:bg-slate-800/50 transition-colors">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center mb-6">
                            <Target class="w-6 h-6" />
                        </div>
                        <h3 class="text-xl font-bold text-white mb-3">Jurnal Presisi</h3>
                        <p class="text-slate-400 text-sm leading-relaxed">Catat rencana dan evaluasi psikologi trading. Sisipkan tangkapan layar langsung pada entri Anda.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="py-10 border-t border-slate-900 text-center relative z-10">
            <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-xs text-slate-500 font-medium">
                    &copy; 2026 UltraTrader Pro. All rights reserved.
                </p>
                <div class="text-[10px] text-slate-600 font-bold uppercase tracking-widest">
                    Laravel v{{ laravelVersion }} &bull; PHP v{{ phpVersion }}
                </div>
            </div>
        </footer>
    </div>
</template>
