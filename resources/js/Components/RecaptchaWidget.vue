<template>
    <div ref="container" class="recaptcha-widget">
        <div ref="target"></div>
        <p v-if="status === 'loading'" class="recaptcha-status">Loading CAPTCHA…</p>
        <div v-if="status === 'failed'" class="recaptcha-status" role="alert">
            The CAPTCHA could not be loaded. Please check your internet connection and try again.
            <button type="button" class="recaptcha-retry" @click="render">Retry</button>
        </div>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { loadRecaptcha } from '../recaptcha';

// Width of Google's normal widget; narrower containers get the compact one.
const NORMAL_WIDTH = 304;

const props = defineProps({
    siteKey: {
        type: String,
        required: true,
    },
});

// The response token: empty until the CAPTCHA is completed, and again once it expires.
const token = defineModel({ type: String, default: '' });

const container = ref(null);
const target = ref(null);
const status = ref('loading');

let widgetId = null;
let unmounted = false;

async function render() {
    status.value = 'loading';
    clear();

    try {
        const grecaptcha = await loadRecaptcha();

        if (unmounted) {
            return;
        }

        // Google cannot render twice into the same element, so use a new one each time.
        const element = document.createElement('div');
        target.value.replaceChildren(element);

        widgetId = grecaptcha.render(element, {
            sitekey: props.siteKey,
            size: container.value.clientWidth < NORMAL_WIDTH ? 'compact' : 'normal',
            callback: (response) => {
                token.value = response;
            },
            'expired-callback': () => {
                token.value = '';
            },
            'error-callback': () => {
                // Do not reset the broken widget, only remove it.
                widgetId = null;
                clear();
                status.value = 'failed';
            },
        });
        status.value = 'ready';
    } catch {
        if (!unmounted) {
            status.value = 'failed';
        }
    }
}

// A token can be used only once, so call this after every submit.
function reset() {
    token.value = '';

    if (widgetId !== null) {
        window.grecaptcha.reset(widgetId);
    }
}

function clear() {
    reset();
    widgetId = null;
    target.value?.replaceChildren();
}

onMounted(render);

onBeforeUnmount(() => {
    unmounted = true;
    clear();
});

defineExpose({ reset });
</script>

<style scoped>
.recaptcha-widget {
    min-height: 78px;
}

.recaptcha-status {
    margin: 0;
    font-size: 14px;
    color: #666;
}

.recaptcha-retry {
    display: block;
    margin-top: 8px;
    padding: 8px 16px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background: #fff;
    color: #333;
    font-size: 14px;
}
</style>
