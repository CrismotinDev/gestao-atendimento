<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

defineOptions({ layout: { breadcrumbs: [{ title: 'Auxiliar de Salão', href: '/auxiliar-salao' }] } });

type TableStatus = 'livre' | 'reservada' | 'ocupada' | 'aguardando-limpeza' | 'em-limpeza' | 'limpeza-concluida';
type SalonTable = {
    id: number;
    table_number: number;
    capacity: number;
    status: TableStatus;
    customer_left_at: string | null;
    cleaning_started_at: string | null;
    cleaned_at: string | null;
    cleaned_by: { id: number; name: string } | null;
    cleaning_started_by: { id: number; name: string } | null;
    cleaning_duration_seconds: number | null;
};

const props = defineProps<{ tables: SalonTable[] }>();
const filter = ref<'Todas' | 'Ocupadas' | 'Aguardando' | 'Em limpeza'>('Ocupadas');
const selectedTable = ref<SalonTable | null>(null);
const releaseDialog = ref(false);
const clientsLeft = ref(false);
const commandChecked = ref(false);

const filteredTables = computed(() => props.tables.filter((table) => {
    if (filter.value === 'Ocupadas') return table.status === 'ocupada';
    if (filter.value === 'Aguardando') return table.status === 'aguardando-limpeza';
    if (filter.value === 'Em limpeza') return table.status === 'em-limpeza' || table.status === 'limpeza-concluida';
    return true;
}));

function statusLabel(status: TableStatus) {
    return {
        livre: 'Livre',
        reservada: 'Reservada',
        ocupada: 'Ocupada',
        'aguardando-limpeza': 'Aguardando limpeza',
        'em-limpeza': 'Em limpeza',
        'limpeza-concluida': 'Limpeza concluída',
    }[status];
}

function time(value: string | null) {
    return value ? value.slice(11, 16) : '--:--';
}

function duration(seconds: number | null) {
    if (seconds === null) return 'Em andamento';
    const minutes = Math.floor(seconds / 60);
    const remaining = seconds % 60;
    return minutes ? String(minutes) + ' min ' + String(remaining).padStart(2, '0') + ' s' : String(remaining) + ' s';
}

function closeTable() {
    selectedTable.value = null;
    clientsLeft.value = false;
}

function startCleaning() {
    if (!selectedTable.value) return;
    router.post(
        '/auxiliar-salao/mesas/' + selectedTable.value.id + '/iniciar-limpeza',
        selectedTable.value.status === 'ocupada' ? { clients_left: true } : {},
        { preserveScroll: true, onSuccess: closeTable },
    );
}

function finishCleaning() {
    if (!selectedTable.value) return;
    router.post('/auxiliar-salao/mesas/' + selectedTable.value.id + '/confirmar-limpeza', {}, {
        preserveScroll: true,
        onSuccess: closeTable,
    });
}

function releaseTable() {
    if (!selectedTable.value || !commandChecked.value) return;
    router.post('/auxiliar-salao/mesas/' + selectedTable.value.id + '/liberar', { command_checked: true }, {
        preserveScroll: true,
        onSuccess: () => {
            releaseDialog.value = false;
            commandChecked.value = false;
            closeTable();
        },
    });
}

let refreshTimer: number | undefined;
let refreshInFlight = false;
let pageActive = false;

function refreshTables() {
    if (!pageActive || refreshInFlight) return;

    refreshInFlight = true;
    router.reload({
        only: ['tables'],
        onFinish: () => {
            refreshInFlight = false;
            if (pageActive) refreshTimer = window.setTimeout(refreshTables, 10000);
        },
    });
}

onMounted(() => {
    pageActive = true;
    refreshTimer = window.setTimeout(refreshTables, 10000);
});
onBeforeUnmount(() => {
    pageActive = false;
    if (refreshTimer) window.clearTimeout(refreshTimer);
});
</script>

<template>
    <Head title="Auxiliar de Salão" />
    <v-main class="salon-page">
        <v-container class="salon-container py-4 px-3 px-sm-6">
            <div class="salon-header">
                <div>
                    <div class="text-h5 font-weight-bold">Auxiliar de Salão</div>
                    <div class="text-body-2 text-medium-emphasis">Controle de saída e limpeza das mesas</div>
                </div>
                <v-chip color="warning" variant="tonal">{{ filteredTables.length }} mesas</v-chip>
            </div>

            <v-btn-toggle v-model="filter" class="salon-filters" color="primary" mandatory divided>
                <v-btn value="Ocupadas">Ocupadas</v-btn>
                <v-btn value="Aguardando">Aguardando limpeza</v-btn>
                <v-btn value="Em limpeza">Em limpeza</v-btn>
                <v-btn value="Todas">Todas</v-btn>
            </v-btn-toggle>

            <div class="salon-table-grid">
                <button v-for="table in filteredTables" :key="table.id" type="button"
                    class="salon-table" :class="'salon-table-' + table.status"
                    @click="selectedTable = table">
                    <span class="table-label">MESA</span>
                    <strong>{{ String(table.table_number).padStart(2, '0') }}</strong>
                    <span class="table-status">{{ statusLabel(table.status) }}</span>
                </button>
                <div v-if="filteredTables.length === 0" class="empty-state">Nenhuma mesa neste filtro.</div>
            </div>
        </v-container>
    </v-main>

    <v-dialog :model-value="Boolean(selectedTable)" max-width="440"
        @update:model-value="(open) => !open && closeTable()">
        <v-card v-if="selectedTable">
            <v-card-title class="d-flex justify-space-between align-center">
                Mesa {{ String(selectedTable.table_number).padStart(2, '0') }}
                <v-chip :color="selectedTable.status === 'ocupada' ? 'error' : 'warning'" variant="tonal">
                    {{ statusLabel(selectedTable.status) }}
                </v-chip>
            </v-card-title>
            <v-card-text>
                <div class="text-body-2 text-medium-emphasis mb-4">
                    Controle operacional independente da comanda e do SisFood.
                </div>

                <div v-if="selectedTable.status === 'ocupada'" class="action-stack">
                    <v-checkbox v-model="clientsLeft" label="Confirmo que os clientes já saíram" hide-details />
                    <v-btn block size="large" color="warning" prepend-icon="mdi-broom"
                        :disabled="!clientsLeft" @click="startCleaning">
                        Iniciar limpeza
                    </v-btn>
                </div>

                <div v-else-if="selectedTable.status === 'aguardando-limpeza'" class="action-stack">
                    <div class="event-note">A mesa aguarda um auxiliar assumir a limpeza.</div>
                    <v-btn block size="large" color="warning" prepend-icon="mdi-broom" @click="startCleaning">
                        Assumir limpeza
                    </v-btn>
                </div>

                <div v-else-if="selectedTable.status === 'em-limpeza'" class="action-stack">
                    <div class="event-note">
                        Em limpeza desde {{ time(selectedTable.cleaning_started_at) }}.
                        <br />Responsável: {{ selectedTable.cleaning_started_by?.name ?? 'não informado' }}
                    </div>
                    <v-btn block size="large" color="success" prepend-icon="mdi-check-circle-outline" @click="finishCleaning">
                        Confirmar mesa limpa
                    </v-btn>
                </div>

                <div v-else-if="selectedTable.status === 'limpeza-concluida'" class="action-stack">
                    <div class="cleaned-note">
                        Mesa fisicamente limpa às {{ time(selectedTable.cleaned_at) }}.
                        <br />Duração: {{ duration(selectedTable.cleaning_duration_seconds) }}
                        <span v-if="selectedTable.cleaned_by"><br />Por {{ selectedTable.cleaned_by.name }}</span>
                    </div>
                    <v-btn block size="large" color="primary" prepend-icon="mdi-table-chair" @click="releaseDialog = true">
                        Liberar mesa
                    </v-btn>
                </div>
            </v-card-text>
            <v-card-actions><v-spacer /><v-btn variant="text" @click="closeTable">Fechar</v-btn></v-card-actions>
        </v-card>
    </v-dialog>

    <v-dialog v-model="releaseDialog" max-width="440">
        <v-card>
            <v-card-title>Conferir liberação</v-card-title>
            <v-card-text>
                A limpeza física não confirma o fechamento da comanda.
                <v-checkbox v-model="commandChecked" class="mt-3"
                    label="Comanda anterior conferida manualmente" hide-details />
            </v-card-text>
            <v-card-actions>
                <v-spacer /><v-btn variant="text" @click="releaseDialog = false">Cancelar</v-btn>
                <v-btn color="primary" :disabled="!commandChecked" @click="releaseTable">Liberar mesa</v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>

<style scoped>
.salon-page { min-height: calc(100dvh - 48px); background: #0e1729; }
.salon-container { width: min(100%, 760px); margin: 0 auto; }
.salon-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
.salon-filters { display: flex; width: 100%; height: auto; margin-bottom: 16px; }
.salon-filters :deep(.v-btn) { flex: 1 1 0; min-height: 52px; white-space: normal; }
.salon-table-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
.salon-table { display: flex; min-height: 116px; flex-direction: column; align-items: center; justify-content: center; border: 1px solid; border-radius: 18px; color: inherit; cursor: pointer; }
.salon-table:active { transform: scale(.97); }
.table-label { font-size: 11px; font-weight: 600; letter-spacing: .08em; }
.salon-table strong { margin: 3px 0; font-size: 34px; line-height: 1; }
.table-status { font-size: 11px; font-weight: 600; text-align: center; }
.salon-table-ocupada { border-color: #ff8f8f; background: #4b2329; color: #ffb1b1; }
.salon-table-aguardando-limpeza { border-color: #ffbd62; background: #4a3820; color: #ffd18b; }
.salon-table-em-limpeza { border-color: #9dbdff; background: #263b60; color: #c5d8ff; }
.salon-table-limpeza-concluida { border-color: #75d8a3; background: #214936; color: #a7efc5; }
.empty-state { grid-column: 1 / -1; padding: 48px 16px; text-align: center; color: rgb(var(--v-theme-on-surface), .65); }
.action-stack { display: grid; gap: 12px; }
.event-note, .cleaned-note { border-radius: 12px; background: rgb(var(--v-theme-on-surface), .06); padding: 12px; color: rgb(var(--v-theme-on-surface), .78); font-size: 13px; }
.cleaned-note { color: rgb(var(--v-theme-success)); }
@media (max-width: 560px) { .salon-table-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } .salon-table { min-height: 106px; } .salon-table strong { font-size: 30px; } }
</style>
