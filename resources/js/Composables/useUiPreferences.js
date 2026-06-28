import { ref } from 'vue';

const STORAGE_KEY = 'synergy_ui_preferences';
const LEGACY_STORAGE_KEY = 'ultrader_ui_preferences';

const defaultPreferences = {
    fontFamily: 'outfit',
    textScale: 'sm',
    accentColor: 'indigo',
    density: 'comfortable',
    radius: 'rounded',
    reduceMotion: false
};

const preferences = ref({ ...defaultPreferences });
const isAppearancePanelOpen = ref(false);

const fontOptions = [
    { value: 'outfit', label: 'Outfit', css: '"Outfit", "Geist", Inter, ui-sans-serif, system-ui, sans-serif' },
    { value: 'geist', label: 'Geist', css: '"Geist", "Outfit", Inter, ui-sans-serif, system-ui, sans-serif' },
    { value: 'inter', label: 'Inter', css: 'Inter, ui-sans-serif, system-ui, sans-serif' },
    { value: 'system', label: 'System', css: 'ui-sans-serif, system-ui, sans-serif' },
    { value: 'mono', label: 'Mono', css: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace' },
    { value: 'serif', label: 'Serif', css: 'ui-serif, Georgia, Cambria, "Times New Roman", Times, serif' },
];

const textScaleOptions = [
    { value: 'xs', label: 'XS', name: 'Extra Small', css: '13px', previewClass: 'text-xs' },
    { value: 'sm', label: 'S', name: 'Small', css: '14px', previewClass: 'text-sm' },
    { value: 'md', label: 'M', name: 'Medium', css: '15px', previewClass: 'text-base' },
    { value: 'lg', label: 'L', name: 'Large', css: '16px', previewClass: 'text-lg' },
    { value: 'xl', label: 'XL', name: 'Extra Large', css: '17px', previewClass: 'text-xl' },
];

const legacyTextScaleMap = {
    compact: 'sm',
    normal: 'md',
    large: 'lg',
};

const accentOptions = [
    { value: 'indigo', label: 'Indigo', hex: '#4f46e5', rgb: '79, 70, 229' },
    { value: 'emerald', label: 'Emerald', hex: '#059669', rgb: '5, 150, 105' },
    { value: 'sky', label: 'Sky', hex: '#0284c7', rgb: '2, 132, 199' },
    { value: 'amber', label: 'Amber', hex: '#d97706', rgb: '217, 119, 6' },
    { value: 'rose', label: 'Rose', hex: '#e11d48', rgb: '225, 29, 72' },
    { value: 'violet', label: 'Violet', hex: '#7c3aed', rgb: '124, 58, 237' },
    { value: 'slate', label: 'Slate', hex: '#334155', rgb: '51, 65, 85' },
];

const densityOptions = [
    { value: 'compact', label: 'Compact' },
    { value: 'comfortable', label: 'Comfortable' },
    { value: 'relaxed', label: 'Relaxed' },
];

const radiusOptions = [
    { value: 'sharp', label: 'Sharp' },
    { value: 'rounded', label: 'Rounded' },
    { value: 'soft', label: 'Soft' },
];

const normalizePreferenceValue = (key, value) => {
    const allowedValues = {
        fontFamily: fontOptions.map(option => option.value),
        textScale: textScaleOptions.map(option => option.value),
        accentColor: accentOptions.map(option => option.value),
        density: densityOptions.map(option => option.value),
        radius: radiusOptions.map(option => option.value),
    };

    if (key === 'reduceMotion') {
        return Boolean(value);
    }

    if (key === 'textScale' && legacyTextScaleMap[value]) {
        return legacyTextScaleMap[value];
    }

    if (!allowedValues[key]?.includes(value)) {
        return defaultPreferences[key];
    }

    return value;
};

const normalizePreferences = (value = {}) => {
    const merged = { ...defaultPreferences, ...value };

    return Object.fromEntries(
        Object.entries(defaultPreferences).map(([key]) => [key, normalizePreferenceValue(key, merged[key])])
    );
};

const applyPreferencesToDom = () => {
    if (typeof document === 'undefined') {
        return;
    }

    const root = document.documentElement;
    const prefs = preferences.value;

    const font = fontOptions.find(f => f.value === prefs.fontFamily) || fontOptions[0];
    root.style.setProperty('--ut-font-family', font.css);
    root.dataset.uiFont = font.value;

    const size = textScaleOptions.find(s => s.value === prefs.textScale) || textScaleOptions[1];
    root.style.setProperty('--ut-font-size', size.css);
    root.dataset.uiTextScale = size.value;

    const accent = accentOptions.find(a => a.value === prefs.accentColor) || accentOptions[0];
    root.style.setProperty('--ut-accent-color', accent.hex);
    root.style.setProperty('--ut-accent-rgb', accent.rgb);
    root.style.setProperty('--ut-accent-soft', `rgba(${accent.rgb}, 0.12)`);
    root.style.setProperty('--ut-accent-muted', `rgba(${accent.rgb}, 0.18)`);
    root.dataset.accentColor = accent.value;

    root.dataset.uiDensity = prefs.density;
    root.dataset.uiRadius = prefs.radius;
    root.dataset.reduceMotion = prefs.reduceMotion ? 'true' : 'false';
};

const readStoredPreferences = () => {
    if (typeof localStorage === 'undefined') {
        return null;
    }

    const stored = localStorage.getItem(STORAGE_KEY) || localStorage.getItem(LEGACY_STORAGE_KEY);

    if (!stored) {
        return null;
    }

    try {
        return JSON.parse(stored);
    } catch (e) {
        return null;
    }
};

const savePreferences = () => {
    if (typeof localStorage === 'undefined') {
        return;
    }

    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(preferences.value));
        localStorage.removeItem(LEGACY_STORAGE_KEY);
    } catch (e) {
        // Ignore storage errors, for example private browsing or quota limits.
    }
};

export function useUiPreferences() {
    const initUiPreferences = () => {
        preferences.value = normalizePreferences(readStoredPreferences() || defaultPreferences);
        applyPreferencesToDom();
        savePreferences();
    };

    const setPreference = (key, value) => {
        if (Object.prototype.hasOwnProperty.call(preferences.value, key)) {
            preferences.value = {
                ...preferences.value,
                [key]: normalizePreferenceValue(key, value),
            };
            applyPreferencesToDom();
            savePreferences();
        }
    };

    const resetUiPreferences = () => {
        preferences.value = normalizePreferences(defaultPreferences);
        applyPreferencesToDom();
        savePreferences();
    };

    const openAppearancePanel = () => {
        isAppearancePanelOpen.value = true;
    };

    const closeAppearancePanel = () => {
        isAppearancePanelOpen.value = false;
    };

    const toggleAppearancePanel = () => {
        isAppearancePanelOpen.value = !isAppearancePanelOpen.value;
    };

    return {
        preferences,
        isAppearancePanelOpen,
        fontOptions,
        textScaleOptions,
        accentOptions,
        densityOptions,
        radiusOptions,
        initUiPreferences,
        setPreference,
        resetUiPreferences,
        openAppearancePanel,
        closeAppearancePanel,
        toggleAppearancePanel
    };
}
