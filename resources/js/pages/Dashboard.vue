<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Visão geral', href: dashboard() }],
    },
});

const metrics = [
    {
        label: 'Reservas de hoje',
        value: '0',
        detail: '4 aguardando confirmação',
        icon: 'mdi-calendar-check-outline',
        color: 'primary',
    },
    {
        label: 'Mesas ocupadas',
        value: '0 / 0',
        detail: '39% da capacidade',
        icon: 'mdi-table-chair',
        color: 'success',
    },
    {
        label: 'Fila de espera',
        value: '0',
        detail: 'Tempo médio: 18 min',
        icon: 'mdi-account-clock-outline',
        color: 'warning',
    },
    {
        label: 'Chamados ativos',
        value: '0',
        detail: 'Atenção da equipe',
        icon: 'mdi-bell-ring-outline',
        color: 'error',
    },
];

const reservations = [
    {
        time: '11:30',
        name: 'Família Oliveira',
        people: '6 pessoas',
        status: 'Confirmada',
        color: 'success',
    },
    {
        time: '12:00',
        name: 'Mariana Costa',
        people: '2 pessoas',
        status: 'Aguardando',
        color: 'warning',
    },
    {
        time: '12:30',
        name: 'Grupo São Bento',
        people: '10 pessoas',
        status: 'Confirmada',
        color: 'success',
    },
    {
        time: '13:00',
        name: 'Rafael Mendes',
        people: '4 pessoas',
        status: 'Chegou',
        color: 'primary',
    },
];

const queue = [
    { name: 'Camila Ferreira', people: '2 pessoas', elapsed: '08 min' },
    { name: 'João Almeida', people: '4 pessoas', elapsed: '14 min' },
    { name: 'Patrícia Ramos', people: '3 pessoas', elapsed: '22 min' },
];

reservations.length = 0;
queue.length = 0;
</script>

<template>
    <Head title="Visão geral" />

    <v-main class="cantinho-page">
        <v-container fluid class="pa-4 pa-md-8">
            <div
                class="d-flex align-center justify-space-between ga-4 mb-7 flex-wrap"
            >
                <div>
                    <p class="text-overline font-weight-bold mb-1 text-primary">
                        Domingo, 07 de dezembro
                    </p>
                    <h1 class="text-h4 text-md-h3 font-weight-bold text-white">
                        Bom dia, equipe!
                    </h1>
                    <p class="text-body-1 text-medium-emphasis mt-2">
                        Acompanhe a operação do Cantinho da Costela em tempo
                        real.
                    </p>
                </div>
                <v-btn color="primary" prepend-icon="mdi-plus" size="large"
                    >Nova reserva</v-btn
                >
            </div>

            <v-row>
                <v-col
                    v-for="metric in metrics"
                    :key="metric.label"
                    cols="12"
                    sm="6"
                    lg="3"
                >
                    <v-card class="metric-card pa-5 h-100">
                        <div class="d-flex align-start justify-space-between">
                            <div>
                                <p class="text-body-2 text-medium-emphasis">
                                    {{ metric.label }}
                                </p>
                                <p
                                    class="text-h4 font-weight-bold mt-2 text-white"
                                >
                                    {{ metric.value }}
                                </p>
                            </div>
                            <v-avatar
                                :color="metric.color"
                                variant="tonal"
                                size="44"
                            >
                                <v-icon :icon="metric.icon" />
                            </v-avatar>
                        </div>
                        <p class="text-caption text-medium-emphasis mt-4">
                            {{
                                metric.value === '0' || metric.value === '0 / 0'
                                    ? 'Nenhum dado cadastrado'
                                    : metric.detail
                            }}
                        </p>
                    </v-card>
                </v-col>
            </v-row>

            <v-row class="mt-1">
                <v-col cols="12" lg="7">
                    <v-card class="pa-5 pa-md-6 h-100">
                        <div
                            class="d-flex align-center justify-space-between mb-5"
                        >
                            <div>
                                <h2 class="text-h6 font-weight-bold">
                                    Próximas reservas
                                </h2>
                                <p
                                    class="text-body-2 text-medium-emphasis mt-1"
                                >
                                    A agenda de hoje
                                </p>
                            </div>
                            <v-btn
                                variant="text"
                                color="primary"
                                append-icon="mdi-arrow-right"
                                >Ver todas</v-btn
                            >
                        </div>
                        <v-list lines="two" class="pa-0">
                            <v-list-item
                                v-for="reservation in reservations"
                                :key="reservation.time + reservation.name"
                                class="reservation-item px-0"
                            >
                                <template #prepend>
                                    <div
                                        class="reservation-time font-weight-bold mr-4 text-primary"
                                    >
                                        {{ reservation.time }}
                                    </div>
                                </template>
                                <v-list-item-title class="font-weight-medium">{{
                                    reservation.name
                                }}</v-list-item-title>
                                <v-list-item-subtitle>{{
                                    reservation.people
                                }}</v-list-item-subtitle>
                                <template #append>
                                    <v-chip
                                        :color="reservation.color"
                                        size="small"
                                        variant="tonal"
                                        >{{ reservation.status }}</v-chip
                                    >
                                </template>
                            </v-list-item>
                        </v-list>
                    </v-card>
                </v-col>

                <v-col cols="12" lg="5">
                    <v-card class="pa-5 pa-md-6 h-100">
                        <div
                            class="d-flex align-center justify-space-between mb-5"
                        >
                            <div>
                                <h2 class="text-h6 font-weight-bold">
                                    Fila de espera
                                </h2>
                                <p
                                    class="text-body-2 text-medium-emphasis mt-1"
                                >
                                    Clientes aguardando mesa
                                </p>
                            </div>
                            <v-avatar color="warning" variant="tonal" size="40"
                                ><v-icon icon="mdi-account-group-outline"
                            /></v-avatar>
                        </div>
                        <v-list lines="two" class="pa-0">
                            <v-list-item
                                v-for="(guest, index) in queue"
                                :key="guest.name"
                                class="px-0"
                            >
                                <template #prepend
                                    ><v-avatar
                                        color="surface-variant"
                                        class="font-weight-bold text-primary"
                                        size="36"
                                        >{{ index + 1 }}</v-avatar
                                    ></template
                                >
                                <v-list-item-title class="font-weight-medium">{{
                                    guest.name
                                }}</v-list-item-title>
                                <v-list-item-subtitle>{{
                                    guest.people
                                }}</v-list-item-subtitle>
                                <template #append
                                    ><span
                                        class="text-caption text-medium-emphasis"
                                        >{{ guest.elapsed }}</span
                                    ></template
                                >
                            </v-list-item>
                        </v-list>
                        <v-btn
                            block
                            variant="tonal"
                            color="primary"
                            class="mt-3"
                            prepend-icon="mdi-account-plus-outline"
                            >Adicionar à fila</v-btn
                        >
                    </v-card>
                </v-col>
            </v-row>

            <v-card class="pa-5 pa-md-6 mt-5">
                <div
                    class="d-flex align-center justify-space-between ga-3 mb-5 flex-wrap"
                >
                    <div>
                        <h2 class="text-h6 font-weight-bold">Mapa de mesas</h2>
                        <p class="text-body-2 text-medium-emphasis mt-1">
                            Status de ocupação do salão
                        </p>
                    </div>
                    <div class="d-flex ga-4 text-caption text-medium-emphasis">
                        <span><i class="status-dot available" /> Livre</span>
                        <span><i class="status-dot occupied" /> Ocupada</span>
                        <span><i class="status-dot reserved" /> Reservada</span>
                    </div>
                </div>
                <div class="table-grid">
                    <div
                        v-for="table in 0"
                        :key="table"
                        class="floor-table"
                        :class="{
                            occupied: [2, 5, 7, 11, 14, 16, 18].includes(table),
                            reserved: [3, 9, 12].includes(table),
                        }"
                    >
                        <v-icon icon="mdi-table-chair" size="24" />
                        <span>{{ table }}</span>
                    </div>
                </div>
            </v-card>
        </v-container>
    </v-main>
</template>

<style scoped>
.cantinho-page {
    background: #0e1729;
    min-height: calc(100vh - 48px);
}
.metric-card {
    border: 1px solid #3b485c;
}
.reservation-item {
    border-bottom: 1px solid #3b485c;
}
.reservation-item:last-child {
    border-bottom: 0;
}
.reservation-time {
    min-width: 48px;
}
.table-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(74px, 1fr));
    gap: 12px;
}
.floor-table {
    aspect-ratio: 1.2;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
    border: 1px solid #75d29c;
    border-radius: 12px;
    color: #75d29c;
    background: rgb(var(--v-theme-success), 0.12);
    font-weight: 700;
}
.floor-table.occupied {
    border-color: #f38176;
    color: #f38176;
    background: rgb(var(--v-theme-error), 0.12);
}
.floor-table.reserved {
    border-color: #ffb15c;
    color: #ffb15c;
    background: rgb(var(--v-theme-warning), 0.12);
}
.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
    margin-right: 4px;
    background: #75d29c;
}
.status-dot.occupied {
    background: #f38176;
}
.status-dot.reserved {
    background: #ffb15c;
}
@media (max-width: 600px) {
    .table-grid {
        grid-template-columns: repeat(3, 1fr);
    }
    .reservation-item :deep(.v-list-item__append) {
        padding-left: 8px;
    }
}
</style>
