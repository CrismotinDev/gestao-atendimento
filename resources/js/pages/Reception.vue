<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ReceptionIndicators from '@/components/reception/ReceptionIndicators.vue';
import OrderQueue from '@/components/reception/OrderQueue.vue';
import ReservationList from '@/components/reception/ReservationList.vue';
import TableMap from '@/components/reception/TableMap.vue';
import WaitingQueue from '@/components/reception/WaitingQueue.vue';
import type { ReceptionTable, Reservation } from '@/data/reception';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Recepção', href: '/recepcao' }] },
});

const props = defineProps<{
    reservations: Array<{
        id: number;
        reservation_time: string;
        name: string;
        phone: string | null;
        people: number;
        table_id: number | null;
        status: Reservation['status'];
    }>;
    waiting_queue: Array<{
        id: number;
        name: string;
        phone: string | null;
        people: number;
        arrived_at: string;
    }>;
    table_states: Array<{
        table_number: number;
        capacity: number;
        status:
            | 'livre'
            | 'reservada'
            | 'ocupada';
    }>;
    first_service_queue: Array<{
        id: number;
        table_number: number;
        people: number;
        seated_at: string;
        status: string;
    }>;
}>();

const eventDate = new Intl.DateTimeFormat('pt-BR', {
    weekday: 'long',
    day: '2-digit',
    month: 'long',
}).format(new Date());
function normalizeReservations(
    reservationList: typeof props.reservations,
): Reservation[] {
    return reservationList.map((reservation) => ({
        id: reservation.id,
        time: reservation.reservation_time.slice(0, 5),
        name: reservation.name,
        phone: reservation.phone ?? '',
        people: reservation.people,
        tableId: reservation.table_id ?? undefined,
        status: reservation.status,
    }));
}

const reservations = ref<Reservation[]>(normalizeReservations(props.reservations));
function buildTables(reservationList: Reservation[]): ReceptionTable[] {
    const tableStates = new Map(
        props.table_states.map((table) => [table.table_number, table]),
    );
    const reservationsByTable = new Map(
        reservationList
            .filter((reservation) => reservation.tableId !== undefined)
            .map((reservation) => [reservation.tableId as number, reservation]),
    );

    return Array.from({ length: 50 }, (_, index) => {
        const id = index + 1;
        const reservation = reservationsByTable.get(id);
        const arrived = reservation?.status === 'Chegou';
        const storedTable = tableStates.get(id);

        return {
            id,
            capacity: storedTable?.capacity ?? 4,
            status: storedTable?.status ?? (
                arrived
                    ? 'aguardando-atendimento'
                    : reservation
                      ? 'reservada'
                      : 'livre'
            ),
            customer: reservation?.name,
            occupiedSince: arrived ? reservation?.time : undefined,
        };
    });
}

const tables = ref<ReceptionTable[]>(buildTables(reservations.value));

watch(
    () => props.reservations,
    (reservationList) => {
        reservations.value = normalizeReservations(reservationList);
        tables.value = buildTables(reservations.value);
    },
    { deep: true },
);
watch(
    () => props.table_states,
    () => {
        tables.value = buildTables(reservations.value);
    },
    { deep: true },
);
const selectedTable = ref<ReceptionTable | null>(null);
const arrivalReservation = ref<Reservation | null>(null);
const selectedTableIds = ref<number[]>([]);
const changingArrivalTable = ref(false);
const search = ref('');
const reservationStatus = ref('Aguardando');
const tableFilter = ref('Todas');
const tableSearch = ref('');
const reservationDialog = ref(false);
const editingReservation = ref<Reservation | null>(null);
const removeReservationDialog = ref(false);
const reservationToRemove = ref<Reservation | null>(null);
const reservationForm = useForm({
    name: '',
    phone: '',
    reservation_time: '',
    people: 2,
    table_id: null as number | null,
});
const waitingDialog = ref(false);
const waitingGuestForAccommodation = ref<number | null>(null);
const waitingForm = useForm({ name: '', phone: '', people: 2 });
const transferDialog = ref(false);
const transferTargetTable = ref<number | null>(null);
const capacityDialog = ref(false);
const capacityTableId = ref<number | null>(null);
const capacityForm = useForm({ capacity: 4 });
const waitingQueue = computed(() =>
    props.waiting_queue.map((guest) => ({
        id: guest.id,
        name: guest.name,
        people: guest.people,
        arrived: guest.arrived_at.slice(11, 16),
        wait: guest.arrived_at.slice(11, 16),
    })),
);
const firstServiceQueue = computed(() =>
    props.first_service_queue.map((item) => ({
        table: item.table_number,
        people: item.people,
        seated: item.seated_at.slice(11, 16),
        wait: 'Aguardando',
        status: item.status,
    })),
);
const selectedTableQueue = computed(() => {
    const tableNumber = selectedTable.value?.id;

    return tableNumber
        ? firstServiceQueue.value.find((item) => item.table === tableNumber)
        : undefined;
});
const selectedTableReservation = computed(() =>
    selectedTable.value ? reservationForTable(selectedTable.value) : undefined,
);
const transferTableOptions = computed(() =>
    tables.value
        .filter((table) => table.status === 'livre' && table.id !== selectedTable.value?.id)
        .map((table) => ({
            title: `Mesa ${String(table.id).padStart(2, '0')} · ${table.capacity} lugares`,
            value: table.id,
        })),
);

let receptionRefreshTimer: number | undefined;
let receptionRefreshInFlight = false;
let receptionPageActive = false;

function refreshReceptionTables() {
    if (!receptionPageActive || receptionRefreshInFlight) return;

    receptionRefreshInFlight = true;
    router.reload({
        only: ['table_states', 'first_service_queue'],
        onFinish: () => {
            receptionRefreshInFlight = false;
            if (receptionPageActive) {
                receptionRefreshTimer = window.setTimeout(refreshReceptionTables, 10000);
            }
        },
    });
}

onMounted(() => {
    receptionPageActive = true;
    receptionRefreshTimer = window.setTimeout(refreshReceptionTables, 10000);
});
onBeforeUnmount(() => {
    receptionPageActive = false;
    if (receptionRefreshTimer) window.clearTimeout(receptionRefreshTimer);
});

function submitReservation() {
    const onSuccess = () => {
        reservationDialog.value = false;
        editingReservation.value = null;
        reservationForm.reset();
    };

    if (editingReservation.value) {
        reservationForm.put(`/reservas/${editingReservation.value.id}`, {
            preserveScroll: true,
            only: ['reservations', 'table_states'],
            onSuccess,
        });
        return;
    }

    reservationForm.post('/reservas', {
        preserveScroll: true,
        only: ['reservations', 'table_states'],
        onSuccess,
    });
}

function startNewReservation() {
    editingReservation.value = null;
    reservationForm.reset();
    reservationForm.clearErrors();
    reservationForm.people = 2;
    reservationDialog.value = true;
}

function startWaitingGuest() {
    waitingForm.reset();
    waitingForm.clearErrors();
    waitingForm.people = 2;
    waitingDialog.value = true;
}

function submitWaitingGuest() {
    waitingForm.post('/fila-espera', {
        preserveScroll: true,
        only: ['waiting_queue'],
        onSuccess: () => {
            waitingDialog.value = false;
            waitingForm.reset();
        },
    });
}

function accommodateWaitingGuest(guest: { id: number; name: string; people: number }) {
    waitingGuestForAccommodation.value = guest.id;
    arrivalReservation.value = {
        id: -guest.id,
        time: new Date().toLocaleTimeString('pt-BR', {
            hour: '2-digit',
            minute: '2-digit',
        }),
        name: guest.name,
        phone: '',
        people: guest.people,
        status: 'Aguardando',
    };
    selectedTableIds.value = [];
    changingArrivalTable.value = true;
}

function selectTable(table: ReceptionTable) {
    if (table.status === 'livre') {
        startNewReservation();
        reservationForm.table_id = table.id;
        return;
    }

    selectedTable.value = table;
}

function reservationForTable(table: ReceptionTable) {
    return reservations.value.find(
        (reservation) =>
            reservation.tableId === table.id && reservation.status !== 'Chegou',
    );
}

function confirmArrivalFromTable() {
    if (!selectedTable.value) return;

    const table = selectedTable.value;
    const reservation = reservationForTable(table);

    if (!reservation) return;

    router.post(
        '/reservas/' + reservation.id + '/acomodar',
        { table_id: table.id },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedTable.value = null;
            },
        },
    );
}

function tableStatusLabel(status: ReceptionTable['status']) {
    return status === 'livre'
        ? 'Livre'
        : status === 'reservada'
          ? 'Reservada'
          : status === 'aguardando-atendimento'
            ? 'Aguardando atendimento'
            : 'Ocupada';
}

function releaseSelectedTable() {
    if (!selectedTable.value || !['ocupada', 'aguardando-atendimento'].includes(selectedTable.value.status)) return;

    router.post('/mesas/' + selectedTable.value.id + '/liberar', {}, {
        preserveScroll: true,
        onSuccess: () => {
            selectedTable.value = null;
        },
    });
}

function openTransferDialog() {
    if (!selectedTable.value || !['ocupada', 'aguardando-atendimento'].includes(selectedTable.value.status)) return;

    transferTargetTable.value = null;
    transferDialog.value = true;
}

function transferSelectedTable() {
    if (!selectedTable.value || !transferTargetTable.value) return;

    router.post(
        '/mesas/' + selectedTable.value.id + '/transferir',
        { target_table_id: transferTargetTable.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                transferDialog.value = false;
                selectedTable.value = null;
                transferTargetTable.value = null;
            },
        },
    );
}

const capacityTableOptions = computed(() =>
    tables.value.map((table) => ({
        title: `Mesa ${String(table.id).padStart(2, '0')} · ${table.capacity} lugares`,
        value: table.id,
    })),
);

function openCapacityDialog(tableId?: number) {
    const targetTableId = tableId ?? selectedTable.value?.id;
    const table = tables.value.find((item) => item.id === targetTableId);

    if (!table) return;

    capacityTableId.value = table.id;
    capacityForm.capacity = table.capacity;
    capacityForm.clearErrors();
    capacityDialog.value = true;
}

function selectCapacityTable(tableId: number | null) {
    const table = tables.value.find((item) => item.id === tableId);

    if (table) capacityForm.capacity = table.capacity;
    capacityForm.clearErrors();
}

function saveTableCapacity() {
    if (!capacityTableId.value) return;

    capacityForm.put('/mesas/' + capacityTableId.value + '/capacidade', {
        preserveScroll: true,
        only: ['table_states'],
        onSuccess: () => {
            if (selectedTable.value?.id === capacityTableId.value) {
                selectedTable.value.capacity = capacityForm.capacity;
            }
            capacityDialog.value = false;
        },
    });
}

function editReservation(reservation: Reservation) {
    editingReservation.value = reservation;
    reservationForm.name = reservation.name;
    reservationForm.phone = reservation.phone;
    reservationForm.reservation_time = reservation.time;
    reservationForm.people = reservation.people;
    reservationForm.table_id = reservation.tableId ?? null;
    reservationForm.clearErrors();
    reservationDialog.value = true;
}

function closeReservationDialog() {
    reservationDialog.value = false;
    editingReservation.value = null;
    reservationForm.reset();
    reservationForm.clearErrors();
}

function removeReservation(reservation: Reservation) {
    reservationToRemove.value = reservation;
    removeReservationDialog.value = true;
}

function confirmRemoveReservation() {
    if (!reservationToRemove.value) return;

    router.delete(`/reservas/${reservationToRemove.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            reservations.value = reservations.value.filter(
                (reservation) =>
                    reservation.id !== reservationToRemove.value?.id,
            );
            tables.value = buildTables(reservations.value);
        },
        onFinish: () => {
            removeReservationDialog.value = false;
            reservationToRemove.value = null;
        },
    });
}

const filteredReservations = computed(() =>
    reservations.value.filter((reservation) => {
        const term = search.value.toLocaleLowerCase();
        return (
            (reservationStatus.value === 'Todas' ||
                reservation.status === reservationStatus.value) &&
            (!term ||
                reservation.name.toLocaleLowerCase().includes(term) ||
                reservation.phone.includes(term))
        );
    }),
);

const reservedTableIds = computed(
    () =>
        new Set(
            reservations.value
                .filter((reservation) => reservation.status !== 'Chegou')
                .map((reservation) => reservation.tableId)
                .filter((tableId): tableId is number => tableId !== undefined),
        ),
);

const freeTablesForReservation = computed(() =>
    tables.value.filter(
        (table) =>
            (table.status === 'livre' &&
                !reservedTableIds.value.has(table.id)) ||
            table.id === editingReservation.value?.tableId,
    ),
);

const indicators = computed(() => [
    {
        label: 'Reservas a chegar',
        value: String(
            reservations.value.filter((item) => item.status !== 'Chegou')
                .length,
        ),
        icon: 'mdi-calendar-clock-outline',
        color: 'info',
    },
    {
        label: 'Mesas livres',
        value: String(
            tables.value.filter((table) => table.status === 'livre').length,
        ),
        icon: 'mdi-table-chair',
        color: 'success',
    },
    {
        label: 'Na fila de espera',
        value: String(waitingQueue.value.length),
        icon: 'mdi-account-clock-outline',
        color: 'warning',
    },
    {
        label: 'Pedidos aguardando atendimento',
        value: String(firstServiceQueue.value.length),
        icon: 'mdi-bell-ring-outline',
        color: 'error',
        href: '/atendimento-salao',
    },
]);

const availableTables = computed(() =>
    tables.value.filter(
        (table) =>
            (table.id === arrivalReservation.value?.tableId ||
                (table.status === 'livre' &&
                    !reservedTableIds.value.has(table.id))),
    ),
);

const alternativeTables = computed(() =>
    tables.value.filter(
        (table) =>
            table.id !== arrivalReservation.value?.tableId &&
            table.status === 'livre' &&
            !reservedTableIds.value.has(table.id),
    ),
);

const alternativeTableOptions = computed(() =>
    alternativeTables.value.map((table) => ({
        title: `Mesa ${table.id} - ${table.capacity} lugares`,
        value: table.id,
    })),
);

const selectedArrivalTableId = computed<number | null>({
    get: () => selectedTableIds.value[0] ?? null,
    set: (value) => {
        selectedTableIds.value = value ? [Number(value)] : [];
    },
});

function confirmArrival(reservation: Reservation) {
    arrivalReservation.value = reservation;
    selectedTableIds.value = reservation.tableId ? [reservation.tableId] : [];
    changingArrivalTable.value = !reservation.tableId;
}

function changeArrivalTable() {
    changingArrivalTable.value = true;
    selectedTableIds.value = [];
}

function cancelArrival() {
    arrivalReservation.value = null;
    waitingGuestForAccommodation.value = null;
    selectedTableIds.value = [];
    changingArrivalTable.value = false;
}

function accommodate() {
    if (!arrivalReservation.value || selectedTableIds.value.length === 0)
        return;
    if (waitingGuestForAccommodation.value) {
        router.post(
            `/fila-espera/${waitingGuestForAccommodation.value}/acomodar`,
            { table_id: selectedTableIds.value[0] },
            { preserveScroll: true, onSuccess: cancelArrival },
        );
        return;
    }

    router.post(
        '/reservas/' + arrivalReservation.value.id + '/acomodar',
        { table_id: selectedTableIds.value[0] },
        { preserveScroll: true, onSuccess: cancelArrival },
    );
}
</script>

<template>
    <Head title="Central de Recepção" />
    <div class="reception-page">
        <v-container fluid class="ma-0 pa-3">
            <header v-if="false" class="reception-header mb-4">
                <div class="d-flex align-center ga-3">
                    <v-avatar color="primary" variant="tonal" size="42"
                        ><v-icon icon="mdi-concierge-bell"
                    /></v-avatar>
                    <div>
                        <div class="text-h6 font-weight-bold">
                            Central de Recepção
                        </div>
                        <div
                            class="text-caption text-medium-emphasis text-capitalize"
                        >
                            {{ eventDate }} · Evento principal
                        </div>
                    </div>
                    <v-chip
                        color="success"
                        size="small"
                        variant="tonal"
                        class="ml-2"
                        ><span class="live-dot mr-1" /> Atendimento
                        aberto</v-chip
                    >
                </div>
                <div class="d-flex ga-2 flex-wrap">
                    <v-btn
                        v-if="false"
                        variant="tonal"
                        color="warning"
                        prepend-icon="mdi-account-plus"
                        >Adicionar à fila</v-btn
                    >
                </div>
            </header>

            <ReceptionIndicators :indicators="indicators" />

            <v-row dense class="mt-3" align="stretch">
                <v-col cols="12" md="4">
                    <div class="d-flex flex-column ga-4">
                        <ReservationList
                            :reservations="filteredReservations"
                            :search="search"
                            :status="reservationStatus"
                            @new="startNewReservation"
                            @queue="startWaitingGuest"
                            @update:search="search = $event"
                            @update:status="reservationStatus = $event"
                            @arrive="confirmArrival"
                            @edit="editReservation"
                            @remove="removeReservation"
                        />
                        <WaitingQueue
                            v-if="waitingQueue.length"
                            :queue="waitingQueue"
                            @add="startWaitingGuest"
                            @accommodate="accommodateWaitingGuest"
                        />
                        <WaitingQueue
                            v-if="false"
                            :queue="[
                                {
                                    id: 1,
                                    name: 'Camila Ferreira',
                                    people: 2,
                                    arrived: '11:42',
                                    wait: '08 min',
                                },
                                {
                                    name: 'João Almeida',
                                    id: 2,
                                    people: 4,
                                    arrived: '11:36',
                                    wait: '14 min',
                                },
                                {
                                    name: 'Patrícia Ramos',
                                    id: 3,
                                    people: 3,
                                    arrived: '11:28',
                                    wait: '22 min',
                                },
                            ]"
                        />
                    </div>
                </v-col>
                <v-col cols="12" md="8">
                    <div class="d-flex flex-column ga-4">
                        <TableMap
                            :tables="tables"
                            :filter="tableFilter"
                            :search="tableSearch"
                            @update:filter="tableFilter = $event"
                            @update:search="tableSearch = $event"
                            @select="selectTable"
                        />
                        <OrderQueue
                            v-if="firstServiceQueue.length"
                            :orders="firstServiceQueue"
                        />
                    </div>
                </v-col>
            </v-row>
        </v-container>
    </div>

    <v-dialog v-model="waitingDialog" max-width="520">
        <v-card class="pa-2">
            <v-card-title>Adicionar à fila</v-card-title>
            <v-card-text>
                <v-text-field
                    v-model="waitingForm.name"
                    label="Nome do cliente"
                    variant="outlined"
                    :error-messages="waitingForm.errors.name"
                />
                <v-text-field
                    v-model="waitingForm.phone"
                    label="Telefone (opcional)"
                    variant="outlined"
                    :error-messages="waitingForm.errors.phone"
                />
                <v-text-field
                    v-model.number="waitingForm.people"
                    label="Pessoas"
                    type="number"
                    min="1"
                    variant="outlined"
                    :error-messages="waitingForm.errors.people"
                />
            </v-card-text>
            <v-card-actions>
                <v-spacer />
                <v-btn variant="text" @click="waitingDialog = false">Cancelar</v-btn>
                <v-btn color="primary" :loading="waitingForm.processing" @click="submitWaitingGuest">
                    Adicionar à fila
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>

    <v-dialog v-model="reservationDialog" max-width="700">
        <v-card class="pa-2">
            <v-card-title>{{ editingReservation ? 'Editar reserva' : 'Nova reserva' }}</v-card-title>
            <v-card-text>
                <v-text-field
                    v-model="reservationForm.name"
                    label="Nome do cliente"
                    variant="outlined"
                    :error-messages="reservationForm.errors.name"
                />
                <v-text-field
                    v-model="reservationForm.phone"
                    label="Telefone (opcional)"
                    variant="outlined"
                    :error-messages="reservationForm.errors.phone"
                />
                <div class="d-flex ga-4">
                    <v-select
                        v-model="reservationForm.table_id"
                        label="Mesa"
                        :items="freeTablesForReservation"
                        item-title="id"
                        item-value="id"
                        variant="outlined"
                        clearable
                    />
                    <v-text-field
                        v-model="reservationForm.reservation_time"
                        label="Horário"
                        type="time"
                        prepend-inner-icon="mdi-clock-outline"
                        variant="outlined"
                        :error-messages="reservationForm.errors.reservation_time"
                    />
                    <!-- <v-menu
                        v-model="timeMenu"
                        :close-on-content-click="false"
                        location="bottom start"
                    >
                        <template #activator="{ props: menuProps }">
                            <v-text-field
                                v-bind="menuProps"
                                :model-value="reservationForm.reservation_time"
                                label="Horário"
                                placeholder="HH:MM"
                                prepend-inner-icon="mdi-clock-outline"
                                variant="outlined"
                                readonly
                            />
                        </template>
                        <v-time-picker
                            v-model="reservationForm.reservation_time"
                            format="24hr"
                            color="primary"
                            @update:model-value="timeMenu = false"
                        />
                    </v-menu> -->
                    <!-- Legacy native time input kept disabled; the Vuetify picker above replaces it.
                    <v-text-field
                        v-if="false"
                        v-model="reservationForm.reservation_time"
                        label="Horário"
                        type="time"
                        variant="outlined"
                        :error-messages="
                            reservationForm.errors.reservation_time
                        "
                    /> -->
                    <v-text-field
                        v-model.number="reservationForm.people"
                        label="Pessoas"
                        type="number"
                        min="1"
                        variant="outlined"
                        :error-messages="reservationForm.errors.people"
                    />
                </div>
            </v-card-text>
            <v-card-actions>
                <v-spacer />
                <v-btn variant="text" @click="closeReservationDialog"
                    >Cancelar</v-btn
                >
                <v-btn
                    color="primary"
                    :loading="reservationForm.processing"
                    @click="submitReservation"
                    >Salvar reserva</v-btn
                >
            </v-card-actions>
        </v-card>
    </v-dialog>

    <v-dialog v-model="removeReservationDialog" max-width="420">
        <v-card class="pa-2">
            <v-card-title>Remover reserva?</v-card-title>
            <v-card-text>
                Deseja realmente remover a reserva de
                <strong>{{ reservationToRemove?.name }}</strong>?
                <div class="text-body-2 text-medium-emphasis mt-2">
                    Essa ação não poderá ser desfeita.
                </div>
            </v-card-text>
            <v-card-actions>
                <v-spacer />
                <v-btn variant="text" @click="removeReservationDialog = false"
                    >Cancelar</v-btn
                >
                <v-btn color="error" @click="confirmRemoveReservation"
                    >Remover reserva</v-btn
                >
            </v-card-actions>
        </v-card>
    </v-dialog>

    <v-dialog
        :model-value="Boolean(arrivalReservation)"
        max-width="560"
        @update:model-value="(open) => !open && cancelArrival()"
    >
        <v-card v-if="arrivalReservation" rounded="xl" class="pa-2">
            <v-card-title class="text-h6 font-weight-bold px-4 pt-4">Confirmar chegada</v-card-title>
            <v-card-text
                ><p class="text-body-2 text-medium-emphasis mb-4">
                    {{ arrivalReservation.name }} ·
                    {{ arrivalReservation.people }} pessoas
                </p>
                <div v-if="false" class="text-subtitle-2 mb-2">
                    Selecione uma mesa compatível
                </div>
                <div v-if="arrivalReservation.tableId && !changingArrivalTable" class="d-flex align-center justify-space-between ga-3 rounded-lg bg-surface-variant pa-3">
                    <div class="d-flex flex-column">
                        <strong class="text-body-1">Mesa {{ arrivalReservation.tableId }}</strong>
                        <span class="text-caption text-medium-emphasis">Reservada para esta pessoa</span>
                    </div>
                    <v-btn variant="tonal" size="small" color="primary" class="text-none" @click="changeArrivalTable">Mudar de mesa</v-btn>
                </div>
                <div v-else class="text-subtitle-2 mb-2">
                    {{ arrivalReservation.tableId ? 'Escolha outra mesa compatível' : 'Selecione uma mesa compatível' }}
                </div>
                <v-select
                    v-if="changingArrivalTable"
                    v-model="selectedArrivalTableId"
                    :items="alternativeTableOptions"
                    label="Mesa de destino"
                    prepend-inner-icon="mdi-table-chair"
                    variant="outlined"
                    density="comfortable"
                    clearable
                    hide-details
                    class="mt-1"
                />
                <p
                    v-if="availableTables.length === 0"
                    class="text-body-2 text-error mt-4"
                >
                    Não há mesas livres com capacidade suficiente.
                </p></v-card-text
            >
            <v-card-actions
                ><v-spacer /><v-btn
                    variant="text"
                    @click="cancelArrival"
                    >Cancelar</v-btn
                ><v-btn
                    color="primary"
                    :disabled="selectedTableIds.length === 0"
                    @click="accommodate"
                    >Confirmar acomodação</v-btn
                ></v-card-actions
            >
        </v-card>
    </v-dialog>

    <v-dialog
        :model-value="Boolean(selectedTable)"
        max-width="500"
        @update:model-value="(open) => !open && (selectedTable = null)"
    >
        <v-card v-if="selectedTable" class="overflow-hidden bg-surface text-on-surface" rounded="xl">
            <v-card-text class="pa-4">
                <div class="d-flex align-start ga-3">
                    <v-avatar
                        :color="selectedTable.status === 'reservada' ? 'primary' : selectedTable.status === 'aguardando-atendimento' ? 'warning' : 'error'"
                        variant="tonal"
                        rounded="lg"
                        size="54"
                        class="flex-shrink-0"
                    >
                        <span class="d-flex flex-column align-center">
                            <span class="text-caption">MESA</span>
                            <strong class="text-h6">{{ String(selectedTable.id).padStart(2, '0') }}</strong>
                        </span>
                    </v-avatar>
                    <div class="flex-grow-1">
                        <div class="d-flex align-start justify-space-between ga-2">
                            <div class="text-subtitle-1 font-weight-bold">Detalhes da mesa</div>
                            <v-btn icon="mdi-close" variant="text" size="x-small" aria-label="Fechar" @click="selectedTable = null" />
                        </div>
                        <div class="d-flex align-center ga-2 text-body-2 mt-1">
                            <span class="d-flex align-center ga-1 text-error">
                            <v-icon icon="mdi-circle" size="8" />
                            {{ tableStatusLabel(selectedTable.status) }}
                            </span>
                            <span class="text-caption text-medium-emphasis">· {{ selectedTable.capacity }} lugares</span>
                        </div>
                    </div>
                </div>
                <v-divider class="my-3" />
                <div class="rounded-lg bg-surface-variant pa-3">
                    <div class="text-caption text-medium-emphasis">
                        {{ selectedTable.status === 'reservada' ? 'AGUARDANDO CHEGADA' : selectedTable.status === 'aguardando-atendimento' ? 'AGUARDANDO ATENDIMENTO' : 'CLIENTE ACOMODADO' }}
                    </div>
                    <div class="text-body-1 font-weight-bold mt-1">{{ selectedTable.customer || 'Cliente não identificado' }}</div>
                    <div class="d-flex align-center justify-space-between text-body-2 mt-2">
                        <div class="d-flex align-center ga-2">
                            <v-icon icon="mdi-account-group-outline" size="17" />
                            <span>{{ selectedTableReservation?.people || selectedTableQueue?.people || selectedTable.capacity }} pessoas</span>
                        </div>
                        <div v-if="selectedTableReservation?.time || selectedTableQueue?.seated || selectedTable.occupiedSince" class="d-flex align-center ga-2">
                            <v-icon icon="mdi-clock-outline" size="17" />
                            <span>{{ selectedTableReservation?.time || selectedTableQueue?.seated || selectedTable.occupiedSince }}</span>
                        </div>
                    </div>
                    <v-divider class="my-3" />
                    <div v-if="['ocupada', 'aguardando-atendimento'].includes(selectedTable.status)" class="d-flex justify-space-between text-body-2">
                        <span class="text-medium-emphasis">Tempo de ocupação</span>
                        <strong>—</strong>
                    </div>
                    <div v-if="['ocupada', 'aguardando-atendimento'].includes(selectedTable.status)" class="d-flex justify-space-between text-body-2 mt-3">
                        <span class="text-medium-emphasis">Primeiro atendimento</span>
                        <span class="text-success font-weight-bold">{{ selectedTableQueue ? 'Aguardando' : '—' }}</span>
                    </div>
                    <div v-else class="d-flex justify-space-between text-body-2">
                        <span class="text-medium-emphasis">Status da reserva</span>
                        <span class="text-info font-weight-bold">{{ selectedTable.status === 'reservada' ? 'Aguardando chegada' : 'Mesa livre' }}</span>
                    </div>
                </div>
                <div class="text-caption text-medium-emphasis mt-3 mb-2">AÇÕES DA MESA</div>
                <div class="d-flex ga-2">
                    <v-btn
                        class="flex-grow-1"
                        variant="outlined"
                        prepend-icon="mdi-swap-horizontal"
                        :disabled="!['ocupada', 'aguardando-atendimento'].includes(selectedTable.status)"
                        @click="openTransferDialog"
                    >
                        Transferir cliente de mesa
                    </v-btn>
                <v-btn
                    v-if="selectedTable.status === 'reservada' && selectedTableReservation"
                    class="flex-grow-1"
                    color="primary"
                    variant="flat"
                    prepend-icon="mdi-check-circle-outline"
                    @click="confirmArrivalFromTable"
                >
                    Confirmar chegada
                </v-btn>
                <v-btn
                v-else-if="['ocupada', 'aguardando-atendimento'].includes(selectedTable.status)"
                    class="flex-grow-1"
                    color="primary"
                    variant="flat"
                    @click="releaseSelectedTable"
                >
                    <v-icon start icon="mdi-table-chair" />
                    Liberar mesa
                </v-btn>
                </div>
            </v-card-text>
            <!-- legacy modal content is kept below until this dialog is replaced
            <div v-if="false">
            <v-sheet color="primary" height="4" />
            <v-card-title class="d-flex align-start justify-space-between ga-5 px-6 py-5">
                <div>
                    <div class="text-caption text-medium-emphasis font-weight-medium">Mapa do salão</div>
                    <div class="text-h6 font-weight-bold mt-1">
                        Mesa {{ String(selectedTable.id).padStart(2, '0') }}
                    </div>
                </div>
                <v-chip
                    class="font-weight-bold mt-1"
                    :color="selectedTable.status === 'reservada' ? 'primary' : selectedTable.status === 'ocupada' ? 'error' : 'success'"
                    variant="tonal"
                    size="x-small"
                >
                    <v-icon start icon="mdi-circle" size="8" />
                    {{ tableStatusLabel(selectedTable.status) }}
                </v-chip>
            </v-card-title>
            <v-divider />
            <v-card-text class="px-6 py-5">
                <v-row dense>
                    <v-col cols="6">
                        <div class="d-flex align-center ga-3 rounded-lg border bg-surface-variant pa-3">
                            <v-icon color="primary" icon="mdi-account-group-outline" size="20" />
                            <div>
                                <div class="text-caption text-medium-emphasis text-uppercase font-weight-bold">Capacidade</div>
                                <div class="text-body-1 font-weight-bold mt-1">{{ selectedTable.capacity }} <span class="text-body-2 text-medium-emphasis font-weight-regular">lugares</span></div>
                            </div>
                        </div>
                    </v-col>
                    <v-col cols="6">
                        <div class="d-flex align-center ga-3 rounded-lg border bg-surface-variant pa-3">
                            <v-icon color="primary" icon="mdi-table-chair" size="20" />
                            <div>
                                <div class="text-caption text-medium-emphasis text-uppercase font-weight-bold">Situação</div>
                                <div class="text-body-1 font-weight-bold mt-1">{{ tableStatusLabel(selectedTable.status) }}</div>
                            </div>
                        </div>
                    </v-col>
                </v-row>
                <div v-if="selectedTable.customer" class="rounded-lg bg-surface-variant pa-4">
                    <div class="text-caption text-medium-emphasis text-uppercase font-weight-bold">Reserva vinculada</div>
                    <div class="text-subtitle-1 font-weight-bold mt-1">{{ selectedTable.customer }}</div>
                    <div v-if="selectedTable.occupiedSince" class="d-flex align-center ga-2 text-body-2 text-medium-emphasis mt-3">
                        <v-icon icon="mdi-clock-outline" size="17" />
                        <span>Horário da chegada: <strong class="text-high-emphasis">{{ selectedTable.occupiedSince }}</strong></span>
                    </div>
                </div>
                <div v-else class="d-flex align-center ga-2 text-body-2 text-medium-emphasis">
                    <v-icon icon="mdi-information-outline" size="20" />
                    <span>{{ selectedTable.status === 'livre' ? 'Mesa disponível para nova reserva.' : 'Mesa ocupada no salão.' }}</span>
                </div>
            </v-card-text>
            <v-card-actions class="d-flex align-center ga-2 border-t px-6 pb-5 pt-4">
                <v-btn
                    v-if="selectedTable.status === 'ocupada'"
                    color="warning"
                    variant="tonal"
                    size="small"
                    prepend-icon="mdi-table-chair-remove"
                    @click="releaseSelectedTable"
                >
                    Liberar mesa
                </v-btn>
                <v-btn
                    v-if="selectedTable.status === 'reservada' && reservationForTable(selectedTable)"
                    color="primary"
                    size="small"
                    prepend-icon="mdi-check-circle-outline"
                    @click="confirmArrivalFromTable"
                >
                    Confirmar chegada
                </v-btn>
                <v-spacer />
                <v-btn variant="text" size="small" class="font-weight-bold" @click="selectedTable = null">Fechar</v-btn>
            </v-card-actions>
            </div> -->
        </v-card>
    </v-dialog>

    <v-dialog v-model="transferDialog" max-width="520">
        <v-card rounded="xl">
            <v-card-title class="text-subtitle-1 font-weight-bold px-5 pt-5">
                Transferir cliente de mesa
            </v-card-title>
            <v-card-text class="px-5 pb-2">
                <div class="text-body-2 text-medium-emphasis mb-3">
                    Escolha uma mesa livre para transferir o cliente.
                </div>
                <v-alert
                    v-if="transferTableOptions.length === 0"
                    type="info"
                    variant="tonal"
                    density="compact"
                    text="Não há mesas livres no momento."
                />
                <v-select
                    v-else
                    v-model="transferTargetTable"
                    :items="transferTableOptions"
                    label="Mesa de destino"
                    variant="outlined"
                    density="compact"
                    rounded="lg"
                    prepend-inner-icon="mdi-table-chair"
                    hide-details
                />
            </v-card-text>
            <v-card-actions class="px-5 pb-5 pt-3">
                <v-spacer />
                <v-btn variant="text" @click="transferDialog = false">Cancelar</v-btn>
                <v-btn
                    color="primary"
                    :disabled="!transferTargetTable"
                    @click="transferSelectedTable"
                >
                    Confirmar transferência
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>

    <v-dialog v-model="capacityDialog" max-width="360">
        <v-card rounded="xl">
            <v-card-title class="text-subtitle-1 font-weight-bold px-5 pt-5">
                Configurar mesas
            </v-card-title>
            <v-card-text class="px-5 pb-2">
                <v-select
                    v-model="capacityTableId"
                    :items="capacityTableOptions"
                    label="Mesa"
                    variant="outlined"
                    density="compact"
                    rounded="lg"
                    prepend-inner-icon="mdi-table-chair"
                    hide-details
                    class="mb-3"
                    @update:model-value="selectCapacityTable"
                />
                <v-text-field
                    v-model.number="capacityForm.capacity"
                    label="Quantidade de lugares"
                    type="number"
                    min="1"
                    max="100"
                    variant="outlined"
                    density="compact"
                    rounded="lg"
                    prepend-inner-icon="mdi-account-group-outline"
                    :error-messages="capacityForm.errors.capacity"
                    autofocus
                />
            </v-card-text>
            <v-card-actions class="px-5 pb-5 pt-1">
                <v-spacer />
                <v-btn variant="text" @click="capacityDialog = false">Cancelar</v-btn>
                <v-btn
                    color="primary"
                    :loading="capacityForm.processing"
                    @click="saveTableCapacity"
                >
                    Salvar
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>
