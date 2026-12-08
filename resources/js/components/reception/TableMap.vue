<script setup lang="ts">
import { computed } from 'vue';
import type { ReceptionTable } from '@/data/reception';

const props = defineProps<{
    tables: ReceptionTable[];
    filter: string;
    search: string;
}>();
const emit = defineEmits<{
    select: [table: ReceptionTable];
    'update:filter': [value: string];
    'update:search': [value: string];
}>();

const filteredTables = computed(() =>
    props.tables.filter((table) => {
        const matchesSearch = !props.search || String(table.id).includes(props.search);
        const matchesFilter =
            props.search.length > 0 ||
            props.filter === 'Todas' ||
            (props.filter === 'Livres' && table.status === 'livre') ||
            (props.filter === 'Reservadas' && table.status === 'reservada') ||
            (props.filter === 'Ocupadas' && table.status === 'ocupada') ||
            (props.filter === 'Aguardando limpeza' && table.status === 'aguardando-limpeza') ||
            (props.filter === 'Em limpeza' && table.status === 'em-limpeza') ||
            (props.filter === 'Limpeza concluída' && table.status === 'limpeza-concluida');

        return matchesSearch && matchesFilter;
    }),
);
</script>

<template>
    <v-card class="reception-card table-map-card">
        <div class="card-heading">
            <div>
                <div class="text-subtitle-1 font-weight-bold">
                    Mapa de mesas
                </div>
                <div class="text-caption text-medium-emphasis">
                    50 mesas · visão operacional
                </div>
            </div>
        </div>
        <div class="d-flex ga-2 flex-wrap px-4 pb-3">
            <v-text-field
                :model-value="search"
                @update:model-value="emit('update:search', $event)"
                label="Nº da mesa"
                prepend-inner-icon="mdi-magnify"
                variant="outlined"
                density="compact"
                hide-details
                class="table-search"
            />
            <v-select
                :model-value="filter"
                @update:model-value="emit('update:filter', $event)"
                :items="[
                    'Todas',
                    'Livres',
                    'Reservadas',
                    'Ocupadas',
                    'Aguardando limpeza',
                    'Em limpeza',
                    'Limpeza concluída',
                ]"
                label="Filtrar situação"
                variant="outlined"
                density="compact"
                hide-details
                class="table-filter"
            />
        </div>
        <div class="table-legend px-4 pb-3">
            <span
                v-for="item in [
                    { label: 'Livre', color: 'grey' },
                    { label: 'Reservada', color: 'info' },
                    { label: 'Ocupada', color: 'error' },
                    { label: 'Aguardando limpeza', color: 'warning' },
                    { label: 'Em limpeza', color: 'info' },
                    { label: 'Limpeza concluída', color: 'success' },
                ]"
                :key="item.label"
                ><i :class="`legend-dot bg-${item.color}`" />{{
                    item.label
                }}</span
            >
        </div>
        <div class="table-grid px-4 pb-4">
            <button
                v-for="table in filteredTables"
                :key="table.id"
                type="button"
                class="table-tile"
                :class="`table-${table.status}`"
                @click="emit('select', table)"
            >
                <strong>{{ String(table.id).padStart(2, '0') }}</strong>
                <span>{{
                    table.status === 'livre'
                        ? 'Livre'
                        : table.status === 'reservada'
                          ? 'Reservada'
                          : table.status === 'aguardando-limpeza'
                            ? 'Aguardando limpeza'
                            : table.status === 'em-limpeza'
                              ? 'Em limpeza'
                              : table.status === 'limpeza-concluida'
                                ? 'Limpeza concluída'
                                : 'Ocupada'
                }}</span>
            </button>
            <div v-if="filteredTables.length === 0" class="table-empty">
                Nenhuma mesa encontrada.
            </div>
        </div>
    </v-card>
</template>

<style scoped>
.reception-card {
    border: 1px solid rgb(var(--v-theme-on-surface), 0.08);
    border-radius: 16px !important;
}
.card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px;
}
.table-map-card :deep(.v-field) {
    border-radius: 12px;
}
.table-search {
    min-width: 180px;
    flex: 1 1 180px;
    max-width: 260px;
}
.table-filter {
    min-width: 220px;
    flex: 0 0 220px;
    max-width: 260px;
}
.table-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    color: rgb(var(--v-theme-on-surface), 0.65);
    font-size: 11px;
}
.table-legend span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.legend-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
}
.table-grid {
    display: grid;
    grid-template-columns: repeat(10, minmax(48px, 1fr));
    gap: 9px;
}
.table-empty {
    grid-column: 1 / -1;
    padding: 24px 8px;
    color: rgb(var(--v-theme-on-surface), 0.6);
    text-align: center;
}
.table-tile {
    min-width: 0;
    min-height: 72px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border: 1px solid;
    border-radius: 14px;
    color: inherit;
    cursor: pointer;
    transition:
        transform 0.15s,
        filter 0.15s;
}
.table-tile:hover {
    transform: translateY(-2px);
    filter: brightness(1.15);
}
.table-tile strong {
    font-size: 22px;
    line-height: 1;
}
.table-tile span,
.table-tile small {
    font-size: 11px;
    font-weight: 500;
    opacity: 0.75;
}
.table-tile small {
    overflow: hidden;
    max-width: 100%;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.table-livre {
    background: #202b3d;
    border-color: #66748a;
    color: #d2d8e2;
}
.table-reservada {
    background: #244574;
    border-color: #8fb8ff;
    color: #a9c9ff;
}
.table-aguardando-pedido {
    background: rgb(var(--v-theme-warning), 0.14);
    border-color: rgb(var(--v-theme-warning), 0.38);
    color: rgb(var(--v-theme-warning));
}
.table-em-atendimento {
    background: rgb(var(--v-theme-primary), 0.18);
    border-color: rgb(var(--v-theme-secondary), 0.5);
    color: rgb(var(--v-theme-secondary));
}
.table-ocupada {
    background: #4b2329;
    border-color: #ff8f8f;
    color: #ff9b9b;
}
.table-aguardando-limpeza {
    background: rgb(var(--v-theme-on-surface), 0.08);
    border-color: #ffbd62;
    color: #ffd18b;
}
.table-em-limpeza {
    background: #263b60;
    border-color: #9dbdff;
    color: #c5d8ff;
}
.table-limpeza-concluida {
    background: #214936;
    border-color: #75d8a3;
    color: #a7efc5;
}
.table-indisponivel {
    background: #121316;
    border-color: #30333a;
    color: #656b76;
}
@media (max-width: 800px) {
    .table-search,
    .table-filter {
        min-width: 100%;
        max-width: none;
        flex-basis: 100%;
    }

    .table-grid {
        grid-template-columns: repeat(6, minmax(42px, 1fr));
    }
}
</style>
