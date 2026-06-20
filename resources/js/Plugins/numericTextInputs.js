const NUMBER_INPUT_SELECTOR = 'input[type="number"]';

const isInput = (element) => element instanceof HTMLInputElement;

const hasDecimalStep = (element) => {
    const step = String(element.getAttribute('step') ?? '').trim().toLowerCase();

    return step === '' || step === 'any' || step.includes('.') || Number(step) !== 1;
};

const allowsNegative = (element) => {
    const min = element.getAttribute('min');
    const placeholder = element.getAttribute('placeholder') ?? '';

    if (min !== null && min !== '') {
        return Number(min) < 0;
    }

    return placeholder.includes('-');
};

export const sanitizeNumericText = (value, options = {}) => {
    const { decimal = true, signed = false } = options;
    const raw = String(value ?? '').replace(/,/g, '.');
    let output = '';
    let hasDecimal = false;
    let hasSign = false;

    for (const char of raw) {
        if (char >= '0' && char <= '9') {
            output += char;
            continue;
        }

        if (decimal && char === '.' && !hasDecimal) {
            output += char;
            hasDecimal = true;
            continue;
        }

        if (signed && char === '-' && !hasSign && output.length === 0) {
            output += char;
            hasSign = true;
        }
    }

    return output;
};

const sanitizeElementValue = (element) => {
    if (!isInput(element)) {
        return;
    }

    const nextValue = sanitizeNumericText(element.value, {
        decimal: element.dataset.numericMode !== 'integer',
        signed: element.dataset.numericSigned === 'true',
    });

    if (element.value === nextValue) {
        return;
    }

    const cursor = element.selectionStart ?? nextValue.length;
    const diff = element.value.length - nextValue.length;

    element.value = nextValue;

    try {
        const nextCursor = Math.max(0, cursor - diff);
        element.setSelectionRange(nextCursor, nextCursor);
    } catch (_) {
        // Ignore cursor placement errors on unsupported input states.
    }

    element.dispatchEvent(new Event('input', { bubbles: true }));
};

const upgradeNumericInput = (element) => {
    if (!isInput(element) || element.dataset.numericTextInput === 'true') {
        return;
    }

    if (element.type !== 'number') {
        return;
    }

    const decimal = hasDecimalStep(element);
    const signed = allowsNegative(element);

    element.dataset.numericTextInput = 'true';
    element.dataset.numericMode = decimal ? 'decimal' : 'integer';
    element.dataset.numericSigned = signed ? 'true' : 'false';
    element.dataset.originalInputType = 'number';

    element.type = 'text';
    element.inputMode = decimal ? 'decimal' : 'numeric';
    element.autocomplete = element.autocomplete || 'off';

    sanitizeElementValue(element);
};

const upgradeTree = (root = document) => {
    if (!root?.querySelectorAll) {
        return;
    }

    if (isInput(root)) {
        upgradeNumericInput(root);
    }

    root.querySelectorAll(NUMBER_INPUT_SELECTOR).forEach(upgradeNumericInput);
};

const handleInput = (event) => {
    const element = event.target;

    if (!isInput(element) || element.dataset.numericTextInput !== 'true') {
        return;
    }

    sanitizeElementValue(element);
};

const handleBeforeInput = (event) => {
    const element = event.target;

    if (!isInput(element) || element.dataset.numericTextInput !== 'true' || !event.data) {
        return;
    }

    const decimal = element.dataset.numericMode !== 'integer';
    const signed = element.dataset.numericSigned === 'true';
    const allowed = decimal ? /[0-9.,-]/ : /[0-9-]/;

    if (!allowed.test(event.data) || (!signed && event.data.includes('-'))) {
        event.preventDefault();
    }
};

const handleWheel = (event) => {
    const element = event.target;

    if (!isInput(element) || element.dataset.numericTextInput !== 'true') {
        return;
    }

    element.blur();
};

const createObserver = () => new MutationObserver((mutations) => {
    for (const mutation of mutations) {
        mutation.addedNodes.forEach((node) => {
            if (node.nodeType === Node.ELEMENT_NODE) {
                upgradeTree(node);
            }
        });
    }
});

export default {
    install() {
        if (typeof window === 'undefined' || typeof document === 'undefined') {
            return;
        }

        const start = () => {
            upgradeTree(document);

            document.addEventListener('input', handleInput, true);
            document.addEventListener('beforeinput', handleBeforeInput, true);
            document.addEventListener('wheel', handleWheel, { capture: true, passive: true });

            const observer = createObserver();
            observer.observe(document.documentElement, {
                childList: true,
                subtree: true,
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', start, { once: true });
            return;
        }

        start();
    },
};
