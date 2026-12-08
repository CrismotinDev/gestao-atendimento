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
            | 'ocupada'
            | 'aguardando-limpeza'
            | 'em-limpeza'
            | 'limpeza-concluida';
        cleaning_started_at: string | null;
        cleaning_started_by: { id: number; name: string } | null;
        cleaned_at: string | null;
        cleaned_by: { id: number; name: string } | null;
        cleaning_duration_seconds: number | null;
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
            status:
                storedTable?.status &&
                storedTable.status !== 'livre' &&
                storedTable.status !== 'reservada' &&
                storedTable.status !== 'ocupada'
                    ? storedTable.status
                    : arrived
                      ? 'ocupada'
                      : reservation
                        ? 'reservada'
                        : storedTable?.status ?? 'livre',
            customer: reservation?.name,
            occupiedSince: arrived ? reservation?.time : undefined,
            cleaningStartedAt: storedTable?.cleaning_started_at ?? undefined,
            cleaningStartedBy: storedTable?.cleaning_started_by?.name,
            cleanedAt: storedTable?.cleaned_at ?? undefined,
            cleanedBy: storedTable?.cleaned_by?.name,
            cleaningDurationSeconds: storedTable?.cleaning_duration_seconds ?? undefined,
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

let receptionRefreshTimer: number | undefined;
let receptionRefreshInFlight = false;
let receptionPageActive = false;

function refreshReceptionTables() {
    if (!receptionPageActive || receptionRefreshInFlight) return;

    receptionRefreshInFlight = true;
    router.reload({
        only: ['table_states'],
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

function requestTableCleaning() {
    if (!selectedTable.value || selectedTable.value.status !== 'ocupada') return;

    router.post(
        '/auxiliar-salao/mesas/' + selectedTable.value.id + '/solicitar-limpeza',
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedTable.value = null;
            },
        },
    );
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
        label: 'Pessoas previstas',
        value: String(
            reservations.value
                .filter((item) => item.status !== 'Chegou')
                .reduce((total, item) => total + item.people, 0),
        ),
        icon: 'mdi-account-group-outline',
        color: 'primary',
    },
    {
        label: 'Pessoas acomodadas',
        value: String(
            reservations.value
                .filter((item) => item.status === 'Chegou')
                .reduce((total, item) => total + item.people, 0),
        ),
        icon: 'mdi-account-check-outline',
        color: 'success',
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
    <v-main class="reception-page">
        <v-container fluid class="pa-4 pa-md-6">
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

            <v-row class="reception-layout mt-1" align="stretch">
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
                <v-col cols="12" md="8" class="reception-map-column">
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
    </v-main>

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
        <v-card v-if="arrivalReservation" class="pa-2">
            <v-card-title>Confirmar chegada</v-card-title>
            <v-card-text
                ><p class="text-body-2 text-medium-emphasis mb-4">
                    {{ arrivalReservation.name }} ·
                    {{ arrivalReservation.people }} pessoas
                </p>
                <div class="text-subtitle-2 mb-2">
                    Selecione uma mesa compatível
                </div>
                <div v-if="arrivalReservation.tableId && !changingArrivalTable" class="reserved-arrival-table">
                    <div>
                        <strong>Mesa {{ arrivalReservation.tableId }}</strong>
                        <small>Reservada para esta pessoa</small>
                    </div>
                    <v-btn variant="tonal" size="small" color="primary" @click="changeArrivalTable">Mudar de mesa</v-btn>
                </div>
                <div v-else class="text-subtitle-2 mb-2">
                    {{ arrivalReservation.tableId ? 'Escolha outra mesa compatível' : 'Selecione uma mesa compatível' }}
                </div>
                <div class="arrival-table-grid">
                    <button
                        v-for="table in changingArrivalTable ? alternativeTables : []"
                        :key="table.id"
                        type="button"
                        class="arrival-table"
                        :class="{
                            selected: selectedTableIds.includes(table.id),
                        }"
                        @click="
                            selectedTableIds = selectedTableIds.includes(
                                table.id,
                            )
                                ? selectedTableIds.filter(
                                      (id) => id !== table.id,
                                  )
                                : [...selectedTableIds, table.id]
                        "
                    >
                        Mesa {{ table.id }}
                        <small>{{ table.capacity }} lugares</small>
                    </button>
                </div>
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
        max-width="420"
        @update:model-value="(open) => !open && (selectedTable = null)"
    >
        <v-card v-if="selectedTable"
            ><v-card-title class="d-flex align-center justify-space-between"
                >Mesa {{ selectedTable.id
                }}<v-chip size="small" color="success" variant="tonal"
                    >{{ selectedTable.capacity }} lugares</v-chip
                ></v-card-title
            ><v-card-text
                ><div class="text-body-2 text-medium-emphasis">
                    Situação operacional
                </div>
                <div class="text-h6 mt-1">
                    {{ selectedTable.status.replaceAll('-', ' ') }}
                </div>
                <div v-if="selectedTable.customer" class="text-body-2 mt-4">
                    Cliente: <strong>{{ selectedTable.customer }}</strong
                    ><br />Desde {{ selectedTable.occupiedSince }}
                </div></v-card-text
                ><v-card-actions v-if="selectedTable.status === 'ocupada'">
                    <v-btn
                        block
                        color="warning"
                        prepend-icon="mdi-broom"
                        @click="requestTableCleaning"
                    >
                        Solicitar limpeza
                    </v-btn>
                </v-card-actions
                ><v-card-text
                    v-if="selectedTable.status === 'em-limpeza' || selectedTable.status === 'limpeza-concluida'"
                    class="pt-0"
                >
                    <div class="text-body-2 text-medium-emphasis">
                        Responsável:
                        {{ selectedTable.cleaningStartedBy ?? 'não informado' }}
                    </div>
                    <div v-if="selectedTable.cleaningStartedAt" class="text-body-2">
                        Iniciada às {{ selectedTable.cleaningStartedAt.slice(11, 16) }}
                    </div>
                    <div v-if="selectedTable.cleanedAt" class="text-body-2">
                        Concluída às {{ selectedTable.cleanedAt.slice(11, 16) }}
                    </div>
                </v-card-text
            ><v-card-actions
                ><v-spacer /><v-btn variant="text" @click="selectedTable = null"
                    >Fechar</v-btn
                ></v-card-actions
            ></v-card
        >
    </v-dialog>
</template>

<style scoped>
.reception-page {
    height: auto;
    min-height: calc(100dvh - 48px);
    background: #0e1729;
    overflow: visible;
}
.reception-page :deep(.reception-card),
.reception-page :deep(.indicator-card) {
    border-radius: 16px !important;
}
.reception-page :deep(.v-container) {
    display: flex;
    flex-direction: column;
    box-sizing: border-box;
    height: auto;
    overflow: visible;
}
.reception-layout {
    flex: 1 1 auto;
    min-height: 0;
    overflow: visible;
}
.reception-layout > .v-col,
.reception-layout .h-100 {
    min-height: 0;
}
.reception-layout .confirmed-reservation-list {
    flex: 0 1 auto;
    height: auto !important;
    min-height: 0;
    max-height: none;
}
.reception-layout .pending-reservation-list {
    flex: none;
    height: auto !important;
    min-height: 0;
}
.reception-layout :deep(.confirmed-reservation-list .reservation-list) {
    overflow: visible;
}
:global(body:has(.reception-page)),
:global(#app:has(.reception-page)) {
    overflow: auto;
}
:global([data-slot='sidebar-wrapper']:has(.reception-page)) {
    height: auto;
    min-height: 100dvh;
    overflow: visible;
}
:global([data-slot='sidebar-inset']:has(.reception-page)) {
    height: auto;
    min-height: 100dvh;
    overflow: visible;
}
.reception-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}
.reception-layout {
    margin-top: 18px !important;
}
.reception-map-column {
    border-left: 1px solid rgb(var(--v-theme-on-surface), 0.1);
    padding-left: 20px !important;
}
.live-dot {
    display: inline-block;
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: rgb(var(--v-theme-success));
}
.arrival-table-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 8px;
}
.reserved-arrival-table {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    border: 1px solid rgb(var(--v-theme-primary), 0.45);
    background: rgb(var(--v-theme-primary), 0.12);
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 16px;
}
.reserved-arrival-table small {
    display: block;
    color: rgb(var(--v-theme-on-surface), 0.65);
    margin-top: 3px;
}
.arrival-table {
    border: 1px solid rgb(var(--v-theme-on-surface), 0.13);
    background: rgb(var(--v-theme-on-surface), 0.04);
    color: inherit;
    border-radius: 12px;
    padding: 10px 4px;
    cursor: pointer;
}
.arrival-table small {
    display: block;
    color: rgb(var(--v-theme-on-surface), 0.6);
}
.arrival-table.selected {
    border-color: rgb(var(--v-theme-primary));
    background: rgb(var(--v-theme-primary), 0.2);
    color: rgb(var(--v-theme-secondary));
}
@media (max-width: 700px) {
    .reception-map-column {
        border-left: 0;
        padding-left: 12px !important;
    }

    .arrival-table-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}
</style>
