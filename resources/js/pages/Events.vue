<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import ScreenHeader from '@/components/ScreenHeader.vue';

defineOptions({ layout: { breadcrumbs: [{ title: 'Central de eventos', href: '/eventos' }] } });

type EventItem = {
    id: number;
    name: string;
    event_type: string;
    client_name: string;
    tenant_cpf: string | null;
    contact_name: string | null;
    phone: string | null;
    email: string | null;
    event_date: string;
    start_time: string | null;
    end_time: string | null;
    adults_expected: number;
    children_expected: number;
    guests_final: number | null;
    confirmation_deadline: string | null;
    service_mode: string | null;
    space_mode: string | null;
    status: string;
    return_date: string | null;
    contracted_amount: number | null;
    price_per_person: number | null;
    minimum_guests: number | null;
    menu_description: string | null;
    payment_method: string | null;
    beverage_mode: string | null;
    cork_fee: number | null;
    additional_hour_fee: number | null;
    generator_fee: number | null;
    contract_city: string | null;
    contract_date: string | null;
    deposit_amount: number;
    received_amount: number;
    notes: string | null;
};

const props = defineProps<{
    events: EventItem[];
    indicators: { confirmed: number; negotiation: number; awaiting_deposit: number; contracted: number; received: number; balance: number };
    types: string[];
    statuses: string[];
    service_modes: string[];
    space_modes: string[];
}>();

const showDialog = ref(false);
const editing = ref<EventItem | null>(null);
const saving = ref(false);
const formError = ref('');
const search = ref('');
const statusFilter = ref('Todos');
const eventTab = ref('Todos');
const calendarMonth = ref(new Date());
const form = reactive({
    tenant_cpf: '', price_per_person: null as number | null, minimum_guests: null as number | null, menu_description: '', payment_method: '', beverage_mode: '', cork_fee: null as number | null, additional_hour_fee: 200, generator_fee: null as number | null, contract_city: 'Colombo/PR', contract_date: new Date().toISOString().slice(0, 10),
    name: '', event_type: '', client_name: '', contact_name: '', phone: '', email: '', event_date: '', start_time: '', end_time: '',
    adults_expected: 0, children_expected: 0, guests_final: null as number | null, confirmation_deadline: '', service_mode: '', space_mode: '',
    status: 'Solicitação recebida', return_date: '', contracted_amount: null as number | null, deposit_amount: 0, received_amount: 0, notes: '',
});

const filteredEvents = computed(() => props.events.filter((item) => {
    const term = search.value.toLowerCase().trim();
    const matchesSearch = !term || item.name.toLowerCase().includes(term) || item.client_name.toLowerCase().includes(term);
    const matchesStatus = statusFilter.value === 'Todos' || item.status === statusFilter.value;
    const matchesTab = eventTab.value === 'Todos'
        || (eventTab.value === 'Confirmados' && ['Confirmado', 'Em realização', 'Finalizado'].includes(item.status))
        || (eventTab.value === 'Negociação' && ['Solicitação recebida', 'Orçamento enviado', 'Em negociação', 'Aguardando sinal'].includes(item.status));
    return matchesSearch && matchesStatus && matchesTab;
}).sort((a, b) => a.event_date.localeCompare(b.event_date)));

const displayIndicators = computed(() => {
    const active = filteredEvents.value.filter((item) => !['Cancelado', 'Não fechado'].includes(item.status));
    const confirmed = active.filter((item) => ['Confirmado', 'Em realização', 'Finalizado'].includes(item.status));
    const negotiation = active.filter((item) => ['Solicitação recebida', 'Orçamento enviado', 'Em negociação'].includes(item.status));
    const awaitingDeposit = active.filter((item) => item.status === 'Aguardando sinal');
    const sum = (items: EventItem[], field: 'contracted_amount' | 'received_amount') => items.reduce((total, item) => total + Number(item[field] ?? 0), 0);
    return { confirmed: confirmed.length, negotiation: negotiation.length, awaiting_deposit: awaitingDeposit.length, contracted: sum(active, 'contracted_amount'), received: sum(active, 'received_amount'), balance: sum(active, 'contracted_amount') - sum(active, 'received_amount') };
});

const calculatedContractedAmount = computed(() => {
    if (form.price_per_person === null || form.price_per_person === undefined) return null;
    return (Number(form.adults_expected || 0) * Number(form.price_per_person))
        + (Number(form.children_expected || 0) * Number(form.price_per_person) * 0.5);
});

const monthTitle = computed(() => new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' }).format(calendarMonth.value));
const calendarWeeks = computed(() => {
    const year = calendarMonth.value.getFullYear();
    const month = calendarMonth.value.getMonth();
    const firstDay = new Date(year, month, 1).getDay();
    const totalDays = new Date(year, month + 1, 0).getDate();
    const days: Array<{ day: number; date: string } | null> = Array.from({ length: firstDay }, () => null);
    for (let day = 1; day <= totalDays; day += 1) days.push({ day, date: `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}` });
    while (days.length % 7) days.push(null);
    return Array.from({ length: days.length / 7 }, (_, index) => days.slice(index * 7, index * 7 + 7));
});

function money(value: number | null) { return value === null ? 'Não informado' : value.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }); }
function date(value: string | null) { return value ? new Date(`${value}T12:00:00`).toLocaleDateString('pt-BR') : '—'; }
function shortDate(value: string) { return new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short' }).format(new Date(`${value}T12:00:00`)).replace('.', '').toUpperCase(); }
function statusColor(status: string) { return ['Confirmado', 'Em realização', 'Finalizado'].includes(status) ? 'success' : ['Cancelado', 'Não fechado'].includes(status) ? 'error' : status === 'Aguardando sinal' ? 'warning' : 'info'; }
function guests(item: EventItem) { return item.guests_final ?? item.adults_expected + item.children_expected; }
function weekday(value: string) { return new Intl.DateTimeFormat('pt-BR', { weekday: 'long' }).format(new Date(`${value}T12:00:00`)); }
function paymentPercent(item: EventItem) { return item.contracted_amount ? Math.min(100, Math.round((Number(item.received_amount) / Number(item.contracted_amount)) * 100)) : 0; }
function eventForDate(dateValue: string) { return props.events.filter((item) => item.event_date === dateValue); }
function previousMonth() { calendarMonth.value = new Date(calendarMonth.value.getFullYear(), calendarMonth.value.getMonth() - 1, 1); }
function nextMonth() { calendarMonth.value = new Date(calendarMonth.value.getFullYear(), calendarMonth.value.getMonth() + 1, 1); }

function openNew() {
    editing.value = null;
    formError.value = '';
    Object.assign(form, { tenant_cpf: '', price_per_person: null, minimum_guests: null, menu_description: '', payment_method: '', beverage_mode: '', cork_fee: null, additional_hour_fee: 200, generator_fee: null, contract_city: 'Colombo/PR', contract_date: new Date().toISOString().slice(0, 10) });
    Object.assign(form, { name: '', event_type: props.types[0] ?? '', client_name: '', contact_name: '', phone: '', email: '', event_date: '', start_time: '', end_time: '', adults_expected: 0, children_expected: 0, guests_final: null, confirmation_deadline: '', service_mode: '', space_mode: '', status: 'Solicitação recebida', return_date: '', contracted_amount: null, deposit_amount: 0, received_amount: 0, notes: '' });
    showDialog.value = true;
}
function openNewForDate(dateValue: string) {
    openNew();
    form.event_date = dateValue;
}
function openEdit(item: EventItem) {
    editing.value = item;
    formError.value = '';
    Object.assign(form, { tenant_cpf: item.tenant_cpf ?? '', price_per_person: item.price_per_person, minimum_guests: item.minimum_guests, menu_description: item.menu_description ?? '', payment_method: item.payment_method ?? '', beverage_mode: item.beverage_mode ?? '', cork_fee: item.cork_fee, additional_hour_fee: item.additional_hour_fee ?? 200, generator_fee: item.generator_fee, contract_city: item.contract_city ?? 'Colombo/PR', contract_date: item.contract_date ?? new Date().toISOString().slice(0, 10) });
    Object.assign(form, { ...item, contracted_amount: item.contracted_amount, deposit_amount: item.deposit_amount, received_amount: item.received_amount, confirmation_deadline: item.confirmation_deadline ?? '', return_date: item.return_date ?? '', start_time: item.start_time ?? '', end_time: item.end_time ?? '', service_mode: item.service_mode ?? '', space_mode: item.space_mode ?? '', notes: item.notes ?? '' });
    showDialog.value = true;
}
function save() {
    formError.value = '';
    if (!form.name.trim()) { formError.value = 'Informe o nome do evento.'; return; }
    if (!form.client_name.trim()) { formError.value = 'Informe o cliente contratante.'; return; }
    if (!form.event_date) { formError.value = 'Informe a data do evento.'; return; }
    if (calculatedContractedAmount.value !== null) form.contracted_amount = calculatedContractedAmount.value;
    saving.value = true;
    const options = {
        preserveScroll: true,
        onSuccess: () => { showDialog.value = false; editing.value = null; },
        onError: (errors: Record<string, string>) => { formError.value = Object.values(errors)[0] ?? 'Não foi possível salvar o evento. Revise os dados.'; },
        onFinish: () => { saving.value = false; },
    };
    editing.value ? router.put(`/eventos/${editing.value.id}`, form, options) : router.post('/eventos', form, options);
}
function contractUrl() { return editing.value ? `/eventos/${editing.value.id}/contrato` : ''; }
function downloadContract() { if (contractUrl()) window.open(contractUrl(), '_blank', 'noopener,noreferrer'); }
async function shareContract() {
    if (!editing.value) return;
    const phone = (form.phone || '').replace(/\D/g, '');
    const digits = phone ? (phone.startsWith('55') ? phone : `55${phone}`) : '';
    const message = `Olá, ${form.client_name}! Segue o contrato do evento "${form.name}" para o dia ${date(form.event_date)}. O PDF pode ser baixado em: ${window.location.origin}${contractUrl()}`;
    try {
        const response = await fetch(contractUrl(), { credentials: 'same-origin' });
        const blob = await response.blob();
        const file = new File([blob], `contrato-${editing.value.id}.pdf`, { type: 'application/pdf' });
        if (navigator.share && navigator.canShare?.({ files: [file] })) {
            await navigator.share({ files: [file], title: `Contrato - ${form.name}`, text: message });
            return;
        }
    } catch {
        // Em navegadores sem compartilhamento de arquivos, usa o fallback do WhatsApp.
    }
    window.open(`https://wa.me/${digits}?text=${encodeURIComponent(message)}`, '_blank', 'noopener,noreferrer');
}
</script>

<template>
    <v-container fluid class="pa-0 px-3 pt-3 pb-6 px-md-7">
        <ScreenHeader title="Central de eventos" subtitle="Cantinho Gestão · Eventos particulares" icon="mdi-calendar-star">
            <template #actions><v-btn color="primary" prepend-icon="mdi-plus" @click="openNew">Novo evento</v-btn></template>
        </ScreenHeader>

        <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-3">
            <div class="d-flex flex-wrap justify-end ga-2 text-body-2 text-medium-emphasis ml-auto">
                <v-text-field v-model="search" prepend-inner-icon="mdi-magnify" label="Pesquisar evento ou cliente" variant="outlined" density="compact" hide-details clearable width="260" />
                <v-select v-model="statusFilter" :items="['Todos', ...statuses]" label="Situação" variant="outlined" density="compact" hide-details width="190" />
            </div>
        </div>

        <v-row dense class="mb-4">
            <v-col v-for="card in [
                { label: 'Eventos confirmados', value: displayIndicators.confirmed, color: 'text-success' },
                { label: 'Em negociação', value: displayIndicators.negotiation, color: 'text-warning' },
                { label: 'Aguardando sinal', value: displayIndicators.awaiting_deposit, color: 'text-info' },
                { label: 'Valor contratado', value: money(displayIndicators.contracted), color: 'text-high-emphasis' },
                { label: 'Valor recebido', value: money(displayIndicators.received), color: 'text-success' },
                { label: 'Saldo a receber', value: money(displayIndicators.balance), color: 'text-warning' },
            ]" :key="card.label" cols="12" sm="6" md="4" lg="2" class="flex-grow-1">
                <v-card rounded="lg" border class="pa-3 h-100"><div class="text-caption text-medium-emphasis">{{ card.label }}</div><div class="text-h6 font-weight-bold mt-2" :class="card.color">{{ card.value }}</div></v-card>
            </v-col>
        </v-row>

        <v-card rounded="lg" border class="mb-4">
            <v-card-title class="d-flex align-center justify-space-between flex-wrap ga-2"><span class="text-h6">Próximos eventos</span><span class="text-caption text-medium-emphasis">{{ filteredEvents.length }} registros</span></v-card-title>
            <v-card-text class="pt-0">
                <v-btn-toggle v-model="eventTab" color="primary" density="compact" mandatory class="ga-1 mb-3"><v-btn value="Todos">Todos</v-btn><v-btn value="Confirmados">Confirmados</v-btn><v-btn value="Negociação">Negociação</v-btn></v-btn-toggle>
                <v-row dense>
                    <v-col v-for="item in filteredEvents" :key="item.id" cols="12" sm="6" md="4" lg="4">
                        <v-card rounded="lg" variant="tonal" class="pa-3 h-100" min-height="190" border :border-color="statusColor(item.status)" hover @click="openEdit(item)">
                            <div class="d-flex align-start ga-3">
                                <v-sheet rounded="lg" color="surface-variant" border border-color="primary" class="pa-2 text-center flex-shrink-0" min-width="82" min-height="92"><div class="text-subtitle-2 text-primary font-weight-bold text-capitalize">{{ shortDate(item.event_date).split(' ')[1] }}</div><div class="text-h4 font-weight-bold">{{ shortDate(item.event_date).split(' ')[0] }}</div><div class="text-caption text-medium-emphasis text-capitalize">{{ weekday(item.event_date) }}</div></v-sheet>
                                <div class="flex-grow-1 min-width-0"><div class="text-subtitle-1 font-weight-bold text-truncate">{{ item.name }}</div><div class="text-body-2">{{ item.client_name }}</div><div class="text-caption text-medium-emphasis"><v-icon icon="mdi-account-multiple-outline" size="14" /> {{ guests(item) }} pessoas <span class="mx-1">·</span><v-icon icon="mdi-clock-outline" size="14" /> {{ item.start_time || 'Horário a definir' }}</div></div>
                                <div class="d-flex flex-column align-end ga-1"><v-chip size="x-small" :color="statusColor(item.status)" variant="tonal">{{ item.status }}</v-chip><span v-if="item.received_amount > 0 && item.contracted_amount && item.received_amount < item.contracted_amount" class="text-caption text-medium-emphasis">Pagamento parcial</span><v-icon icon="mdi-chevron-right" class="text-medium-emphasis" /></div>
                            </div>
                            <v-divider class="my-3" />
                            <v-row dense><v-col cols="4"><div class="text-caption text-medium-emphasis">Valor total do evento</div><strong class="text-body-1 text-warning">{{ money(item.contracted_amount) }}</strong></v-col><v-col cols="4"><div class="text-caption text-medium-emphasis">Recebido</div><strong class="text-body-1 text-success">{{ money(item.received_amount) }}</strong></v-col><v-col cols="4"><div class="text-caption text-medium-emphasis">A receber</div><strong class="text-body-1 text-warning">{{ money(Math.max(0, Number(item.contracted_amount ?? 0) - Number(item.received_amount))) }}</strong></v-col></v-row>
                            <v-progress-linear :model-value="paymentPercent(item)" color="success" height="6" rounded class="mt-2" /><div class="d-flex justify-space-between text-caption text-medium-emphasis mt-1"><span>{{ paymentPercent(item) }}% recebido</span><span>{{ 100 - paymentPercent(item) }}% pendente</span></div>
                        </v-card>
                    </v-col>
                </v-row>
                <div v-if="!filteredEvents.length" class="pa-8 text-center text-medium-emphasis">Nenhum evento encontrado.</div>
            </v-card-text>
        </v-card>

        <v-card rounded="lg" border>
            <v-card-title class="d-flex align-center justify-space-between"><span class="text-h6">Agenda</span><div class="d-flex align-center ga-1"><v-btn icon="mdi-chevron-left" variant="text" size="small" @click="previousMonth" /><span class="text-subtitle-1 text-capitalize min-width-0">{{ monthTitle }}</span><v-btn icon="mdi-chevron-right" variant="text" size="small" @click="nextMonth" /></div></v-card-title>
            <v-card-text class="pt-0 overflow-x-auto">
                <div class="d-flex ga-1 mb-1"><div v-for="day in ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb']" :key="day" class="flex-grow-1 text-center text-caption text-medium-emphasis">{{ day }}</div></div>
                <div v-for="(week, weekIndex) in calendarWeeks" :key="weekIndex" class="d-flex ga-1 mb-1">
                    <v-sheet v-for="(day, dayIndex) in week" :key="day?.date ?? `${weekIndex}-${dayIndex}`" rounded="lg" color="surface-variant" class="flex-grow-1 pa-2 text-center" min-height="58" :class="day ? 'cursor-pointer' : ''" :title="day ? (eventForDate(day.date).length ? eventForDate(day.date).map((item) => `${item.name} · ${item.client_name} · ${item.start_time || 'horário a definir'} · ${item.status}`).join('\n') : 'Clique para agendar um evento') : ''" @click="day && openNewForDate(day.date)">
                        <template v-if="day"><div class="text-body-2 font-weight-bold">{{ day.day }}</div><v-icon v-if="eventForDate(day.date).length" icon="mdi-circle" size="8" :color="statusColor(eventForDate(day.date)[0].status)" /></template>
                    </v-sheet>
                </div>
                <div class="d-flex flex-wrap ga-4 mt-3 text-caption text-medium-emphasis"><span><v-icon icon="mdi-circle" color="success" size="9" /> Confirmado</span><span><v-icon icon="mdi-circle" color="warning" size="9" /> Em negociação</span><span><v-icon icon="mdi-circle" color="info" size="9" /> Aguardando sinal</span></div>
            </v-card-text>
        </v-card>
    </v-container>

    <v-dialog v-model="showDialog" max-width="1480" width="calc(100% - 24px)">
        <v-card rounded="xl">
            <v-card-title class="d-flex align-center ga-2 pa-2"><v-avatar color="primary" variant="tonal" size="34"><v-icon icon="mdi-calendar-plus" size="20" /></v-avatar><div><div class="text-subtitle-1">{{ editing ? 'Editar evento' : 'Novo evento' }}</div><div class="text-caption text-medium-emphasis">Cadastre os dados principais do evento</div></div></v-card-title>
            <v-divider />
            <v-alert v-if="formError" type="error" variant="tonal" density="compact" class="mx-2 mt-2" closable @click:close="formError = ''">{{ formError }}</v-alert>
            <v-card-text class="pa-2"><v-row dense>
                <v-col cols="12" md="3"><v-text-field v-model="form.name" label="Nome do evento *" variant="outlined" density="compact" autofocus /></v-col>
                <v-col cols="12" md="3"><v-select v-model="form.event_type" :items="types" label="Tipo de evento *" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-select v-model="form.status" :items="statuses" label="Situação *" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model="form.client_name" label="Cliente contratante *" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model="form.tenant_cpf" label="CPF do locatário" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model="form.contact_name" label="Responsável" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model="form.phone" label="WhatsApp" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model="form.event_date" label="Data do evento *" type="date" variant="outlined" density="compact" /></v-col>
                <v-col cols="6" md="3"><v-text-field v-model="form.start_time" label="Início" type="time" variant="outlined" density="compact" /></v-col>
                <v-col cols="6" md="3"><v-text-field v-model="form.end_time" label="Término" type="time" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model.number="form.adults_expected" label="Adultos" type="number" min="0" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model.number="form.children_expected" label="Crianças" type="number" min="0" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-select v-model="form.service_mode" :items="service_modes" label="Modalidade" clearable variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-select v-model="form.space_mode" :items="space_modes" label="Espaço" clearable variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model="form.confirmation_deadline" label="Prazo para confirmação" type="date" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model.number="form.price_per_person" label="Valor por pessoa/prato" prefix="R$" type="number" min="0" step="0.01" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field :model-value="calculatedContractedAmount ?? form.contracted_amount" label="Valor contratado" prepend-inner-icon="mdi-calculator-variant-outline" prefix="R$" type="number" min="0" step="0.01" variant="outlined" density="compact" :readonly="calculatedContractedAmount !== null" hint="Calculado automaticamente ou informe manualmente" persistent-hint @update:model-value="form.contracted_amount = Number($event) || null" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model.number="form.deposit_amount" label="Sinal previsto" type="number" min="0" step="0.01" prefix="R$" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model.number="form.received_amount" label="Valor recebido" type="number" min="0" step="0.01" prefix="R$" variant="outlined" density="compact" /></v-col>
                <v-col cols="12"><v-expansion-panels variant="accordion"><v-expansion-panel title="Dados opcionais para o contrato"><v-container class="pa-3"><v-row dense>
                <v-col cols="12" md="3"><v-text-field v-model.number="form.minimum_guests" label="Quantidade mínima" type="number" min="0" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="6"><v-text-field v-model="form.payment_method" label="Forma de pagamento" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="6"><v-text-field v-model="form.beverage_mode" label="Bebidas / taxa de rolha" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model.number="form.cork_fee" label="Taxa de rolha" type="number" min="0" step="0.01" prefix="R$" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="3"><v-text-field v-model.number="form.additional_hour_fee" label="Hora adicional" type="number" min="0" step="0.01" prefix="R$" variant="outlined" density="compact" /></v-col>
                <v-col cols="12" md="8"><v-textarea v-model="form.menu_description" label="Cardápio e serviços inclusos" rows="2" variant="outlined" density="compact" /></v-col>
                <v-col cols="12"><v-textarea v-model="form.notes" label="Observações" rows="2" variant="outlined" density="compact" /></v-col>
                </v-row></v-container></v-expansion-panel></v-expansion-panels></v-col>
            </v-row></v-card-text>
            <v-divider /><v-card-actions class="pa-2"><v-btn v-if="editing" variant="tonal" prepend-icon="mdi-file-pdf-box" @click="downloadContract">Gerar contrato PDF</v-btn><v-btn v-if="editing" variant="tonal" color="success" prepend-icon="mdi-whatsapp" @click="shareContract">Enviar WhatsApp</v-btn><v-spacer /><v-btn variant="text" @click="showDialog = false">Cancelar</v-btn><v-btn color="primary" :loading="saving" prepend-icon="mdi-content-save-outline" @click="save">Salvar evento</v-btn></v-card-actions>
        </v-card>
    </v-dialog>
</template>
