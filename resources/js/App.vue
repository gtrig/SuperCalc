<template>
    <div class="min-h-screen flex flex-col">
        <!-- Header -->
        <header class="border-b border-white/10 bg-surface-raised/60 backdrop-blur-md sticky top-0 z-10">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-brand-400 to-brand-600 flex items-center justify-center shadow-lg shadow-brand-500/20">
                        <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="2" width="16" height="20" rx="2" />
                            <line x1="8" y1="6" x2="16" y2="6" />
                            <line x1="8" y1="10" x2="10" y2="10" />
                            <line x1="14" y1="10" x2="16" y2="10" />
                            <line x1="8" y1="14" x2="10" y2="14" />
                            <line x1="14" y1="14" x2="16" y2="14" />
                            <line x1="8" y1="18" x2="16" y2="18" />
                        </svg>
                    </div>
                    <span class="text-lg font-bold tracking-tight text-white">SuperCalc</span>
                </div>
                <span class="text-xs text-gray-500 font-medium tracking-wide">
                    powered by <span class="text-gray-400 font-semibold">CalcTek</span>
                </span>
            </div>
        </header>

        <!-- Main content -->
        <main class="flex-1 py-8 px-4 sm:px-6">
            <div class="max-w-6xl mx-auto flex flex-col lg:flex-row gap-6">
                <div class="w-full lg:w-5/12">
                    <Calculator ref="calculator" @calculated="onCalculated" />
                </div>
                <div class="w-full lg:w-7/12">
                    <TickerTape ref="tickerTape" @reuse="onReuse" />
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="border-t border-white/5 py-4">
            <p class="text-center text-xs text-gray-600">
                SuperCalc &mdash; API-driven calculator by CalcTek
            </p>
        </footer>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import Calculator from './components/Calculator.vue';
import TickerTape from './components/TickerTape.vue';

const calculator = ref(null);
const tickerTape = ref(null);

function onCalculated(calculation) {
    tickerTape.value?.prepend(calculation);
}

function onReuse(expression) {
    calculator.value?.setExpression(expression);
}
</script>
