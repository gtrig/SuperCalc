<template>
    <div class="bg-surface-raised rounded-2xl border border-white/10 shadow-2xl overflow-hidden flex flex-col" style="max-height: calc(100vh - 10rem);">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-white/5 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
                </svg>
                <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wider">History</h2>
            </div>
            <button
                v-if="calculations.length"
                @click="clearAll"
                class="text-xs font-medium px-3 py-1.5 text-red-400 hover:text-red-300 hover:bg-red-500/10 rounded-lg transition-colors"
                :disabled="clearing"
            >
                {{ clearing ? 'Clearing...' : 'Clear All' }}
            </button>
        </div>

        <!-- List -->
        <div class="flex-1 overflow-y-auto min-h-0">
            <div v-if="loadingInitial" class="flex items-center justify-center py-16">
                <div class="w-6 h-6 border-2 border-brand-500/30 border-t-brand-500 rounded-full animate-spin"></div>
            </div>

            <div v-else-if="!calculations.length" class="flex flex-col items-center justify-center py-16 text-gray-600">
                <svg class="w-10 h-10 mb-3 text-gray-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="2" width="16" height="20" rx="2" />
                    <line x1="8" y1="6" x2="16" y2="6" />
                    <line x1="8" y1="10" x2="16" y2="10" />
                    <line x1="8" y1="14" x2="12" y2="14" />
                </svg>
                <p class="text-sm">No calculations yet</p>
                <p class="text-xs text-gray-700 mt-1">Results will appear here</p>
            </div>

            <TransitionGroup v-else name="list" tag="div" class="divide-y divide-white/5">
                <div
                    v-for="calc in calculations"
                    :key="calc.id"
                    class="group flex items-center justify-between px-6 py-3.5 hover:bg-white/[0.03] transition-colors cursor-pointer"
                    @click="reuse(calc.expression)"
                    title="Click to use this expression"
                >
                    <div class="min-w-0 flex-1 mr-3">
                        <p class="text-sm font-mono text-gray-500 truncate group-hover:text-brand-400/70 transition-colors">{{ calc.expression }}</p>
                        <p class="text-lg font-mono font-semibold text-gray-200">= {{ formatResult(calc.result) }}</p>
                    </div>
                    <button
                        @click.stop="remove(calc.id)"
                        class="shrink-0 p-2 rounded-lg text-gray-600 hover:text-red-400 hover:bg-red-500/10 opacity-0 group-hover:opacity-100 transition-all"
                        title="Delete"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6" />
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                        </svg>
                    </button>
                </div>
            </TransitionGroup>
        </div>

        <!-- Load more -->
        <div v-if="nextCursor" class="px-6 py-3 border-t border-white/5 shrink-0">
            <button
                @click="loadMore"
                class="w-full py-2 text-sm font-medium text-brand-400 hover:text-brand-300 hover:bg-brand-500/10 rounded-lg transition-colors"
                :disabled="loadingMore"
            >
                {{ loadingMore ? 'Loading...' : 'Load older calculations' }}
            </button>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';

function formatResult(value) {
    const num = parseFloat(value);
    if (Number.isInteger(num)) return num.toString();
    return parseFloat(num.toFixed(6)).toString();
}

const emit = defineEmits(['reuse']);

const calculations = ref([]);
const nextCursor = ref(null);
const loadingInitial = ref(true);
const loadingMore = ref(false);
const clearing = ref(false);

onMounted(() => fetchHistory());

async function fetchHistory(cursor = null) {
    const params = {};
    if (cursor) params.cursor = cursor;

    const response = await axios.get('/api/calculations', { params });

    if (cursor) {
        calculations.value.push(...response.data.data);
    } else {
        calculations.value = response.data.data;
    }

    nextCursor.value = response.data.next_cursor;
    loadingInitial.value = false;
}

async function loadMore() {
    if (!nextCursor.value) return;
    loadingMore.value = true;
    await fetchHistory(nextCursor.value);
    loadingMore.value = false;
}

async function remove(id) {
    await axios.delete(`/api/calculations/${id}`);
    calculations.value = calculations.value.filter(c => c.id !== id);
}

async function clearAll() {
    clearing.value = true;
    await axios.delete('/api/calculations');
    calculations.value = [];
    nextCursor.value = null;
    clearing.value = false;
}

function reuse(expression) {
    emit('reuse', expression);
}

function prepend(calculation) {
    calculations.value.unshift(calculation);
}

defineExpose({ prepend });
</script>

<style scoped>
.list-enter-active {
    transition: all 0.3s ease;
}
.list-leave-active {
    transition: all 0.2s ease;
}
.list-enter-from {
    opacity: 0;
    transform: translateY(-10px);
}
.list-leave-to {
    opacity: 0;
    transform: translateX(20px);
}
</style>
