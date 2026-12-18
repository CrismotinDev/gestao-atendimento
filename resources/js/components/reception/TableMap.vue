<script setup lang="ts">
import { computed } from 'vue';
import type { ReceptionTable } from '@/data/reception';

const props = defineProps<{ tables: ReceptionTable[]; filter: string; search: string }>();
const emit = defineEmits<{
    select: [table: ReceptionTable];
    'update:filter': [value: string];
    'update:search': [value: string];
}>();

function visualStatus(status: ReceptionTable['status']) {
    return status;
}

function statusLabel(status: ReceptionTable['status']) {
    const value = visualStatus(status);
    return value === 'livre'
        ? 'Livre'
        : value === 'reservada'
          ? 'Reservada'
          : value === 'aguardando-atendimento'
            ? 'Aguardando'
            : 'Ocupada';
}

function statusDetail(table: ReceptionTable) {
    if (table.status === 'livre') return 'Disponível agora';
    if (table.customer) return table.customer;
    if (table.status === 'aguardando-atendimento') return 'Aguardando atendimento';
    return `${table.capacity} lugares`;
}

function statusColor(status: ReceptionTable['status']) {
    return status === 'livre'
        ? 'success'
        : status === 'reservada'
          ? 'info'
          : status === 'aguardando-atendimento'
            ? 'warning'
            : 'error';
}

const filteredTables = computed(() => props.tables.filter((table) => {
    const matchesSearch = !props.search || String(table.id).includes(props.search);
    const status = visualStatus(table.status);
    const matchesFilter = props.search.length > 0 || props.filter === 'Todas'
        || (props.filter === 'Livres' && status === 'livre')
        || (props.filter === 'Reservadas' && status === 'reservada')
        || (props.filter === 'Aguardando atendimento' && status === 'aguardando-atendimento')
        || (props.filter === 'Ocupadas' && status === 'ocupada');
    return matchesSearch && matchesFilter;
}));
</script>

<template>
    <v-card rounded="lg">
        <v-card-text v-if="false" class="px-2 py-1">
            <div class="text-subtitle-2 font-weight-bold">Mapa de mesas</div>
            <div class="text-caption text-medium-emphasis">50 mesas · visão operacional</div>
        </v-card-text>
        <v-row dense class="px-4 pt-2 pb-2">
            <v-col cols="12" sm="6">
                <v-text-field :model-value="search" label="Nº mesa" prepend-inner-icon="mdi-magnify" variant="outlined" density="compact" rounded="lg" hide-details @update:model-value="emit('update:search', $event)" />
            </v-col>
            <v-col cols="12" sm="6">
                <v-select :model-value="filter" :items="['Todas', 'Livres', 'Reservadas', 'Aguardando atendimento', 'Ocupadas']" label="Situação" variant="outlined" density="compact" rounded="lg" hide-details @update:model-value="emit('update:filter', $event)" />
            </v-col>
        </v-row>
        <div class="d-flex flex-wrap ga-2 px-4 pb-3">
            <v-chip color="success" size="x-small" variant="tonal">Livre</v-chip>
            <v-chip color="info" size="x-small" variant="tonal">Reservada</v-chip>
            <v-chip color="warning" size="x-small" variant="tonal">Aguardando atendimento</v-chip>
            <v-chip color="error" size="x-small" variant="tonal">Ocupada</v-chip>
        </div>
        <div v-if="filteredTables.length" class="table-grid px-4 pb-4">
            <v-btn
                v-for="table in filteredTables"
                :key="table.id"
                :aria-label="`Abrir detalhes da mesa ${table.id}`"
                :color="statusColor(table.status)"
                variant="tonal"
                rounded="xl"
                class="table-card text-none"
                @click="emit('select', table)"
            >
                <span class="table-card-content">
                    <span class="table-card-label">MESA</span>
                    <strong class="table-card-number">{{ String(table.id).padStart(2, '0') }}</strong>
                    <span class="table-card-status">{{ statusLabel(table.status) }}</span>
                    <span class="table-card-detail">{{ statusDetail(table) }}</span>
                </span>
            </v-btn>
        </div>
        <v-empty-state v-else title="Nenhuma mesa encontrada" class="py-8" />
    </v-card>
</template>

<style scoped>
.table-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(142px, 1fr));
    gap: 10px;
}

.table-card {
    min-height: 112px;
    padding: 12px 10px !important;
}

.table-card :deep(.v-btn__content) {
    width: 100%;
    height: 100%;
}

.table-card-content {
    display: flex;
    width: 100%;
    min-width: 0;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    line-height: 1.2;
}

.table-card-label {
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.06em;
    opacity: 0.82;
}

.table-card-number {
    margin: 4px 0 3px;
    font-size: 24px;
    line-height: 1;
}

.table-card-status {
    max-width: 100%;
    overflow: hidden;
    font-size: 11px;
    font-weight: 700;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.table-card-detail {
    max-width: 100%;
    margin-top: 4px;
    overflow: hidden;
    font-size: 11px;
    opacity: 0.82;
    text-overflow: ellipsis;
    white-space: nowrap;
}

@media (max-width: 600px) {
    .table-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
