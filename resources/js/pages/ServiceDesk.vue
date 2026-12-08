<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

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

const now = ref(Date.now());
const exceptionDialog = ref(false);
const exceptionAttendance = ref<Attendance | null>(null);
const exceptionForm = useForm({ exception_justification: '' });
const assignments = reactive<Record<number, number | null>>({});
let clockTimer: number | undefined;
let refreshTimer: number | undefined;

const staffOptions = computed(() => props.staff.map((person) => ({ title: person.name, value: person.id })));
const currentDate = computed(() => new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: '2-digit', month: 'long' }).format(new Date(now.value)));
const currentTime = computed(() => new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit' }).format(new Date(now.value)));

watch(() => props.in_service, (items) => items.forEach((item) => { assignments[item.id] = item.assigned_to; }), { immediate: true });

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

function queueBorder(value: string | null) {
    return elapsedColor(value);
}

function elapsedVariant(value: string | null) {
    return elapsedColor(value) === 'red' ? 'flat' : 'tonal';
}

function assume(id: number, exceptionJustification?: string) {
    router.post(`/primeiros-atendimentos/${id}/assumir`, { exception_justification: exceptionJustification }, { preserveScroll: true });
}

function openException(item: Attendance) {
    exceptionAttendance.value = item;
    exceptionForm.reset();
    exceptionForm.clearErrors();
    exceptionDialog.value = true;
}

function confirmException() {
    if (!exceptionAttendance.value || !exceptionForm.exception_justification.trim()) return;
    exceptionForm.post(`/primeiros-atendimentos/${exceptionAttendance.value.id}/assumir`, {
        preserveScroll: true,
        onSuccess: () => { exceptionDialog.value = false; exceptionAttendance.value = null; exceptionForm.reset(); },
    });
}

function complete(item: Attendance) {
    router.post(`/primeiros-atendimentos/${item.id}/concluir`, {}, { preserveScroll: true });
}

function assign(item: Attendance) {
    const assignedTo = assignments[item.id];
    if (!assignedTo) return;
    router.post(`/primeiros-atendimentos/${item.id}/atribuir`, { assigned_to: assignedTo }, { preserveScroll: true });
}

onMounted(() => {
    clockTimer = window.setInterval(() => { now.value = Date.now(); }, 30000);
    refreshTimer = window.setInterval(() => { router.reload({ only: ['waiting', 'in_service', 'indicators'] }); }, 15000);
});

onBeforeUnmount(() => {
    if (clockTimer) window.clearInterval(clockTimer);
    if (refreshTimer) window.clearInterval(refreshTimer);
});
</script>

<template>
    <Head title="Atendimento do Salão" />

    <v-container fluid class="pa-3 pa-md-5">
        <v-card rounded="xl" color="surface" class="overflow-hidden">
            <div class="d-flex flex-wrap align-center justify-space-between ga-4 px-4 px-md-6 py-2 border-b">
                <div class="d-flex align-center ga-3"><v-icon color="primary" icon="mdi-account-group" size="38" /><div><div class="text-h5 font-weight-bold">Mesas aguardando atendimento</div><div class="text-subtitle-1 text-medium-emphasis">Por ordem de acomodação</div></div></div>
                <div class="d-flex align-center ga-4">
                    <div class="d-none d-md-block text-body-1 text-medium-emphasis"><v-icon icon="mdi-calendar-month-outline" class="mr-2" />{{ currentDate }}</div>
                    <div class="text-h4 font-weight-bold">{{ currentTime }}</div>
                    <v-chip color="primary" variant="flat" size="large">Evento: Almoço</v-chip>
                </div>
            </div>

            <div class="px-4 px-md-6 py-1">
                <v-row dense>
                    <v-col v-for="(item, index) in waiting" :key="item.id" cols="12" sm="6" md="4" lg="3" xl="2">
                        <v-card rounded="xl" height="100%" class="pa-3 d-flex flex-column" variant="outlined" :border="`${queueBorder(item.seated_at)} md`">
                            <v-chip size="small" :color="queueBorder(item.seated_at)" :variant="elapsedVariant(item.seated_at)" class="align-self-stretch justify-center font-weight-bold mb-4">{{ index + 1 }}º DA FILA</v-chip>
                            <div class="text-center text-high-emphasis"><div class="text-subtitle-1 font-weight-bold text-medium-emphasis">MESA</div><div class="font-weight-black text-white" style="font-size: 5rem !important; line-height: 0.9 !important;">{{ String(item.table).padStart(2, '0') }}</div><div class="text-body-1 font-weight-medium mt-2 text-white"><v-icon icon="mdi-account-multiple-outline" size="20" /> {{ item.people }} pessoas</div></div>
                            <v-sheet rounded="lg" :color="elapsedColor(item.seated_at)" :variant="elapsedVariant(item.seated_at)" class="pa-2 mt-4 text-center"><div class="text-body-2"><v-icon icon="mdi-clock-outline" size="18" /> Tempo de espera</div><div class="text-h5 font-weight-bold">{{ elapsed(item.seated_at) }}</div></v-sheet>
                            <v-btn block color="primary" class="mt-3" prepend-icon="mdi-check-circle-outline" @click="index === 0 ? assume(item.id) : openException(item)">Assumir mesa</v-btn>
                        </v-card>
                    </v-col>
                </v-row>

                <v-card rounded="lg" variant="outlined" class="mt-6 pa-3">
                    <div class="d-flex flex-wrap align-center ga-5 text-white"><span class="font-weight-bold">Legenda - Tempo de espera</span><v-divider vertical /><span><v-icon color="grey" icon="mdi-circle" size="14" /> Até 5 minutos</span><span><v-icon color="warning" icon="mdi-circle" size="14" /> De 5 a 10 minutos</span><span><v-icon color="red" icon="mdi-circle" size="14" /> 10 minutos ou mais</span></div>
                </v-card>

                <v-card v-if="in_service.length" rounded="lg" variant="outlined" class="mt-5">
                    <v-card-title class="text-subtitle-1 font-weight-bold text-white">Em atendimento <v-chip size="small" color="info" variant="tonal" class="ml-2">{{ in_service.length }}</v-chip></v-card-title>
                    <v-card-text><v-row dense><v-col v-for="item in in_service" :key="item.id" cols="12" md="6"><v-card variant="tonal" class="pa-3 text-high-emphasis"><div class="d-flex align-center ga-3"><v-icon icon="mdi-table-chair" color="info" size="30" /><div class="flex-grow-1"><div class="font-weight-bold text-white">Mesa {{ String(item.table).padStart(2, '0') }}</div><div class="text-caption text-white">{{ item.people }} pessoas · {{ item.assigned_name || 'Sem responsável' }}</div></div><v-btn size="small" color="success" prepend-icon="mdi-check" @click="complete(item)">Concluir</v-btn></div></v-card></v-col></v-row></v-card-text>
                </v-card>
            </div>
        </v-card>
    </v-container>

    <v-dialog v-model="exceptionDialog" max-width="460">
        <v-card rounded="xl">
            <v-card-title class="px-5 pt-5">Assumir fora da ordem</v-card-title>
            <v-card-text class="px-5"><div class="text-body-2 text-medium-emphasis mb-3">Informe o motivo para assumir esta mesa antes das demais.</div><v-textarea v-model="exceptionForm.exception_justification" label="Justificativa" rows="3" variant="outlined" :error-messages="exceptionForm.errors.exception_justification" /></v-card-text>
            <v-card-actions class="px-5 pb-5"><v-spacer /><v-btn variant="text" @click="exceptionDialog = false">Cancelar</v-btn><v-btn color="primary" :loading="exceptionForm.processing" :disabled="!exceptionForm.exception_justification.trim()" @click="confirmException">Confirmar</v-btn></v-card-actions>
        </v-card>
    </v-dialog>
</template>
