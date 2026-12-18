<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted } from 'vue';
import ScreenHeader from '@/components/ScreenHeader.vue';

defineOptions({ layout: { breadcrumbs: [{ title: 'Dashboard', href: '/dashboard' }] } });

type Indicator = { people_in_salon: number; people_to_arrive: number; people_waiting: number; average_order_time: number | null; waiting: number; in_service: number };
type Movement = { label: string; attended: number; arrivals: number };
type Upcoming = { time: string; people: number };

const props = defineProps<{
    indicators: Indicator;
    hourly_movement: Movement[];
    occupancy: { occupied: number; reserved: number; available: number; total: number };
    situation: { waiting_tables: number; in_service: number; average_order_time: number | null; longest_wait: number };
    upcoming: Upcoming[];
}>();

const occupancyPercent = computed(() => props.occupancy.total ? Math.round((props.occupancy.occupied / props.occupancy.total) * 100) : 0);
const chartMax = computed(() => Math.max(...props.hourly_movement.flatMap((item) => [item.attended, item.arrivals]), 1));

let refreshTimer: ReturnType<typeof setInterval> | undefined;

function refreshDashboard() {
    router.reload({
        only: ['indicators', 'hourly_movement', 'occupancy', 'situation', 'upcoming'],
    });
}

onMounted(() => {
    refreshTimer = setInterval(refreshDashboard, 5000);
});

onBeforeUnmount(() => {
    if (refreshTimer) clearInterval(refreshTimer);
});

function duration(seconds: number | null) {
    if (seconds === null) return '—';
    return `${Math.floor(seconds / 60)}min ${String(seconds % 60).padStart(2, '0')}s`;
}
</script>

<template>
    <v-container fluid class="dashboard-page app-page-container">
        <ScreenHeader title="Monitoramento do Restaurante" subtitle="Cantinho Gestão · Visão operacional" icon="mdi-check">
            <template #actions>
                <span class="text-h6 font-weight-bold">{{ new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }) }}</span>
            </template>
        </ScreenHeader>

        <div class="metric-grid">
            <div class="metric metric-green"><v-icon icon="mdi-account-group-outline" /><strong>{{ indicators.people_in_salon }}</strong><span>Pessoas no salão</span></div>
            <div class="metric metric-blue"><v-icon icon="mdi-calendar-outline" /><strong>{{ indicators.people_to_arrive }}</strong><span>Pessoas a chegar</span></div>
            <div class="metric metric-orange"><v-icon icon="mdi-clock-time-four-outline" /><strong>{{ indicators.people_waiting }}</strong><span>Pessoas na fila</span></div>
            <div class="metric metric-purple"><v-icon icon="mdi-table-chair" /><strong>{{ indicators.waiting }}</strong><span>Mesas aguardando atendimento</span></div>
            <div class="metric metric-red"><v-icon icon="mdi-table-chair" /><strong>{{ occupancy.occupied }}/{{ occupancy.total }}</strong><span>Mesas ocupadas</span></div>
            <div class="metric metric-green"><v-icon icon="mdi-table-furniture" /><strong>{{ occupancy.available }}</strong><span>Mesas disponíveis</span></div>
        </div>

        <section class="panel occupancy-panel">
            <div class="section-title"><h2>Ocupação do salão</h2><span>{{ occupancy.occupied }} de {{ occupancy.total }} mesas ocupadas</span></div>
            <div class="occupancy-value">{{ occupancyPercent }}%</div>
            <div class="occupancy-bar"><i class="occupied" :style="{ width: `${(occupancy.occupied / Math.max(occupancy.total, 1)) * 100}%` }" /><i class="reserved" :style="{ width: `${(occupancy.reserved / Math.max(occupancy.total, 1)) * 100}%` }" /><i class="available" :style="{ width: `${(occupancy.available / Math.max(occupancy.total, 1)) * 100}%` }" /></div>
            <div class="legend"><span class="red">● {{ occupancy.occupied }} ocupadas</span><span class="blue">● {{ occupancy.reserved }} reservadas</span><span class="green">● {{ occupancy.available }} livres</span></div>
        </section>

        <div class="two-columns">
            <section class="panel situation"><h2>Situação do atendimento</h2><div class="stat-line"><span>Mesas aguardando garçom</span><strong class="orange">{{ situation.waiting_tables.toString().padStart(2, '0') }}</strong></div><div class="stat-line"><span>Atendimentos em andamento</span><strong class="blue">{{ situation.in_service.toString().padStart(2, '0') }}</strong></div><div class="stat-line"><span>Tempo médio até o aceite</span><strong class="green">{{ duration(situation.average_order_time) }}</strong></div><div class="stat-line"><span>Maior tempo de espera atual</span><strong class="red">{{ situation.longest_wait }}min</strong></div></section>
            <section class="panel arrivals"><h2>Próximas chegadas</h2><div v-if="upcoming.length"><div v-for="item in upcoming" :key="item.time" class="arrival-line"><span>{{ item.time }}</span><strong>{{ item.people }}</strong><span>pessoas</span></div><p>{{ indicators.people_to_arrive }} pessoas com reservas a chegar.</p></div><p v-else class="empty-state">Nenhuma chegada prevista para hoje.</p></section>
        </div>

        <section class="panel chart-panel"><h2>Movimento por horário</h2><div class="chart-legend"><span class="orange">• Pessoas acomodadas</span><span class="blue">• Reservas a chegar</span></div><div class="chart"><v-tooltip v-for="item in hourly_movement" :key="item.label" location="top"><template #activator="{ props: tooltipProps }"><div v-bind="tooltipProps" class="chart-column"><div class="bars"><i class="bar attended" :style="{ height: `${(item.attended / chartMax) * 100}%` }" /><i class="bar arrivals-bar" :style="{ height: `${(item.arrivals / chartMax) * 100}%` }" /></div><span>{{ item.label }}</span></div></template><div class="chart-tooltip"><strong>{{ item.label }}</strong><span>Pessoas acomodadas: {{ item.attended }}</span><span>Reservas a chegar: {{ item.arrivals }}</span></div></v-tooltip></div></section>

        <section v-if="situation.waiting_tables > 0 || situation.longest_wait >= 12" class="alert-panel"><h2><v-icon icon="mdi-alert-outline" /> Alertas operacionais</h2><p v-if="situation.waiting_tables > 0">{{ situation.waiting_tables }} mesa(s) aguardando atendimento.</p><p v-if="situation.longest_wait >= 12">Há atendimento aguardando há {{ situation.longest_wait }} minutos.</p></section>
    </v-container>
</template>

<style scoped>
.dashboard-page { width: 100%; color: #f5f7fb; }
.monitor-heading { align-items: center; border-bottom: 1px solid #29384b; display: flex; gap: 14px; margin-bottom: 16px; min-height: 60px; padding: 4px 0 14px; }
.brand-mark { align-items: center; background: #ec732d; border-radius: 8px; display: flex; height: 42px; justify-content: center; width: 42px; }.brand-mark .v-icon { color: white; font-size: 24px; }
.monitor-heading h1 { font-size: 20px; line-height: 1.1; margin: 0; }.monitor-heading p { color: #b6c0ce; font-size: 12px; margin: 2px 0 0; }.monitor-heading time { font-size: 18px; font-weight: 700; margin-left: auto; }
.metric-grid { display: grid; gap: 8px; grid-template-columns: repeat(6, minmax(0, 1fr)); margin-bottom: 12px; }.metric { background: #1d2a3d; border-radius: 11px; display: flex; flex-direction: column; gap: 8px; min-height: 128px; padding: 14px; }.metric .v-icon { font-size: 25px; }.metric strong { font-size: 30px; line-height: 1.1; }.metric span { color: #dce2eb; font-size: 15px; }.metric-green { color: #75d29c; }.metric-blue { color: #75a5e6; }.metric-orange { color: #ffb15c; }.metric-red { color: #f38176; }.metric-purple { color: #c49aef; }
.panel { background: #182437; border-radius: 9px; padding: 12px; }.panel h2, .alert-panel h2 { font-size: 14px; margin: 0 0 12px; }.occupancy-panel { margin-bottom: 8px; }.section-title { align-items: center; display: flex; justify-content: space-between; }.section-title span { color: #dce2eb; font-size: 12px; }.occupancy-value { font-size: 21px; font-weight: 700; margin: 4px 0 8px; }.occupancy-bar { background: #314257; border-radius: 8px; display: flex; height: 10px; overflow: hidden; }.occupancy-bar i { display: block; }.occupied { background: #e66a6b; }.reserved { background: #6396dd; }.available { background: #55ad7f; }.legend, .chart-legend { display: flex; gap: 14px; margin-top: 8px; }.legend span, .chart-legend span { font-size: 10px; }.red { color: #f38176; }.blue { color: #75a5e6; }.green { color: #75d29c; }.orange { color: #ffb15c; }
.two-columns { display: grid; gap: 8px; grid-template-columns: 1fr 1fr; margin-bottom: 8px; }.stat-line { border-bottom: 1px solid #344255; display: flex; flex-direction: column; gap: 3px; padding: 8px 0; }.stat-line span { color: #dce2eb; font-size: 12px; }.stat-line strong { font-size: 17px; }.arrival-line { align-items: center; border-bottom: 1px solid #344255; display: grid; grid-template-columns: 1fr auto auto; gap: 8px; padding: 10px 0; }.arrival-line span { color: #b6c0ce; font-size: 12px; }.arrival-line strong { color: #8eb6ed; font-size: 13px; }.arrivals p { color: #dce2eb; font-size: 11px; margin: 14px 0 0; }.empty-state { color: #b6c0ce !important; margin-top: 24px !important; }
.chart-panel { min-height: 220px; margin-bottom: 8px; }.chart { align-items: end; display: flex; gap: 24px; height: 145px; justify-content: space-around; margin-top: 12px; padding: 0 12px; }.chart-column { align-items: center; display: flex; flex: 1; flex-direction: column; height: 100%; justify-content: end; }.bars { align-items: end; display: flex; gap: 3px; height: 100%; }.bar { border-radius: 5px 5px 2px 2px; display: block; min-height: 4px; width: 28px; }.attended { background: #ee8b4b; }.arrivals-bar { background: #6396dd; }.chart-column > span { color: #b6c0ce; font-size: 12px; margin-top: 9px; }
.chart-tooltip { display: flex; flex-direction: column; gap: 4px; font-size: 12px; }.chart-tooltip strong { color: #fff; font-size: 13px; }
.alert-panel { background: #3c252a; border: 1px solid #a84e54; border-radius: 9px; padding: 10px; }.alert-panel h2 { color: #f2c6c7; }.alert-panel p { color: #f5d0b8; font-size: 11px; margin: 5px 0; }
.metric { background: rgba(29, 42, 61, 0.45); border: 1px solid rgba(59, 72, 92, 0.75); border-radius: 12px; min-height: 84px; padding: 10px; }.metric .v-icon { font-size: 20px; }.metric strong { font-size: 22px; line-height: 1; }.metric span { font-size: 12px; }
@media (max-width: 1100px) { .metric-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 700px) { .metric-grid, .two-columns { grid-template-columns: 1fr; }.chart { gap: 6px; padding: 0; }.bar { width: 17px; }.section-title { align-items: flex-start; flex-direction: column; gap: 4px; } }
</style>
