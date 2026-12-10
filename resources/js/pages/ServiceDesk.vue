<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import ScreenHeader from '@/components/ScreenHeader.vue';

defineOptions({ layout: { breadcrumbs: [{ title: 'Atendimento do Salão', href: '/atendimento-salao' }] } });

type Attendance = {
    id: number;
    table: number;
    people: number;
    seated_at: string;
    status: string;
    assigned_to: number | null;
    assigned_name: string | null;
    started_at: string | null;
};

const props = defineProps<{
    waiting: Attendance[];
    in_service: Attendance[];
    indicators: { waiting: number; in_service: number; completed: number };
    staff: Array<{ id: number; name: string }>;
}>();

const waiting = ref(props.waiting);
const in_service = ref(props.in_service);
const indicators = ref(props.indicators);
const now = ref(Date.now());
const exceptionDialog = ref(false);
const exceptionAttendance = ref<Attendance | null>(null);
const priorityDialog = ref(false);
const priorityAttendance = ref<Attendance | null>(null);
const exceptionForm = useForm({ exception_justification: '' });
const assignments = reactive<Record<number, number | null>>({});
const queueArea = ref<HTMLElement | null>(null);
const expanded = ref(false);
const tvMode = typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('tv') === '1';
let clockTimer: number | undefined;
let refreshTimer: number | undefined;
let refreshing = false;

const staffOptions = computed(() => props.staff.map((person) => ({ title: person.name, value: person.id })));
const currentDate = computed(() => new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: '2-digit', month: 'long' }).format(new Date(now.value)));
const currentTime = computed(() => new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit' }).format(new Date(now.value)));
const overdueWaiting = computed(() => waiting.value.filter((item) => {
    if (!item.seated_at) return false;
    return Math.floor((now.value - new Date(item.seated_at).getTime()) / 60000) >= 10;
}));

watch(in_service, (items) => items.forEach((item) => { assignments[item.id] = item.assigned_to; }), { immediate: true });

function clockTime(value: string | null) {
    if (!value) return '-';
    return new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit' }).format(new Date(value));
}

function elapsed(value: string | null) {
    if (!value) return '-';
    const minutes = Math.max(0, Math.floor((now.value - new Date(value).getTime()) / 60000));
    return minutes === 1 ? '1 min' : `${minutes} min`;
}

function elapsedColor(value: string | null) {
    if (!value) return 'grey';
    const minutes = Math.floor((now.value - new Date(value).getTime()) / 60000);
    return minutes >= 10 ? 'red' : minutes >= 5 ? 'warning' : 'grey';
}

function isOverdue(value: string | null) {
    return elapsedColor(value) === 'red';
}

function queueBorder(value: string | null) {
    return elapsedColor(value);
}

function elapsedVariant(value: string | null) {
    return elapsedColor(value) === 'red' ? 'flat' : 'tonal';
}

async function serviceDeskRequest<T>(url: string, method = 'POST', body?: unknown): Promise<T> {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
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
    if (!response.ok) throw new Error(data.message ?? 'Não foi possível concluir a operação.');
    return data as T;
}

async function assume(id: number, exceptionJustification?: string) {
    await serviceDeskRequest(`/primeiros-atendimentos/${id}/assumir`, 'POST', { exception_justification: exceptionJustification });
    await refreshServiceDesk();
}

function openException(item: Attendance) {
    exceptionAttendance.value = item;
    exceptionForm.reset();
    exceptionForm.clearErrors();
    exceptionDialog.value = true;
}

function requestPriority(item: Attendance) {
    priorityAttendance.value = item;
    priorityDialog.value = true;
}

function confirmPriority() {
    if (!priorityAttendance.value) return;
    const item = priorityAttendance.value;
    priorityDialog.value = false;
    priorityAttendance.value = null;
    openException(item);
}

async function confirmException() {
    if (!exceptionAttendance.value || !exceptionForm.exception_justification.trim()) return;
    try {
        await assume(exceptionAttendance.value.id, exceptionForm.exception_justification);
        exceptionDialog.value = false;
        exceptionAttendance.value = null;
        exceptionForm.reset();
    } catch (error) {
        exceptionForm.setError('exception_justification', error instanceof Error ? error.message : 'Não foi possível assumir a mesa.');
    }
}

async function complete(item: Attendance) {
    await serviceDeskRequest(`/primeiros-atendimentos/${item.id}/concluir`);
    await refreshServiceDesk();
}

async function assign(item: Attendance) {
    const assignedTo = assignments[item.id];
    if (!assignedTo) return;
    await serviceDeskRequest(`/primeiros-atendimentos/${item.id}/atribuir`, 'POST', { assigned_to: assignedTo });
    await refreshServiceDesk();
}

function refreshServiceDesk() {
    if (refreshing) return;

    refreshing = true;
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 4000);

    fetch('/atendimento-salao/dados', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
        cache: 'no-store',
        signal: controller.signal,
    })
        .then((response) => {
            if (!response.ok) throw new Error(`Falha ao atualizar a fila: ${response.status}`);
            return response.json();
        })
        .then((data: { waiting: Attendance[]; in_service: Attendance[]; indicators: typeof props.indicators }) => {
            waiting.value = data.waiting;
            in_service.value = data.in_service;
            indicators.value = data.indicators;
            now.value = Date.now();
        })
        .catch(() => undefined)
        .finally(() => {
            window.clearTimeout(timeout);
            refreshing = false;
        });
}

function refreshWhenVisible() {
    if (document.visibilityState === 'visible') refreshServiceDesk();
}

async function toggleExpand() {
    if (document.fullscreenElement) {
        await document.exitFullscreen();
        return;
    }

    await queueArea.value?.requestFullscreen();
}

function updateExpandedState() {
    expanded.value = document.fullscreenElement === queueArea.value;
}

onMounted(() => {
    clockTimer = window.setInterval(() => { now.value = Date.now(); }, 30000);
    refreshServiceDesk();
    refreshTimer = window.setInterval(refreshServiceDesk, 3000);
    document.addEventListener('visibilitychange', refreshWhenVisible);
    document.addEventListener('fullscreenchange', updateExpandedState);
    if (tvMode) {
        window.setTimeout(() => { toggleExpand().catch(() => undefined); }, 150);
    }
});

onBeforeUnmount(() => {
    if (clockTimer) window.clearInterval(clockTimer);
    if (refreshTimer) window.clearInterval(refreshTimer);
    document.removeEventListener('visibilitychange', refreshWhenVisible);
    document.removeEventListener('fullscreenchange', updateExpandedState);
});
</script>

<template>
    <Head title="Atendimento do Salão" />

    <v-container fluid :class="tvMode ? 'pa-0' : 'pa-0 px-3 pt-3 pb-4 px-md-7'">
        <ScreenHeader v-if="!tvMode" title="Atendimento do Salão" subtitle="Cantinho Gestão · Visão operacional" icon="mdi-account-group">
            <template #actions>
                <div class="text-h6 font-weight-bold">{{ currentTime }}</div>
                <v-chip color="primary" variant="flat">Evento: Almoço</v-chip>
            </template>
        </ScreenHeader>
        <div ref="queueArea" class="bg-surface overflow-hidden" :class="tvMode ? 'rounded-0' : 'rounded-xl'">
        <v-card :rounded="tvMode ? '0' : 'xl'" color="surface" class="overflow-hidden">
            <div v-if="false" class="d-flex flex-wrap align-center justify-space-between ga-4 px-4 px-md-6 py-2 border-b">
                <div class="d-flex align-center ga-3"><v-icon color="primary" icon="mdi-account-group" size="38" /><div><div class="text-h5 font-weight-bold">Mesas aguardando atendimento</div><div class="text-subtitle-1 text-medium-emphasis">Por ordem de acomodação</div></div></div>
                <div class="d-flex align-center ga-4">
                    <div class="d-none d-md-block text-body-1 text-medium-emphasis"><v-icon icon="mdi-calendar-month-outline" class="mr-2" />{{ currentDate }}</div>
                    <div class="text-h4 font-weight-bold">{{ currentTime }}</div>
                    <v-chip color="primary" variant="flat" size="large">Evento: Almoço</v-chip>
                </div>
            </div>

            <div class="d-flex justify-end px-4 pt-2">
                <v-btn
                    :icon="expanded ? 'mdi-fullscreen-exit' : 'mdi-fullscreen'"
                    variant="text"
                    size="small"
                    :aria-label="expanded ? 'Sair da tela cheia' : 'Expandir fila de atendimento'"
                    @click="toggleExpand"
                />
            </div>

            <div class="px-4 px-md-6 py-1">
                <v-alert
                    v-if="overdueWaiting.length"
                    color="red"
                    variant="tonal"
                    rounded="lg"
                    density="comfortable"
                    class="mb-3"
                    role="alert"
                    aria-live="polite"
                >
                    <template #prepend><v-icon icon="mdi-alert-circle" /></template>
                    <strong>Atenção:</strong>
                    {{ overdueWaiting.length === 1 ? '1 mesa está' : `${overdueWaiting.length} mesas estão` }}
                    aguardando atendimento há 10 minutos ou mais.
                </v-alert>
                <v-row dense>
                    <v-col v-for="(item, index) in waiting" :key="item.id" cols="12" sm="6" md="4" lg="3" xl="2">
                        <v-card rounded="xl" height="100%" class="pa-3 d-flex flex-column" :class="{ 'overdue-pulse': isOverdue(item.seated_at) }" variant="outlined" :border="`${queueBorder(item.seated_at)} md`">
                            <v-chip size="small" :color="queueBorder(item.seated_at)" :variant="elapsedVariant(item.seated_at)" class="align-self-stretch justify-center font-weight-bold mb-4">{{ index + 1 }}º DA FILA</v-chip>
                            <div class="text-center text-high-emphasis"><div class="text-subtitle-1 font-weight-bold text-medium-emphasis">MESA</div><div class="font-weight-black text-white" style="font-size: 5rem !important; line-height: 0.9 !important;">{{ String(item.table).padStart(2, '0') }}</div><div class="text-body-1 font-weight-medium mt-2 text-white"><v-icon icon="mdi-account-multiple-outline" size="20" /> {{ item.people }} pessoas</div></div>
                            <v-sheet rounded="lg" :color="elapsedColor(item.seated_at)" :variant="elapsedVariant(item.seated_at)" class="pa-2 mt-4 text-center"><div class="text-body-2"><v-icon icon="mdi-clock-outline" size="18" /> Tempo de espera</div><div class="text-h5 font-weight-bold">{{ elapsed(item.seated_at) }}</div></v-sheet>
                            <v-btn block color="primary" class="mt-3" prepend-icon="mdi-check-circle-outline" @click="index === 0 ? assume(item.id) : requestPriority(item)">Assumir mesa</v-btn>
                        </v-card>
                    </v-col>
                </v-row>

                <v-card rounded="lg" variant="outlined" class="mt-6 pa-3">
                    <div class="d-flex flex-wrap align-center ga-5 text-white"><span class="font-weight-bold">Legenda - Tempo de espera</span><v-divider vertical /><span><v-icon color="grey" icon="mdi-circle" size="14" /> Até 5 minutos</span><span><v-icon color="warning" icon="mdi-circle" size="14" /> De 5 a 10 minutos</span><span><v-icon color="red" icon="mdi-circle" size="14" /> 10 minutos ou mais</span></div>
                </v-card>

                <v-card v-if="false" rounded="lg" variant="outlined" class="mt-5">
                    <v-card-title class="text-subtitle-1 font-weight-bold text-white">Em atendimento <v-chip size="small" color="info" variant="tonal" class="ml-2">{{ in_service.length }}</v-chip></v-card-title>
                    <v-card-text><v-row dense><v-col v-for="item in in_service" :key="item.id" cols="12" md="6"><v-card variant="tonal" class="pa-3 text-high-emphasis"><div class="d-flex align-center ga-3"><v-icon icon="mdi-table-chair" color="info" size="30" /><div class="flex-grow-1"><div class="font-weight-bold text-white">Mesa {{ String(item.table).padStart(2, '0') }}</div><div class="text-caption text-white">{{ item.people }} pessoas · {{ item.assigned_name || 'Sem responsável' }}</div></div><v-btn size="small" color="success" prepend-icon="mdi-check" @click="complete(item)">Concluir</v-btn></div></v-card></v-col></v-row></v-card-text>
                </v-card>
            </div>
        </v-card>
        </div>
    </v-container>

    <v-dialog v-model="priorityDialog" max-width="440">
        <v-card rounded="xl">
            <v-card-title class="px-5 pt-5">Atender fora da ordem?</v-card-title>
            <v-card-text class="px-5">
                <div class="d-flex align-start ga-3 rounded-lg bg-warning-tonal pa-3">
                    <v-icon color="warning" icon="mdi-alert-circle-outline" />
                    <span>Existe mesa na frente desta. Deseja realmente atender a Mesa {{ priorityAttendance?.table }}?</span>
                </div>
            </v-card-text>
            <v-card-actions class="px-5 pb-5">
                <v-spacer />
                <v-btn variant="text" @click="priorityDialog = false">Cancelar</v-btn>
                <v-btn color="warning" @click="confirmPriority">Continuar</v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>

    <v-dialog v-model="exceptionDialog" max-width="460">
        <v-card rounded="xl">
            <v-card-title class="px-5 pt-5">Assumir fora da ordem</v-card-title>
            <v-card-text class="px-5"><div class="text-body-2 text-medium-emphasis mb-3">Informe o motivo para assumir esta mesa antes das demais.</div><v-textarea v-model="exceptionForm.exception_justification" label="Justificativa" rows="3" variant="outlined" :error-messages="exceptionForm.errors.exception_justification" /></v-card-text>
            <v-card-actions class="px-5 pb-5"><v-spacer /><v-btn variant="text" @click="exceptionDialog = false">Cancelar</v-btn><v-btn color="primary" :loading="exceptionForm.processing" :disabled="!exceptionForm.exception_justification.trim()" @click="confirmException">Confirmar</v-btn></v-card-actions>
        </v-card>
    </v-dialog>
</template>

<style scoped>
@keyframes overdue-pulse {
    0%, 100% {
        box-shadow: 0 0 0 0 rgba(244, 67, 54, 0.1);
    }
    50% {
        box-shadow: 0 0 0 5px rgba(244, 67, 54, 0.22);
    }
}

.overdue-pulse {
    animation: overdue-pulse 2.2s ease-in-out infinite;
}
</style>
