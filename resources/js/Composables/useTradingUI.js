/**
 * Composable untuk menangani logika visual UI trading.
 * Berfokus pada penentuan warna, skema badge, dan tanda indikator trend.
 */
export function useTradingUI() {

    /**
     * Mendapatkan kelas CSS (Emerald/Rose) berdasarkan tipe transaksi atau arah harga.
     * @param {string} type - 'buy', 'sell', 'deposit', 'withdrawal', 'long', 'short', 'profit', 'loss'
     * @param {string} mode - 'text' | 'badge' | 'bg'
     */
    const getTrendClass = (type, mode = 'text') => {
        const isUp = ['buy', 'deposit', 'long', 'profit'].includes(type?.toLowerCase());
        const isDown = ['sell', 'withdrawal', 'short', 'loss'].includes(type?.toLowerCase());

        if (mode === 'text') {
            if (isUp) return 'text-emerald-600';
            if (isDown) return 'text-rose-600';
            return 'text-gray-500';
        }

        if (mode === 'badge') {
            if (isUp) return 'bg-emerald-50 text-emerald-600 border-emerald-100';
            if (isDown) return 'bg-rose-50 text-rose-600 border-rose-100';
            return 'bg-gray-50 text-gray-400 border-gray-100';
        }
        
        if (mode === 'bg') {
            if (isUp) return 'bg-emerald-600';
            if (isDown) return 'bg-rose-600';
            return 'bg-gray-400';
        }

        return '';
    };

    /**
     * Mendapatkan tanda matematika (+ / -) berdasarkan tipe transaksi.
     */
    const getAmountSign = (type) => {
        const isUp = ['buy', 'deposit', 'profit'].includes(type?.toLowerCase());
        const isDown = ['sell', 'withdrawal', 'loss'].includes(type?.toLowerCase());
        if (isUp) return '+';
        if (isDown) return '-';
        return '';
    };

    return {
        getTrendClass,
        getAmountSign
    };
}
