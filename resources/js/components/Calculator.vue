<template>
    <div class="bg-surface-raised rounded-2xl border border-white/10 shadow-2xl overflow-hidden">
        <!-- Display -->
        <div class="bg-surface-overlay px-6 pt-6 pb-4">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-3">Expression</p>
            <form @submit.prevent="calculate">
                <input
                    ref="inputEl"
                    v-model="expression"
                    type="text"
                    placeholder="e.g. (2+3)*4"
                    class="w-full bg-transparent text-2xl sm:text-3xl font-mono font-semibold text-white placeholder-gray-600 outline-none caret-brand-400"
                    :disabled="loading"
                    autofocus
                />
            </form>

            <!-- Result / Error display -->
            <div class="mt-4 min-h-[3rem] flex items-end justify-end">
                <Transition name="fade" mode="out-in">
                    <p v-if="result !== null" key="result" class="text-3xl sm:text-4xl font-mono font-bold text-brand-400 text-right">
                        = {{ result }}
                    </p>
                    <p v-else-if="error" key="error" class="text-sm text-red-400 text-right">
                        {{ error }}
                    </p>
                    <p v-else key="placeholder" class="text-3xl sm:text-4xl font-mono font-bold text-gray-700 text-right">
                        = 0
                    </p>
                </Transition>
            </div>
        </div>

        <!-- Button grid -->
        <div class="p-4 grid grid-cols-5 gap-2">
            <button
                v-for="btn in buttons"
                :key="btn.label"
                @click="handleButton(btn)"
                :class="[
                    'h-14 rounded-xl font-semibold transition-all active:scale-95',
                    btn.span === 2 ? 'col-span-2' : '',
                    btn.size === 'sm' ? 'text-sm' : 'text-lg',
                    btn.type === 'equals'
                        ? 'bg-brand-500 hover:bg-brand-600 text-white shadow-lg shadow-brand-500/20'
                        : btn.type === 'operator'
                            ? 'bg-brand-500/15 hover:bg-brand-500/25 text-brand-400'
                            : btn.type === 'function'
                                ? 'bg-brand-500/10 hover:bg-brand-500/20 text-brand-400'
                                : btn.type === 'action'
                                    ? 'bg-white/5 hover:bg-white/10 text-gray-400'
                                    : 'bg-surface-overlay hover:bg-white/10 text-gray-200',
                ]"
            >
                {{ btn.label }}
            </button>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import axios from 'axios';

const emit = defineEmits(['calculated']);

const inputEl = ref(null);
const expression = ref('');
const result = ref(null);
const error = ref('');
const loading = ref(false);

const buttons = [
    { label: 'C', type: 'action', action: 'clear' },
    { label: '(', type: 'action', action: 'append', value: '(' },
    { label: ')', type: 'action', action: 'append', value: ')' },
    { label: 'sqrt', type: 'function', action: 'append', value: 'sqrt(', size: 'sm' },
    { label: '^', type: 'operator', action: 'append', value: '^' },
    { label: '7', type: 'number', action: 'append', value: '7' },
    { label: '8', type: 'number', action: 'append', value: '8' },
    { label: '9', type: 'number', action: 'append', value: '9' },
    { label: '/', type: 'operator', action: 'append', value: '/' },
    { label: '*', type: 'operator', action: 'append', value: '*' },
    { label: '4', type: 'number', action: 'append', value: '4' },
    { label: '5', type: 'number', action: 'append', value: '5' },
    { label: '6', type: 'number', action: 'append', value: '6' },
    { label: '-', type: 'operator', action: 'append', value: '-' },
    { label: '+', type: 'operator', action: 'append', value: '+' },
    { label: '1', type: 'number', action: 'append', value: '1' },
    { label: '2', type: 'number', action: 'append', value: '2' },
    { label: '3', type: 'number', action: 'append', value: '3' },
    { label: '=', type: 'equals', action: 'calculate', span: 2 },
    { label: '0', type: 'number', action: 'append', value: '0', span: 2 },
    { label: '.', type: 'number', action: 'append', value: '.' },
];

function handleButton(btn) {
    if (btn.action === 'clear') {
        expression.value = '';
        result.value = null;
        error.value = '';
        inputEl.value?.focus();
    } else if (btn.action === 'append') {
        expression.value += btn.value;
        inputEl.value?.focus();
    } else if (btn.action === 'calculate') {
        calculate();
    }
}

async function calculate() {
    if (!expression.value.trim()) return;

    loading.value = true;
    error.value = '';
    result.value = null;

    try {
        const response = await axios.post('/api/calculate', {
            expression: expression.value,
        });

        result.value = response.data.result;
        emit('calculated', response.data);
    } catch (e) {
        if (e.response?.status === 422) {
            error.value = e.response.data.error || 'Invalid expression';
        } else {
            error.value = 'Something went wrong. Please try again.';
        }
    } finally {
        loading.value = false;
    }
}
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.15s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
