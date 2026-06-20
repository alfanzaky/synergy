import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';

const todayDate = () => new Date().toISOString().slice(0, 10);

const buildDefaults = (mode, entryData = null) => {
    if (mode === 'edit' && entryData) {
        return {
            _method: 'PUT',
            title: entryData.title || '',
            content: entryData.content || '',
            entry_date: entryData.entry_date || '',
            trade_id: entryData.trade?.id ?? entryData.trade_id ?? null,
            screenshot: null,
            type: entryData.type || 'trade_review',
            setup_type: entryData.setup_type || '',
            session: entryData.session || '',
            market_condition: entryData.market_condition || '',
            market_bias: entryData.market_bias || '',
            trading_plan: entryData.trading_plan || '',
            emotion: entryData.emotion || '',
            mistake_tags: entryData.mistake_tags || [],
            discipline_score: entryData.discipline_score || '',
            followed_plan: entryData.followed_plan ?? null,
            respected_risk: entryData.respected_risk ?? null,
            overtraded: entryData.overtraded ?? false,
            revenge_traded: entryData.revenge_traded ?? false,
            net_pnl: entryData.net_pnl || '',
            total_trades: entryData.total_trades || '',
            lesson: entryData.lesson || '',
            tomorrow_focus: entryData.tomorrow_focus || '',
        };
    }

    return {
        title: '',
        content: '',
        entry_date: todayDate(),
        trade_id: null,
        screenshot: null,
        type: 'trade_review',
        setup_type: '',
        session: '',
        market_condition: '',
        market_bias: '',
        trading_plan: '',
        emotion: '',
        mistake_tags: [],
        discipline_score: '',
        followed_plan: null,
        respected_risk: null,
        overtraded: false,
        revenge_traded: false,
        net_pnl: '',
        total_trades: '',
        lesson: '',
        tomorrow_focus: '',
    };
};

export function useJournalForm(props, options = {}) {
    const mode = options.mode ?? 'create';
    const entryData = computed(() => props.entry?.data || props.entry || null);
    const form = useForm({
        ...buildDefaults(mode, entryData.value),
        ...(mode === 'create' ? (props.defaults || {}) : {}),
    });
    const screenshotPreview = ref(mode === 'edit' ? entryData.value?.screenshot_url || null : null);

    const handleScreenshotChange = (event) => {
        const file = event.target.files?.[0];

        if (! file) {
            return;
        }

        form.screenshot = file;

        const reader = new FileReader();
        reader.onload = (loadEvent) => {
            screenshotPreview.value = loadEvent.target?.result ?? null;
        };
        reader.readAsDataURL(file);
    };

    const clearScreenshot = () => {
        screenshotPreview.value = null;
        form.screenshot = null;
    };

    const resetForm = () => {
        const defaults = {
            ...buildDefaults(mode, entryData.value),
            ...(mode === 'create' ? (props.defaults || {}) : {}),
        };

        form.defaults(defaults);
        form.reset();
        form.clearErrors();
        screenshotPreview.value = mode === 'edit' ? entryData.value?.screenshot_url || null : null;
    };

    const submit = () => {
        if (mode === 'edit' && entryData.value) {
            form.post(route('journal.update', entryData.value.id), {
                forceFormData: true,
            });
            return;
        }

        form.post(route('journal.store'), {
            forceFormData: true,
            onSuccess: () => {
                resetForm();
            },
        });
    };

    const deleteEntry = () => {
        if (mode !== 'edit' || ! entryData.value) {
            return;
        }

        if (confirm('Apakah Anda yakin ingin menghapus catatan ini?')) {
            form.delete(route('journal.destroy', entryData.value.id));
        }
    };

    return {
        form,
        screenshotPreview,
        handleScreenshotChange,
        clearScreenshot,
        submit,
        deleteEntry,
    };
}
