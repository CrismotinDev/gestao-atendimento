<script setup lang="ts">
import { computed } from 'vue';

type Indicator = {
    label: string;
    value: string;
    icon: string;
    color: string;
    filter?: string;
    active?: boolean;
};

const props = defineProps<{
    indicators: Indicator[];
    showSelection?: boolean;
}>();

const emit = defineEmits<{
    select: [filter?: string];
}>();

const selectedLabel = computed(() => props.indicators.find((item) => item.active)?.label ?? 'Nenhum');
</script>

<template>
    <v-card class="indicators-panel" rounded="xl">
        <div class="indicator-grid">
            <v-card
                v-for="item in indicators"
                :key="item.label"
                class="indicator-card"
                :class="{ 'indicator-card--active': item.active, 'indicator-card--clickable': item.filter }"
                rounded="lg"
                variant="flat"
                role="button"
                :tabindex="item.filter ? 0 : -1"
                @click="item.filter && emit('select', item.filter)"
                @keydown.enter="item.filter && emit('select', item.filter)"
            >
                <v-icon :icon="item.icon" :color="item.color.startsWith('#') ? undefined : item.color" :style="item.color.startsWith('#') ? { color: item.color } : undefined" size="20" />
                <strong :class="item.color.startsWith('#') ? undefined : `text-${item.color}`" :style="item.color.startsWith('#') ? { color: item.color } : undefined">{{ item.value }}</strong>
                <span>{{ item.label }}</span>
            </v-card>
        </div>
        <div v-if="props.showSelection !== false" class="indicator-selection">
            Filtro selecionado: <strong>{{ selectedLabel }}</strong>
        </div>
    </v-card>
</template>

<style scoped>
.indicators-panel {
    padding: 12px 14px 10px;
    background: rgb(var(--v-theme-surface-variant), 0.28) !important;
    border: 1px solid rgba(var(--v-border-color), 0.65);
}

.indicator-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
}

.indicator-card {
    display: flex;
    min-height: 84px;
    flex-direction: column;
    align-items: flex-start;
    justify-content: space-between;
    padding: 10px;
    background: rgba(var(--v-theme-surface), 0.45) !important;
    border: 1px solid rgba(var(--v-border-color), 0.75);
    transition: border-color 0.15s ease, background 0.15s ease, transform 0.15s ease;
}

.indicator-card--clickable {
    cursor: pointer;
}

.indicator-card--clickable:hover,
.indicator-card--clickable:focus-visible {
    transform: translateY(-1px);
    border-color: rgba(var(--v-theme-primary), 0.8);
}

.indicator-card--active {
    border-color: rgb(var(--v-theme-primary)) !important;
    background: rgba(var(--v-theme-primary), 0.08) !important;
}

.indicator-card strong {
    font-size: 22px;
    line-height: 1;
}

.indicator-card span {
    overflow: hidden;
    width: 100%;
    color: rgba(var(--v-theme-on-surface), 0.82);
    font-size: 12px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.indicator-selection {
    margin-top: 7px;
    color: rgba(var(--v-theme-on-surface), 0.7);
    font-size: 12px;
}

.indicator-selection strong {
    color: rgba(var(--v-theme-on-surface), 0.95);
}

@media (max-width: 700px) {
    .indicator-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
