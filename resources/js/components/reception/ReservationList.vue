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
const statusCounts = computed(() => ({
    Todas: props.reservations.length,
    Aguardando: props.reservations.filter((item) => item.status !== 'Chegou').length,
    Chegou: props.reservations.filter((item) => item.status === 'Chegou').length,
}));
function statusCount(value: string) {
    return statusCounts.value[value as keyof typeof statusCounts.value] ?? 0;
}
</script>

<template>
    <v-card class="reservation-dashboard" rounded="lg">
        <v-card-text class="d-flex align-center justify-space-between px-2 py-1">
            <div>
                <div class="text-subtitle-2 font-weight-bold">{{ confirmed ? 'Chegadas confirmadas' : 'Reservas do dia' }}</div>
                <div class="text-caption text-medium-emphasis">{{ reservations.length }} reservas · {{ totalPeople }} pessoas previstas</div>
            </div>
            <div v-if="!confirmed" class="d-flex ga-1">
                <v-tooltip text="Nova reserva" location="top">
                    <template #activator="{ props: tooltipProps }">
                         <v-btn v-bind="tooltipProps" size="small" color="warning" variant="flat" class="text-none" @click="emit('new')">+ Nova reserva</v-btn>
                    </template>
                </v-tooltip>
                <v-tooltip text="Adicionar à fila de espera" location="top">
                    <template #activator="{ props: tooltipProps }">
                        <v-btn v-bind="tooltipProps" icon="mdi-account-clock-outline" size="28" density="compact" color="warning" variant="tonal" aria-label="Adicionar à fila" @click="emit('queue')" />
                    </template>
                </v-tooltip>
            </div>
        </v-card-text>
        <v-row v-if="false" dense class="px-3 pb-1">
            <v-col cols="12" sm="7">
                <v-text-field :model-value="search" label="Buscar" prepend-inner-icon="mdi-magnify" variant="outlined" density="compact" rounded="lg" hide-details @update:model-value="emit('update:search', $event)" />
            </v-col>
            <v-col cols="12" sm="5">
                <v-select :model-value="status" :items="[{ title: 'Todas', value: 'Todas' }, { title: 'Aguardando', value: 'Aguardando' }, { title: 'Confirmada', value: 'Chegou' }]" label="Situação" variant="outlined" density="compact" rounded="lg" hide-details @update:model-value="emit('update:status', $event)" />
            </v-col>
        </v-row>
        <div v-if="!confirmed" class="reservation-filters px-3 pb-2">
            <v-text-field :model-value="search" placeholder="Buscar nome ou mesa..." prepend-inner-icon="mdi-magnify" variant="outlined" density="compact" rounded="lg" hide-details @update:model-value="emit('update:search', $event)" />
            <div class="d-flex flex-wrap ga-2 mt-2">
                <v-chip v-for="item in [{ title: 'Todas', value: 'Todas' }, { title: 'Aguardando', value: 'Aguardando' }, { title: 'Confirmadas', value: 'Chegou' }]" :key="item.value" size="x-small" :color="status === item.value ? 'info' : undefined" :variant="status === item.value ? 'flat' : 'tonal'" @click="emit('update:status', item.value)">{{ item.title }} {{ statusCount(item.value) }}</v-chip>
            </div>
        </div>
        <template v-for="section in reservationSections" :key="section.label">
            <v-list v-if="section.reservations.length" class="pa-0">
                <v-card
                    v-for="reservation in section.reservations"
                    :key="reservation.id"
                    class="reservation-card mx-2 mb-2 pa-2"
                    rounded="lg"
                    min-height="88"
                    border
                    variant="tonal"
                    :color="reservation.status === 'Chegou' ? 'success' : undefined"
                >
                    <v-row dense no-gutters align="center" class="reservation-card-content">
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
                            </div>
                            <div class="text-body-2 text-high-emphasis d-flex align-center ga-2">
                                <span><v-icon icon="mdi-clock-outline" size="15" class="mr-1" />{{ reservation.time }}</span>
                                <span><v-icon icon="mdi-account-multiple-outline" size="15" class="mr-1" />{{ reservation.people }} pessoas</span>
                            </div>
                            <div class="text-caption text-warning">{{ reservation.status === 'Chegou' ? 'Chegada confirmada' : 'Aguardando chegada' }}</div>
                        </v-col>
                        <v-col cols="auto" class="d-flex align-center ga-1 ml-2">
                            <v-btn
                                v-if="reservation.status !== 'Chegou'"
                                variant="outlined"
                                color="info"
                                size="small"
                                class="reservation-confirm text-none"
                                @click.stop="emit('arrive', reservation)"
                            >
                                <v-icon icon="mdi-check-circle-outline" size="14" class="mr-1" />Confirmar
                            </v-btn>
                            <v-menu location="bottom end">
                                <template #activator="{ props: menuProps }">
                                    <v-btn v-bind="menuProps" icon="mdi-dots-vertical" size="x-small" variant="text" aria-label="Ações da reserva" />
                                </template>
                                <v-list density="compact">
                                    <v-list-item prepend-icon="mdi-pencil-outline" title="Editar" @click="emit('edit', reservation)" />
                                    <v-list-item prepend-icon="mdi-trash-can-outline" title="Remover" @click="emit('remove', reservation)" />
                                </v-list>
                            </v-menu>
                        </v-col>
                    </v-row>
                </v-card>
            </v-list>
        </template>
    </v-card>
</template>

<style scoped>
.reservation-card {
    border-color: rgba(var(--v-theme-on-surface), 0.16) !important;
}

.reservation-card-content {
    min-height: 66px;
}

.reservation-confirm {
    font-weight: 700;
    letter-spacing: 0;
}

@media (max-width: 600px) {
    .reservation-card-content {
        align-items: flex-start !important;
    }

    .reservation-confirm {
        min-width: 0;
        padding-inline: 8px !important;
    }
}
</style>
