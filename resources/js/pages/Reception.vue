<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ReceptionIndicators from '@/components/reception/ReceptionIndicators.vue';
import OrderQueue from '@/components/reception/OrderQueue.vue';
import ReservationList from '@/components/reception/ReservationList.vue';
import TableMap from '@/components/reception/TableMap.vue';
import WaitingQueue from '@/components/reception/WaitingQueue.vue';
import ScreenHeader from '@/components/ScreenHeader.vue';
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
            | 'aguardando-atendimento'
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
const tableStatesRef = ref(props.table_states);
const firstServiceQueueRef = ref(props.first_service_queue);
function buildTables(reservationList: Reservation[]): ReceptionTable[] {
    const tableStates = new Map(
        tableStatesRef.value.map((table) => [table.table_number, table]),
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
            status: arrived
                ? 'aguardando-atendimento'
                : reservation
                  ? 'reservada'
                  : storedTable?.status ?? 'livre',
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
    (value) => {
        tableStatesRef.value = value;
        tables.value = buildTables(reservations.value);
    },
    { deep: true },
);
watch(() => props.first_service_queue, (value) => {
    firstServiceQueueRef.value = value;
}, { deep: true });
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
const reservationTableLocked = ref(false);
const reservationChoiceDialog = ref(false);
const reservationChoiceTable = ref<ReceptionTable | null>(null);
const removeReservationDialog = ref(false);
const reservationToRemove = ref<Reservation | null>(null);
const reservationForm = useForm({
    name: '',
    phone: '',
    reservation_time: '',
    people: 2,
    table_id: null as number | null,
    arrive_now: false,
});
const reservationSaving = ref(false);
const waitingDialog = ref(false);
const waitingGuestForAccommodation = ref<number | null>(null);
const waitingForm = useForm({ name: '', phone: '', people: 2 });
const transferDialog = ref(false);
const transferTargetTable = ref<number | null>(null);
const capacityDialog = ref(false);
const capacityTableId = ref<number | null>(null);
const capacityForm = useForm({ capacity: 4 });
const closeEventDialog = ref(false);
const closeEventConfirmation = ref('');
const closeEventForm = useForm({ confirmation: '' });
const canCloseEvent = computed(() =>
    ['ENCERRAR EVENTO', 'PODE ENCERRAR'].includes(
        closeEventConfirmation.value.trim().toUpperCase(),
    ),
);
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
    firstServiceQueueRef.value.map((item) => ({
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
    fetch('/recepcao/dados', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
        cache: 'no-store',
    })
        .then((response) => response.ok ? response.json() : Promise.reject())
        .then((data) => {
            tableStatesRef.value = data.table_states;
            firstServiceQueueRef.value = data.first_service_queue;
            tables.value = buildTables(reservations.value);
        })
        .catch(() => undefined)
        .finally(() => {
            receptionRefreshInFlight = false;
            if (receptionPageActive) receptionRefreshTimer = window.setTimeout(refreshReceptionTables, 10000);
        });
}

async function receptionRequest<T>(url: string, method = 'POST', body?: unknown): Promise<T> {
    const metaToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const cookieToken = document.cookie
        .split('; ')
        .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
        ?.split('=')[1];
    const csrfToken = metaToken || (cookieToken ? decodeURIComponent(cookieToken) : '');
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        console.error('Falha na operação da recepção', response.status, data);
        throw new Error(data.message ?? 'Não foi possível concluir a operação.');
    }

    return data as T;
}

onMounted(() => {
    receptionPageActive = true;
    receptionRefreshTimer = window.setTimeout(refreshReceptionTables, 10000);
});
onBeforeUnmount(() => {
    receptionPageActive = false;
    if (receptionRefreshTimer) window.clearTimeout(receptionRefreshTimer);
});

function applySavedReservation(saved: typeof props.reservations[number]) {
    const normalized = normalizeReservations([saved])[0];
    const existingIndex = reservations.value.findIndex((item) => item.id === normalized.id);

    if (existingIndex >= 0) {
        reservations.value[existingIndex] = normalized;
    } else {
        reservations.value.push(normalized);
    }

    reservations.value.sort((a, b) => a.time.localeCompare(b.time));
    tables.value = buildTables(reservations.value);
}

async function submitReservation() {
    if (reservationSaving.value) return;

    reservationSaving.value = true;
    reservationForm.clearErrors();

    const method = editingReservation.value ? 'PUT' : 'POST';
    const url = editingReservation.value
        ? `/reservas/${editingReservation.value.id}`
        : '/reservas';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    try {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(reservationForm.data()),
        });
        const data = await response.json().catch(() => ({}));

        if (response.status === 422) {
            reservationForm.setError(data.errors ?? { name: data.message ?? 'Confira os dados informados.' });
            return;
        }

        if (!response.ok) throw new Error(data.message ?? 'Não foi possível salvar a reserva.');

        applySavedReservation(data.reservation);
        reservationDialog.value = false;
        editingReservation.value = null;
        reservationForm.reset();
    } catch (error) {
        reservationForm.setError('name', error instanceof Error ? error.message : 'Não foi possível salvar a reserva.');
    } finally {
        reservationSaving.value = false;
    }
}

function startNewReservation(tableId?: number, arriveNow = false) {
    editingReservation.value = null;
    reservationTableLocked.value = tableId !== undefined;
    reservationForm.reset();
    reservationForm.clearErrors();
    reservationForm.people = 2;
    reservationForm.table_id = tableId ?? null;
    reservationForm.arrive_now = arriveNow;
    reservationDialog.value = true;
}

function startWaitingGuest() {
    waitingForm.reset();
    waitingForm.clearErrors();
    waitingForm.people = 2;
    waitingDialog.value = true;
}

function openCloseEventDialog() {
    closeEventConfirmation.value = '';
    closeEventForm.clearErrors();
    closeEventDialog.value = true;
}

function closeEvent() {
    if (!canCloseEvent.value) return;

    closeEventForm.confirmation = closeEventConfirmation.value.trim().toUpperCase();
    closeEventForm.post('/evento/encerrar', {
        preserveScroll: true,
        onSuccess: () => {
            closeEventDialog.value = false;
            closeEventConfirmation.value = '';
            closeEventForm.reset();
        },
    });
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
        reservationChoiceTable.value = table;
        reservationChoiceDialog.value = true;
        return;
    }

    selectedTable.value = table;
}

function chooseReservationMode(arriveNow: boolean) {
    const tableId = reservationChoiceTable.value?.id;
    reservationChoiceDialog.value = false;
    reservationChoiceTable.value = null;

    if (tableId) {
        startNewReservation(tableId, arriveNow);
    }
}

function reservationForTable(table: ReceptionTable) {
    return reservations.value.find(
        (reservation) =>
            reservation.tableId === table.id && reservation.status !== 'Chegou',
    );
}

async function confirmArrivalFromTable() {
    if (!selectedTable.value) return;

    const table = selectedTable.value;
    const reservation = reservationForTable(table);

    if (!reservation) return;

    try {
        await receptionRequest(`/reservas/${reservation.id}/acomodar`, 'POST', { table_id: table.id });
        reservations.value = reservations.value.map((item) =>
            item.id === reservation.id ? { ...item, tableId: table.id, status: 'Chegou' } : item,
        );
        tables.value = buildTables(reservations.value);
        const updatedTable = tables.value.find((item) => item.id === table.id);
        if (updatedTable) updatedTable.status = 'aguardando-atendimento';
        selectedTable.value = null;
    } catch {
        return;
    }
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

async function releaseSelectedTable() {
    if (!selectedTable.value || !['ocupada', 'aguardando-atendimento'].includes(selectedTable.value.status)) return;

    const tableId = selectedTable.value.id;

    try {
        await receptionRequest(`/mesas/${tableId}/liberar`);
        reservations.value = reservations.value.map((reservation) =>
            reservation.tableId === tableId && reservation.status === 'Chegou'
                ? { ...reservation, tableId: undefined }
                : reservation,
        );
        tables.value = buildTables(reservations.value);
        const table = tables.value.find((item) => item.id === tableId);
        if (table) table.status = 'livre';
        selectedTable.value = null;
    } catch {
        return;
    }
}

function openTransferDialog() {
    if (!selectedTable.value || !['ocupada', 'aguardando-atendimento'].includes(selectedTable.value.status)) return;

    transferTargetTable.value = null;
    transferDialog.value = true;
}

async function transferSelectedTable() {
    if (!selectedTable.value || !transferTargetTable.value) return;

    const sourceId = selectedTable.value.id;
    const targetId = transferTargetTable.value;

    try {
        await receptionRequest(`/mesas/${sourceId}/transferir`, 'POST', { target_table_id: targetId });
        reservations.value = reservations.value.map((reservation) =>
            reservation.tableId === sourceId
                ? { ...reservation, tableId: targetId }
                : reservation,
        );
        tables.value = buildTables(reservations.value);
        const source = tables.value.find((table) => table.id === sourceId);
        const target = tables.value.find((table) => table.id === targetId);
        if (source) source.status = 'livre';
        if (target) target.status = selectedTableQueue.value ? 'aguardando-atendimento' : 'ocupada';
        transferDialog.value = false;
        selectedTable.value = null;
        transferTargetTable.value = null;
    } catch {
        return;
    }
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

async function saveTableCapacity() {
    if (!capacityTableId.value) return;

    const tableId = capacityTableId.value;

    try {
        await receptionRequest(`/mesas/${tableId}/capacidade`, 'PUT', { capacity: capacityForm.capacity });
        const table = tables.value.find((item) => item.id === tableId);
        if (table) table.capacity = capacityForm.capacity;
        if (selectedTable.value?.id === tableId) selectedTable.value.capacity = capacityForm.capacity;
        capacityDialog.value = false;
    } catch {
        return;
    }
}

function editReservation(reservation: Reservation) {
    editingReservation.value = reservation;
    reservationTableLocked.value = false;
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
    reservationTableLocked.value = false;
    reservationForm.reset();
    reservationForm.clearErrors();
}

function removeReservation(reservation: Reservation) {
    reservationToRemove.value = reservation;
    removeReservationDialog.value = true;
}

async function confirmRemoveReservation() {
    if (!reservationToRemove.value) return;

    const reservationId = reservationToRemove.value.id;

    try {
        await receptionRequest(`/reservas/${reservationId}`, 'DELETE');
        reservations.value = reservations.value.filter((reservation) => reservation.id !== reservationId);
        tables.value = buildTables(reservations.value);
    } catch {
        return;
    } finally {
        removeReservationDialog.value = false;
        reservationToRemove.value = null;
    }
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
const freeTableOptions = computed(() =>
    freeTablesForReservation.value.map((table) => ({
        title: `Mesa ${String(table.id).padStart(2, '0')}`,
        value: table.id,
    })),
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

async function accommodate() {
    if (!arrivalReservation.value || selectedTableIds.value.length === 0)
        return;

    const tableId = selectedTableIds.value[0];

    if (waitingGuestForAccommodation.value) {
        try {
            await receptionRequest(`/fila-espera/${waitingGuestForAccommodation.value}/acomodar`, 'POST', { table_id: tableId });
            tables.value = buildTables(reservations.value);
            const updatedTable = tables.value.find((item) => item.id === tableId);
            if (updatedTable) updatedTable.status = 'aguardando-atendimento';
            cancelArrival();
            router.reload({ only: ['waiting_queue'] });
        } catch {
            return;
        }
        return;
    }

    const reservationId = arrivalReservation.value.id;

    try {
        await receptionRequest(`/reservas/${reservationId}/acomodar`, 'POST', { table_id: tableId });
        reservations.value = reservations.value.map((item) =>
            item.id === reservationId ? { ...item, tableId, status: 'Chegou' } : item,
        );
        tables.value = buildTables(reservations.value);
        const updatedTable = tables.value.find((item) => item.id === tableId);
        if (updatedTable) updatedTable.status = 'aguardando-atendimento';
        cancelArrival();
    } catch {
        return;
    }
}
</script>

<template>
    <Head title="Central de Recepção" />
    <div class="reception-page">
        <v-container fluid class="ma-0 pa-0 px-3 pt-3 pb-4 px-md-7">
            <ScreenHeader title="Central de Recepção" subtitle="Cantinho Gestão · Visão operacional" icon="mdi-account-group-outline">
                <template #actions>
                    <v-btn color="error" variant="tonal" prepend-icon="mdi-power" class="text-none" @click="openCloseEventDialog">
                        Encerrar evento
                    </v-btn>
                </template>
            </ScreenHeader>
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

    <v-dialog v-model="closeEventDialog" max-width="560" persistent>
        <v-card rounded="xl">
            <v-card-title class="d-flex align-center ga-3 px-5 pt-5">
                <v-avatar color="error" variant="tonal" size="40">
                    <v-icon icon="mdi-power" />
                </v-avatar>
                <span>Encerrar evento</span>
            </v-card-title>
            <v-card-text class="px-5">
                <v-alert type="warning" variant="tonal" rounded="lg" class="mb-4">
                    Esta ação finalizará os atendimentos, cancelará a fila pendente e liberará as mesas do evento.
                </v-alert>
                <div class="text-body-2 text-medium-emphasis mb-4">
                    Reservas e clientes que ainda aguardam também serão encerrados. Esta ação não pode ser desfeita automaticamente.
                </div>
                <v-text-field
                    v-model="closeEventConfirmation"
                    label="Digite ENCERRAR EVENTO ou PODE ENCERRAR para confirmar"
                    variant="outlined"
                    autocomplete="off"
                    :error-messages="closeEventForm.errors.confirmation"
                />
            </v-card-text>
            <v-card-actions class="px-5 pb-5">
                <v-spacer />
                <v-btn variant="text" @click="closeEventDialog = false">Cancelar</v-btn>
                <v-btn
                    color="error"
                    variant="flat"
                    :loading="closeEventForm.processing"
                    :disabled="!canCloseEvent"
                    @click="closeEvent"
                >
                    Encerrar tudo
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>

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

    <v-dialog v-model="reservationChoiceDialog" max-width="520">
        <v-card rounded="xl">
            <v-card-title class="px-5 pt-5">Mesa {{ String(reservationChoiceTable?.id ?? '').padStart(2, '0') }}</v-card-title>
            <v-card-text class="px-5">
                <div class="text-body-1 font-weight-medium mb-1">Como deseja registrar esta mesa?</div>
                <div class="text-body-2 text-medium-emphasis">
                    Escolha se o cliente está apenas reservando ou se já chegou e deve entrar no atendimento.
                </div>
            </v-card-text>
            <v-card-actions class="d-flex flex-column align-stretch ga-2 px-5 pb-5">
                <v-btn color="info" variant="tonal" prepend-icon="mdi-calendar-clock-outline" @click="chooseReservationMode(false)">
                    Somente reservar
                </v-btn>
                <v-btn color="primary" variant="flat" prepend-icon="mdi-account-check-outline" @click="chooseReservationMode(true)">
                    Cliente chegou — pedir atendimento
                </v-btn>
                <v-btn variant="text" @click="reservationChoiceDialog = false">Cancelar</v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>

    <v-dialog v-model="reservationDialog" max-width="700">
        <v-card class="pa-2">
            <v-card-title>{{ editingReservation ? 'Editar reserva' : reservationForm.arrive_now ? 'Cliente chegou' : 'Nova reserva' }}</v-card-title>
            <v-card-text>
                <v-alert v-if="reservationForm.arrive_now" type="info" variant="tonal" rounded="lg" class="mb-4">
                    Ao salvar, a mesa será marcada como aguardando atendimento e entrará na fila do salão.
                </v-alert>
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
                        :items="freeTableOptions"
                        variant="outlined"
                        :clearable="!reservationTableLocked"
                        :disabled="reservationTableLocked"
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
                    :loading="reservationSaving"
                    :disabled="reservationSaving"
                    @click="submitReservation"
                    >{{ reservationForm.arrive_now ? 'Salvar e pedir atendimento' : 'Salvar reserva' }}</v-btn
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
