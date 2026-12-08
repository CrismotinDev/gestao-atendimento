<script setup lang="ts">
import { computed } from 'vue';
import type { Reservation } from '@/data/reception';

const props = defineProps<{
    reservations: Reservation[];
    search: string;
    status: string;
    confirmed?: boolean;
}>();
const emit = defineEmits<{
    'update:search': [value: string];
    'update:status': [value: string];
    new: [];
    queue: [];
    arrive: [reservation: Reservation];
    edit: [reservation: Reservation];
    remove: [reservation: Reservation];
}>();

const totalPeople = computed(() =>
    props.reservations.reduce((total, reservation) => total + reservation.people, 0),
);
const reservationSections = computed(() => [
    {
        label: 'Aguardando chegada',
        reservations: props.reservations.filter(
            (reservation) => reservation.status !== 'Chegou',
        ),
    },
    {
        label: 'Chegada confirmada',
        reservations: props.reservations.filter(
            (reservation) => reservation.status === 'Chegou',
        ),
    },
]);
</script>

<template>
    <v-card class="reception-card reservation-list-card">
        <div class="card-heading d-flex align-center justify-space-between">
            <div>
                <div class="text-subtitle-1 font-weight-bold">
                    {{ confirmed ? 'Chegadas confirmadas' : 'Reservas do dia' }}
                </div>
                <div class="text-caption text-medium-emphasis mt-2">
                    {{ reservations.length }} reservas · {{ totalPeople }} pessoas previstas
                </div>
            </div>
            <div v-if="!confirmed" class="reservation-create-actions">
            <v-btn
                v-if="!confirmed"
                icon="mdi-plus"
                title="Nova reserva"
                size="small"
                color="primary"
                variant="tonal"
                aria-label="Nova reserva"
                @click="emit('new')"
            />
            <v-btn
                icon="mdi-account-clock-outline"
                title="Adicionar à fila"
                size="small"
                color="warning"
                variant="tonal"
                aria-label="Adicionar à fila"
                @click="emit('queue')"
            />
            </div>
        </div>
        <div v-if="!confirmed" class="reservation-filters d-flex ga-2 px-4 pb-3">
            <v-text-field
                :model-value="search"
                @update:model-value="emit('update:search', $event)"
                label="Buscar por nome ou telefone"
                prepend-inner-icon="mdi-magnify"
                variant="outlined"
                density="compact"
                hide-details
            />
            <v-select
                :model-value="status"
                @update:model-value="emit('update:status', $event)"
                :items="[
                    { title: 'Todas', value: 'Todas' },
                    { title: 'Aguardando', value: 'Aguardando' },
                    { title: 'Confirmada', value: 'Chegou' },
                ]"
                label="Situação"
                variant="outlined"
                density="compact"
                hide-details
            />
        </div>
        <div v-for="section in reservationSections" :key="section.label">
            <div
                v-if="section.reservations.length"
                class="reservation-section-title"
            >
                {{ section.label }}
                <span>{{ section.reservations.length }}</span>
            </div>
            <v-list v-if="section.reservations.length" class="reservation-list pa-0" lines="two">
            <v-list-item
                v-for="reservation in section.reservations"
                :key="reservation.id"
                class="reservation-item reservation-card px-3 py-3"
                :class="{ 'reservation-confirmed': reservation.status === 'Chegou' }"
            >
                <div class="reservation-card-content">
                    <div class="reservation-table-badge">
                        <span>MESA</span>
                        <strong>{{ reservation.tableId ? String(reservation.tableId).padStart(2, '0') : '--' }}</strong>
                    </div>
                    <div class="reservation-details">
                        <div class="reservation-heading">
                            <div class="reservation-name">{{ reservation.name }}</div>
                            <span class="reservation-time">
                                <v-icon icon="mdi-clock-outline" size="13" />
                                {{ reservation.time }}
                            </span>
                        </div>
                        <div class="reservation-people">
                            <v-icon icon="mdi-account-multiple-outline" size="16" />
                            {{ reservation.people }} pessoas
                        </div>
                        <div class="reservation-status">
                            {{ reservation.status === 'Chegou' ? 'Chegada confirmada' : 'Aguardando chegada' }}
                        </div>
                    </div>
                    <div class="reservation-side">
                        <div class="reservation-actions d-flex align-center ga-1">
                            <v-btn icon="mdi-pencil-outline" size="x-small" variant="text" color="primary" aria-label="Editar reserva" @click.stop="emit('edit', reservation)" />
                            <v-btn icon="mdi-trash-can-outline" size="x-small" variant="text" color="error" aria-label="Remover reserva" @click.stop="emit('remove', reservation)" />
                        </div>
                        <v-btn v-if="reservation.status !== 'Chegou'" size="small" variant="flat" color="primary" class="arrival-button" @click.stop="emit('arrive', reservation)">Confirmar chegada</v-btn>
                    </div>
                </div>
            </v-list-item>
            </v-list>
        </div>
    </v-card>
</template>

<style scoped>
.reception-card {
    border: 1px solid rgb(var(--v-theme-on-surface), 0.08);
    border-radius: 16px !important;
    display: flex;
    min-height: 0;
    flex-direction: column;
}
.reservation-list-card {
    flex: 0 0 auto;
}
.card-heading {
    align-items: flex-start !important;
    padding: 10px 16px 8px;
}
.reservation-create-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}
.reservation-filters > :deep(.v-input) {
    min-width: 0;
    flex: 1 1 0;
}
.reservation-filters :deep(.v-field) {
    border-radius: 12px;
}
.reservation-filters > :deep(.v-select) {
    flex: 0 0 205px;
}
.reservation-list {
    min-height: 0;
    overflow: visible;
}
.reservation-section-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px 3px;
    color: rgb(var(--v-theme-on-surface), 0.65);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}
.reservation-section-title span {
    border-radius: 999px;
    background: rgb(var(--v-theme-on-surface), 0.08);
    padding: 2px 7px;
    font-size: 10px;
}
.reservation-item {
    border-top: 1px solid rgb(var(--v-theme-on-surface), 0.07);
    min-height: 82px;
    background: rgb(var(--v-theme-on-surface), 0.03);
    border-radius: 14px;
    margin: 6px 10px 0;
    border: 1px solid rgb(var(--v-theme-on-surface), 0.08);
    padding-block: 8px !important;
}
.reservation-item:hover {
    background: rgb(var(--v-theme-on-surface), 0.06);
}
.reservation-confirmed {
    background: rgb(var(--v-theme-success), 0.08);
    border-color: rgb(var(--v-theme-success), 0.25);
}
.reservation-confirmed .reservation-table-badge {
    background: rgb(var(--v-theme-success), 0.18);
    color: rgb(var(--v-theme-success));
}
.reservation-confirmed .reservation-status {
    color: rgb(var(--v-theme-success));
}
.reservation-card-content {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
}
.reservation-table-badge {
    display: flex;
    flex: 0 0 58px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 50px;
    border-radius: 10px;
    background: rgb(var(--v-theme-primary), 0.2);
    color: rgb(var(--v-theme-primary));
}
.reservation-table-badge span {
    font-size: 10px;
    letter-spacing: 0.08em;
}
.reservation-table-badge strong {
    font-size: 20px;
    line-height: 1.1;
}
.reservation-details {
    min-width: 0;
    flex: 1;
}
.reservation-time {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    color: rgb(var(--v-theme-on-surface), 0.6);
    font-size: 11px;
    white-space: nowrap;
}
.reservation-heading {
    display: flex;
    align-items: center;
    gap: 8px;
}
.reservation-name {
    margin-top: 1px;
    overflow: hidden;
    font-size: 15px;
    font-weight: 700;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.reservation-people {
    display: flex;
    align-items: center;
    gap: 4px;
    margin-top: 2px;
    font-size: 12px;
}
.reservation-status {
    margin-top: 2px;
    color: rgb(var(--v-theme-primary));
    font-size: 11px;
}
.reservation-side {
    display: flex;
    min-width: 132px;
    flex-direction: column;
    align-items: flex-end;
    gap: 4px;
}
.reservation-actions {
    gap: 0 !important;
}
.reservation-actions :deep(.v-btn) {
    width: 28px;
    height: 28px;
}
.arrival-button {
    min-width: 0;
    padding-inline: 10px !important;
    font-size: 11px;
    font-weight: 700;
}
@media (max-width: 600px) {
    .reservation-filters {
        flex-direction: column;
    }

    .reservation-filters > :deep(.v-select) {
        flex-basis: auto;
    }

    .reservation-card-content {
        gap: 8px;
    }

    .reservation-table-badge {
        flex-basis: 58px;
    }

    .reservation-side {
        min-width: 96px;
    }
}
</style>
