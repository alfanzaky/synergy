import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

export function useManualTradeForm(props, emit) {
    const buildDefaults = () => ({
        status: 'closed',
        portfolio_id: props.defaultPortfolioId ?? props.portfolios[0]?.id ?? '',
        symbol: '',
        type: 'buy',
        volume: '',
        entry_price: '',
        exit_price: '',
        opened_at: '',
        closed_at: '',
        commission: '',
        swap: '',
        use_fallback_estimate: false,
        pnl_overridden: false,
        profit_loss_override: '',
        pnl_override_reason: '',
        notes: '',
    });

    const form = useForm(buildDefaults());
    const hasPortfolios = computed(() => props.portfolios.length > 0);
    const selectedPortfolio = computed(() => props.portfolios.find((portfolio) => String(portfolio.id) === String(form.portfolio_id)) ?? null);
    const errorMessages = computed(() => [...new Set(Object.values(form.errors).filter(Boolean))]);
    const redirectHint = computed(() => {
        if (form.processing) {
            return 'Saving your manual trade...';
        }

        return form.status === 'closed'
            ? 'After save, this closed trade will appear in Finished Trades and update manual portfolio balance.'
            : 'After save, this open trade will appear in Live Trades and can be closed later.';
    });

    const normalizeUnsignedDecimalString = (value) => {
        if (value === null || value === undefined) {
            return '';
        }

        let normalized = String(value).replace(/\s+/g, '').replace(/,/g, '.');
        normalized = normalized.replace(/[^0-9.]/g, '');

        const firstDotIndex = normalized.indexOf('.');

        if (firstDotIndex !== -1) {
            normalized = normalized.slice(0, firstDotIndex + 1) + normalized.slice(firstDotIndex + 1).replace(/\./g, '');
        }

        return normalized;
    };

    const normalizeSignedDecimalString = (value) => {
        if (value === null || value === undefined) {
            return '';
        }

        let normalized = String(value).replace(/\s+/g, '').replace(/,/g, '.');
        const isNegative = normalized.startsWith('-');

        normalized = normalized.replace(/[^0-9.]/g, '');

        const firstDotIndex = normalized.indexOf('.');

        if (firstDotIndex !== -1) {
            normalized = normalized.slice(0, firstDotIndex + 1) + normalized.slice(firstDotIndex + 1).replace(/\./g, '');
        }

        return isNegative ? `-${normalized}` : normalized;
    };

    const sanitizeDecimalField = (field, allowNegative = false) => {
        const value = form[field];

        if (value === '' || value === null || value === undefined) {
            return;
        }

        const normalized = allowNegative
            ? normalizeSignedDecimalString(value)
            : normalizeUnsignedDecimalString(value);

        if (normalized !== value) {
            form[field] = normalized;
        }
    };

    const resetForm = () => {
        const defaults = buildDefaults();

        form.defaults(defaults);
        form.reset();
        form.clearErrors();
    };

    const submit = () => {
        form
            .transform((data) => ({
                ...data,
                status: data.status || 'closed',
                symbol: data.symbol.trim().toUpperCase(),
                volume: normalizeUnsignedDecimalString(data.volume),
                entry_price: normalizeUnsignedDecimalString(data.entry_price),
                exit_price: normalizeUnsignedDecimalString(data.exit_price),
                commission: normalizeUnsignedDecimalString(data.commission),
                swap: normalizeSignedDecimalString(data.swap),
                profit_loss_override: normalizeSignedDecimalString(data.profit_loss_override),
                pnl_override_reason: data.pnl_override_reason?.trim() || '',
                notes: data.notes?.trim() || '',
            }))
            .post(route('trades.store'), {
                preserveScroll: true,
                onSuccess: () => {
                    emit('success');
                    resetForm();
                },
            });
    };

    const cancel = () => {
        resetForm();
        emit('cancel');
    };

    watch(
        () => form.symbol,
        (value) => {
            if (! value) {
                form.use_fallback_estimate = false;
                return;
            }

            const normalized = value.toUpperCase().replace(/\s+/g, '');

            if (normalized !== value) {
                form.symbol = normalized;
                return;
            }

            form.use_fallback_estimate = false;

            if (form.errors.symbol) {
                form.clearErrors('symbol');
            }
        }
    );

    watch(() => form.volume, () => sanitizeDecimalField('volume'));
    watch(() => form.entry_price, () => sanitizeDecimalField('entry_price'));
    watch(() => form.exit_price, () => sanitizeDecimalField('exit_price'));
    watch(() => form.commission, () => sanitizeDecimalField('commission'));
    watch(() => form.swap, () => sanitizeDecimalField('swap', true));
    watch(() => form.profit_loss_override, () => sanitizeDecimalField('profit_loss_override', true));

    watch(
        () => form.status,
        (status) => {
            if (status === 'open') {
                form.exit_price = '';
                form.closed_at = '';
                form.commission = '';
                form.swap = '';
                form.use_fallback_estimate = false;
                form.pnl_overridden = false;
                form.profit_loss_override = '';
                form.pnl_override_reason = '';
            }
        }
    );

    watch(
        () => [props.defaultPortfolioId, props.portfolios.length],
        () => {
            const defaults = buildDefaults();

            form.defaults(defaults);

            const hasCurrentPortfolio = props.portfolios.some((portfolio) => String(portfolio.id) === String(form.portfolio_id));

            if (! form.portfolio_id || ! hasCurrentPortfolio) {
                form.portfolio_id = defaults.portfolio_id;
            }
        }
    );

    return {
        form,
        hasPortfolios,
        selectedPortfolio,
        errorMessages,
        redirectHint,
        submit,
        cancel,
    };
}
