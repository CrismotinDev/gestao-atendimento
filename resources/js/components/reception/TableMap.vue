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
        <v-card-text class="px-2 py-1">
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
        <v-row v-if="filteredTables.length" dense class="px-4 pb-4">
            <v-col v-for="table in filteredTables" :key="table.id" cols="auto" class="px-1">
                <v-btn width="104" height="64" rounded="lg" :aria-label="`Abrir detalhes da mesa ${table.id}`" :color="visualStatus(table.status) === 'livre' ? 'success' : visualStatus(table.status) === 'reservada' ? 'info' : visualStatus(table.status) === 'aguardando-atendimento' ? 'warning' : 'error'" variant="tonal" class="text-none" @click="emit('select', table)">
                    <span class="d-flex flex-column align-center">
                        <strong class="text-body-2">{{ String(table.id).padStart(2, '0') }}</strong>
                        <span class="text-caption">{{ statusLabel(table.status) }}</span>
                    </span>
                </v-btn>
            </v-col>
        </v-row>
        <v-empty-state v-else title="Nenhuma mesa encontrada" class="py-8" />
    </v-card>
</template>
