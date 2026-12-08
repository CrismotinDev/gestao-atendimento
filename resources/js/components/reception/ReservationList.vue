<script setup lang="ts">
import { computed } from 'vue';
import type { Reservation } from '@/data/reception';

const props = defineProps<{ reservations: Reservation[]; search: string; status: string; confirmed?: boolean }>();
const emit = defineEmits<{
    'update:search': [value: string];
    'update:status': [value: string];
    new: [];
    queue: [];
    arrive: [reservation: Reservation];
    edit: [reservation: Reservation];
    remove: [reservation: Reservation];
}>();

const totalPeople = computed(() => props.reservations.reduce((total, reservation) => total + reservation.people, 0));
const reservationSections = computed(() => [
    { label: 'Aguardando chegada', reservations: props.reservations.filter((reservation) => reservation.status !== 'Chegou') },
    { label: 'Chegada confirmada', reservations: props.reservations.filter((reservation) => reservation.status === 'Chegou') },
]);
</script>

<template>
    <v-card rounded="lg">
        <v-card-text class="d-flex align-center justify-space-between px-2 py-1">
            <div>
                <div class="text-subtitle-2 font-weight-bold">{{ confirmed ? 'Chegadas confirmadas' : 'Reservas do dia' }}</div>
                <div class="text-caption text-medium-emphasis">{{ reservations.length }} reservas · {{ totalPeople }} pessoas previstas</div>
            </div>
            <div v-if="!confirmed" class="d-flex ga-1">
                <v-tooltip text="Nova reserva" location="top">
                    <template #activator="{ props: tooltipProps }">
                        <v-btn v-bind="tooltipProps" icon="mdi-plus" size="28" density="compact" color="primary" variant="tonal" aria-label="Nova reserva" @click="emit('new')" />
                    </template>
                </v-tooltip>
                <v-tooltip text="Adicionar à fila de espera" location="top">
                    <template #activator="{ props: tooltipProps }">
                        <v-btn v-bind="tooltipProps" icon="mdi-account-clock-outline" size="28" density="compact" color="warning" variant="tonal" aria-label="Adicionar à fila" @click="emit('queue')" />
                    </template>
                </v-tooltip>
            </div>
        </v-card-text>
        <v-row v-if="!confirmed" dense class="px-3 pb-1">
            <v-col cols="12" sm="7">
                <v-text-field :model-value="search" label="Buscar" prepend-inner-icon="mdi-magnify" variant="outlined" density="compact" rounded="lg" hide-details @update:model-value="emit('update:search', $event)" />
            </v-col>
            <v-col cols="12" sm="5">
                <v-select :model-value="status" :items="[{ title: 'Todas', value: 'Todas' }, { title: 'Aguardando', value: 'Aguardando' }, { title: 'Confirmada', value: 'Chegou' }]" label="Situação" variant="outlined" density="compact" rounded="lg" hide-details @update:model-value="emit('update:status', $event)" />
            </v-col>
        </v-row>
        <template v-for="section in reservationSections" :key="section.label">
            <v-list v-if="section.reservations.length" class="pa-0">
                <v-card
                    v-for="reservation in section.reservations"
                    :key="reservation.id"
                    class="mx-2 mb-2 pa-2"
                    rounded="lg"
                    min-height="88"
                    border
                    variant="tonal"
                    :color="reservation.status === 'Chegou' ? 'success' : undefined"
                >
                    <v-row dense no-gutters align="center" class="h-100 flex-nowrap">
                        <v-col cols="auto" class="mr-3">
                            <v-avatar :color="reservation.status === 'Chegou' ? 'success' : 'primary'" variant="tonal" rounded="lg" size="54">
                                <span class="d-flex flex-column align-center">
                                    <span class="text-caption">MESA</span>
                                    <strong class="text-h6">{{ reservation.tableId ? String(reservation.tableId).padStart(2, '0') : '--' }}</strong>
                                </span>
                            </v-avatar>
                        </v-col>
                        <v-col>
                            <div class="text-subtitle-2 text-high-emphasis font-weight-bold text-truncate">
                                {{ reservation.name || 'Cliente' }}
                                <span class="text-caption text-primary ml-2">{{ reservation.time }}</span>
                            </div>
                            <div class="text-body-2 text-high-emphasis"><v-icon icon="mdi-account-group-outline" size="15" class="mr-1" />{{ reservation.people }} pessoas</div>
                            <div class="text-caption text-warning">{{ reservation.status === 'Chegou' ? 'Chegada confirmada' : 'Aguardando chegada' }}</div>
                        </v-col>
                        <v-col cols="auto" class="d-flex flex-column align-end ga-1">
                            <div class="d-flex ga-0">
                                <v-btn icon="mdi-pencil-outline" size="x-small" variant="text" color="primary" aria-label="Editar reserva" @click.stop="emit('edit', reservation)" />
                                <v-btn icon="mdi-trash-can-outline" size="x-small" variant="text" color="error" aria-label="Remover reserva" @click.stop="emit('remove', reservation)" />
                            </div>
                            <v-btn v-if="reservation.status !== 'Chegou'" size="small" color="primary" class="text-none" @click.stop="emit('arrive', reservation)">Confirmar chegada</v-btn>
                        </v-col>
                    </v-row>
                </v-card>
            </v-list>
        </template>
    </v-card>
</template>
