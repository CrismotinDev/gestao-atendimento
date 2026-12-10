<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import ScreenHeader from '@/components/ScreenHeader.vue';

defineOptions({ layout: { breadcrumbs: [{ title: 'Compras', href: '/compras' }] } });

type Item = { id: number; product_name: string; quantity: number; unit: string; category: string | null; unit_price: number | null; notes: string | null; status: 'Pendente' | 'Comprado'; purchased_at: string | null };
type ListSummary = { id: number; name: string; planned_date: string | null; event: string | null; notes: string | null; status: string; items_count: number; pending_items_count: number; estimated_total: number | null };
type ActiveList = ListSummary & { items: Item[] };

const props = defineProps<{ lists: ListSummary[]; active_list: ActiveList | null; units: string[]; categories: string[] }>();
const search = ref('');
const statusFilter = ref('Todos');
const categoryFilter = ref('Todas');
const showListDialog = ref(false);
const showEditItemDialog = ref(false);
const showDuplicateDialog = ref(false);
const editingItem = ref<Item | null>(null);
const editingList = ref(false);
const saving = ref(false);
const sharePendingOnly = ref(true);
const sharePrices = ref(true);
const whatsapp = ref('');

const listForm = reactive({ name: '', planned_date: '', event: '', notes: '' });
const itemForm = reactive({ product_name: '', quantity: 1, unit: 'un', category: '', unit_price: null as number | null, notes: '', status: 'Pendente' });
const duplicateForm = reactive({ name: '', planned_date: '', copy_prices: true });

const items = computed(() => props.active_list?.items ?? []);
const filteredItems = computed(() => items.value.filter((item) => {
    const term = search.value.trim().toLowerCase();
    return (!term || item.product_name.toLowerCase().includes(term))
        && (statusFilter.value === 'Todos' || item.status === statusFilter.value)
        && (categoryFilter.value === 'Todas' || item.category === categoryFilter.value);
}));
const metrics = computed(() => ({
    pending: items.value.filter((item) => item.status === 'Pendente').length,
    bought: items.value.filter((item) => item.status === 'Comprado').length,
    pendingValue: items.value.filter((item) => item.status === 'Pendente' && item.unit_price !== null).reduce((total, item) => total + item.quantity * (item.unit_price ?? 0), 0),
    withoutPrice: items.value.filter((item) => item.unit_price === null).length,
}));
const shareItems = computed(() => items.value.filter((item) => item.status === 'Comprado'));
const allSelected = computed(() => items.value.length > 0 && items.value.every((item) => item.status === 'Comprado'));
const shareMessage = computed(() => {
    if (!props.active_list) return '';
    const lines = ['🛒 *LISTA DE COMPRAS — CANTINHO DA COSTELA*', '', `*${props.active_list.name}*`, ''];
    shareItems.value.forEach((item, index) => {
        let line = `${index + 1}. ${item.product_name} — ${item.quantity} ${item.unit}`;
        if (sharePrices.value) line += item.unit_price === null ? ' — preço não informado' : ` — ${money(item.quantity * item.unit_price)}`;
        lines.push(line);
    });
    if (sharePrices.value) lines.push('', `Total estimado: ${money(shareItems.value.filter((item) => item.unit_price !== null).reduce((total, item) => total + item.quantity * (item.unit_price ?? 0), 0))}`, `${shareItems.value.filter((item) => item.unit_price === null).length} itens sem preço informado.`);
    return lines.join('\n');
});

function money(value: number | null) { return value === null ? 'Preço não informado' : new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value); }
function itemTotal(item: Item) { return item.unit_price === null ? null : item.quantity * item.unit_price; }
function selectList(id: number) { router.get('/compras', { list: id }, { preserveScroll: true }); }
function newList() { Object.assign(listForm, { name: '', planned_date: '', event: '', notes: '' }); editingList.value = false; showListDialog.value = true; }
function editList() { if (!props.active_list) return; Object.assign(listForm, { name: props.active_list.name, planned_date: props.active_list.planned_date ?? '', event: props.active_list.event ?? '', notes: props.active_list.notes ?? '' }); editingList.value = true; showListDialog.value = true; }
function saveList() { if (!listForm.name.trim()) return; saving.value = true; const options = { preserveScroll: true, onFinish: () => { saving.value = false; showListDialog.value = false; } }; editingList.value && props.active_list ? router.put(`/compras/${props.active_list.id}`, listForm, options) : router.post('/compras', listForm, options); }
function resetItem() { Object.assign(itemForm, { product_name: '', quantity: 1, unit: props.units[2] ?? 'un', category: '', unit_price: null, notes: '', status: 'Pendente' }); }
function addItem() { if (!props.active_list || !itemForm.product_name.trim() || Number(itemForm.quantity) <= 0) return; saving.value = true; router.post(`/compras/${props.active_list.id}/itens`, itemForm, { only: ['active_list'], preserveScroll: true, onSuccess: resetItem, onFinish: () => { saving.value = false; } }); }
function editItem(item: Item) { Object.assign(itemForm, { product_name: item.product_name, quantity: item.quantity, unit: item.unit, category: item.category ?? '', unit_price: item.unit_price, notes: item.notes ?? '', status: item.status }); editingItem.value = item; showEditItemDialog.value = true; }
function saveEditedItem() { if (!props.active_list || !editingItem.value) return; router.put(`/compras/${props.active_list.id}/itens/${editingItem.value.id}`, itemForm, { only: ['active_list'], preserveScroll: true, onFinish: () => { showEditItemDialog.value = false; } }); }
function toggleBought(item: Item) { if (props.active_list) router.put(`/compras/${props.active_list.id}/itens/${item.id}`, { ...item, status: item.status === 'Comprado' ? 'Pendente' : 'Comprado' }, { only: ['active_list'], preserveScroll: true }); }
function toggleAll(value: boolean | null) { if (props.active_list) router.post(`/compras/${props.active_list.id}/itens/todos`, { status: value ? 'Comprado' : 'Pendente' }, { only: ['active_list'], preserveScroll: true }); }
function removeItem(item: Item) { if (props.active_list && window.confirm(`Excluir ${item.product_name}?`)) router.delete(`/compras/${props.active_list.id}/itens/${item.id}`, { preserveScroll: true }); }
function removeList() { if (props.active_list && window.confirm('Excluir esta lista e todos os produtos?')) router.delete(`/compras/${props.active_list.id}`); }
function completeList(status: 'Concluída' | 'Cancelada') { if (props.active_list) router.post(`/compras/${props.active_list.id}/concluir`, { status }, { preserveScroll: true }); }
function duplicateList() { if (props.active_list) router.post(`/compras/${props.active_list.id}/duplicar`, duplicateForm, { onFinish: () => { showDuplicateDialog.value = false; } }); }
function openDuplicate() { if (props.active_list) { Object.assign(duplicateForm, { name: `${props.active_list.name} (cópia)`, planned_date: props.active_list.planned_date ?? '', copy_prices: true }); showDuplicateDialog.value = true; } }
function formatPhone(value: string) { const digits = value.replace(/\D/g, '').slice(0, 11); if (digits.length <= 2) return digits; if (digits.length <= 7) return `(${digits.slice(0, 2)}) ${digits.slice(2)}`; return `(${digits.slice(0, 2)}) ${digits.length === 11 ? digits.slice(2, 7) : digits.slice(2, 6)}-${digits.length === 11 ? digits.slice(7) : digits.slice(6)}`; }
function phoneDigits() { let digits = whatsapp.value.replace(/\D/g, ''); if (digits.startsWith('0')) digits = digits.slice(1); return digits.startsWith('55') ? digits : `55${digits}`; }
function openWhatsApp() { window.open(`https://wa.me/${phoneDigits()}?text=${encodeURIComponent(shareMessage.value)}`, '_blank', 'noopener,noreferrer'); }
function downloadPdf() { if (!props.active_list || !shareItems.value.length) return; const params = new URLSearchParams(); shareItems.value.forEach((item) => params.append('items[]', String(item.id))); window.open(`/compras/${props.active_list.id}/pdf?${params.toString()}`, '_blank', 'noopener,noreferrer'); }
async function copyMessage() { await navigator.clipboard.writeText(shareMessage.value); }
watch(() => props.active_list?.id, resetItem);
</script>

<template>
    <v-container fluid class="purchases-page pa-0 px-3 pt-3 pb-4 px-md-7">
        <ScreenHeader title="Compras" subtitle="Cantinho Gestão · Lista de compras" icon="mdi-cart-outline"><template #actions><v-select v-if="lists.length" :model-value="active_list?.id" :items="lists" item-title="name" item-value="id" label="Lista" variant="outlined" density="compact" hide-details class="list-selector" @update:model-value="selectList" /><v-btn v-if="active_list" icon="mdi-pencil-outline" size="small" variant="text" aria-label="Editar lista" @click="editList" /><v-btn v-if="active_list" icon="mdi-content-copy" size="small" variant="text" aria-label="Duplicar lista" @click="openDuplicate" /><v-btn v-if="active_list?.status === 'Aberta'" icon="mdi-check" size="small" color="success" variant="text" aria-label="Finalizar lista" @click="completeList('Concluída')" /><v-btn v-if="active_list" icon="mdi-delete-outline" size="small" color="error" variant="text" aria-label="Excluir lista" @click="removeList" /><v-btn size="small" color="primary" prepend-icon="mdi-plus" @click="newList">Nova lista</v-btn></template></ScreenHeader>

        <div v-if="active_list" class="purchase-content">
            <div class="metrics-grid"><v-card rounded="lg" border><v-card-text><span>Itens pendentes</span><strong class="orange">{{ metrics.pending }}</strong></v-card-text></v-card><v-card rounded="lg" border><v-card-text><span>Comprados</span><strong class="green">{{ metrics.bought }}</strong></v-card-text></v-card><v-card rounded="lg" border><v-card-text><span>Valor estimado pendente</span><strong>{{ money(metrics.pendingValue) }}</strong><small>{{ metrics.withoutPrice }} itens sem preço</small></v-card-text></v-card></div>

            <v-card rounded="lg" class="quick-add" border><v-card-title>Adicionar produto</v-card-title><v-card-text><v-text-field v-model="itemForm.product_name" label="Nome do produto *" placeholder="Ex.: Costela, arroz, detergente..." variant="outlined" density="comfortable" @keyup.enter="addItem" /><div class="quick-grid"><v-text-field v-model.number="itemForm.quantity" label="Quantidade *" type="number" min="0.001" step="0.001" variant="outlined" density="comfortable" /><v-select v-model="itemForm.unit" :items="units" label="Unidade" variant="outlined" density="comfortable" /><v-text-field v-model.number="itemForm.unit_price" label="Preço unitário (R$)" placeholder="Opcional" type="number" min="0" step="0.01" variant="outlined" density="comfortable" /></div><v-btn block color="primary" variant="tonal" :loading="saving" prepend-icon="mdi-plus" @click="addItem">Adicionar à lista</v-btn></v-card-text></v-card>


            <v-card rounded="lg" border class="share-card"><v-card-title><v-icon icon="mdi-whatsapp" color="success" class="mr-2" />Compartilhar lista de compras</v-card-title><v-card-text class="share-layout"><v-text-field class="share-phone" :model-value="whatsapp" label="WhatsApp do responsável" placeholder="(41) 99999-9999" variant="outlined" density="comfortable" @update:model-value="whatsapp = formatPhone($event)" /><div class="share-options share-price-option"><v-radio-group v-model="sharePendingOnly" inline hide-details><v-radio :value="true" label="Somente pendentes" /><v-radio :value="false" label="Todos os itens" /></v-radio-group><v-checkbox v-model="sharePrices" label="Incluir preços" hide-details /></div><div class="share-actions share-inline-actions"><v-btn block color="success" variant="tonal" prepend-icon="mdi-whatsapp" :disabled="!phoneDigits() || !shareItems.length" @click="openWhatsApp">Enviar lista pelo WhatsApp</v-btn><v-btn block variant="outlined" prepend-icon="mdi-file-pdf-box" :disabled="!shareItems.length" @click="downloadPdf">Gerar PDF</v-btn><v-btn block variant="outlined" prepend-icon="mdi-content-copy" @click="copyMessage">Copiar lista</v-btn></div><div class="message-preview"><div class="preview-title"><v-icon icon="mdi-whatsapp" color="success" /> Prévia da mensagem</div><pre>{{ shareMessage }}</pre></div></v-card-text></v-card>
        </div>
        <v-card v-else class="empty-list" rounded="lg" border><v-card-text><v-icon icon="mdi-cart-outline" color="primary" size="48" /><div class="text-h6 mt-3">Crie sua primeira lista de compras</div><v-btn color="primary" class="mt-4" @click="newList">Nova lista</v-btn></v-card-text></v-card>

        <v-dialog v-model="showListDialog" max-width="560"><v-card><v-card-title>{{ editingList ? 'Editar lista' : 'Nova lista de compras' }}</v-card-title><v-card-text class="d-grid ga-3"><v-text-field v-model="listForm.name" label="Nome da lista *" variant="outlined" autofocus /><v-text-field v-model="listForm.planned_date" label="Data prevista" type="date" variant="outlined" /><v-text-field v-model="listForm.event" label="Evento relacionado" variant="outlined" /><v-textarea v-model="listForm.notes" label="Observação" rows="3" variant="outlined" /></v-card-text><v-card-actions><v-spacer /><v-btn @click="showListDialog = false">Cancelar</v-btn><v-btn color="primary" :loading="saving" @click="saveList">Salvar</v-btn></v-card-actions></v-card></v-dialog>
        <v-dialog v-model="showEditItemDialog" max-width="600"><v-card><v-card-title>Editar produto</v-card-title><v-card-text class="d-grid ga-3"><v-text-field v-model="itemForm.product_name" label="Nome do produto *" variant="outlined" /><div class="quick-grid"><v-text-field v-model.number="itemForm.quantity" label="Quantidade *" type="number" min="0.001" step="0.001" variant="outlined" /><v-select v-model="itemForm.unit" :items="units" label="Unidade" variant="outlined" /><v-text-field v-model.number="itemForm.unit_price" label="Preço unitário" type="number" min="0" step="0.01" variant="outlined" /></div><v-select v-model="itemForm.category" :items="categories" label="Categoria" clearable variant="outlined" /><v-textarea v-model="itemForm.notes" label="Observação" rows="2" variant="outlined" /></v-card-text><v-card-actions><v-spacer /><v-btn @click="showEditItemDialog = false">Cancelar</v-btn><v-btn color="primary" @click="saveEditedItem">Salvar</v-btn></v-card-actions></v-card></v-dialog>
        <v-dialog v-model="showDuplicateDialog" max-width="500"><v-card><v-card-title>Duplicar lista</v-card-title><v-card-text class="d-grid ga-3"><v-text-field v-model="duplicateForm.name" label="Nome da nova lista *" variant="outlined" /><v-text-field v-model="duplicateForm.planned_date" label="Nova data prevista" type="date" variant="outlined" /><v-checkbox v-model="duplicateForm.copy_prices" label="Copiar preços informados" hide-details /></v-card-text><v-card-actions><v-spacer /><v-btn @click="showDuplicateDialog = false">Cancelar</v-btn><v-btn color="primary" @click="duplicateList">Duplicar</v-btn></v-card-actions></v-card></v-dialog>
        <v-card rounded="lg" border class="purchase-table-card"><v-card-title class="d-flex align-center justify-space-between"><span>Lista de compras</span><span class="text-caption text-medium-emphasis">{{ items.length }} produtos</span></v-card-title><v-card-text><div class="list-toolbar"><div class="filter-pills"><v-btn v-for="filter in ['Todos', 'Pendente', 'Comprado']" :key="`table-filter-${filter}`" size="small" :variant="statusFilter === filter ? 'flat' : 'text'" :color="statusFilter === filter ? 'primary' : undefined" @click="statusFilter = filter">{{ filter === 'Todos' ? 'Todas' : filter === 'Pendente' ? 'Pendentes' : 'Comprados' }}</v-btn></div><v-text-field v-model="search" prepend-inner-icon="mdi-magnify" placeholder="Pesquisar produto" variant="outlined" density="compact" hide-details class="search-field" /></div><div class="table-wrap"><table class="purchase-table"><thead><tr><th class="check-column">Comprar</th><th>Descrição</th><th>Quantidade</th><th>Preço unitário</th><th>Valor total</th><th>Situação</th><th class="actions-column">Ações</th></tr></thead><tbody><tr v-for="item in filteredItems" :key="`purchase-table-${item.id}`"><td class="check-column"><v-checkbox-btn :model-value="item.status === 'Comprado'" color="success" @update:model-value="toggleBought(item)" /></td><td class="description-cell"><strong :class="{ done: item.status === 'Comprado' }">{{ item.product_name }}</strong><small v-if="item.category">{{ item.category }}</small><small v-if="item.notes">{{ item.notes }}</small></td><td class="quantity-cell">{{ item.quantity }} {{ item.unit }}</td><td>{{ item.unit_price !== null ? money(item.unit_price) : 'Preço não informado' }}</td><td class="total-cell">{{ item.unit_price !== null ? money(itemTotal(item)) : '—' }}</td><td><v-chip size="small" :color="item.status === 'Comprado' ? 'success' : 'warning'" variant="tonal">{{ item.status }}</v-chip></td><td class="actions-cell"><v-btn icon="mdi-pencil-outline" size="small" variant="text" aria-label="Editar" @click="editItem(item)" /><v-btn icon="mdi-delete-outline" size="small" color="error" variant="text" aria-label="Excluir" @click="removeItem(item)" /></td></tr><tr v-if="!filteredItems.length"><td colspan="7" class="empty-row">Nenhum produto encontrado.</td></tr></tbody></table></div></v-card-text></v-card>
        <div class="select-all-control"><v-checkbox-btn :model-value="allSelected" color="primary" @update:model-value="toggleAll" /><span>Selecionar todos os itens visíveis</span></div>
    </v-container>
</template>

<style scoped>
.purchases-page { min-height: calc(100vh - 64px); width: 100%; }.prototype-heading { align-items: center; background: #101927; border-radius: 16px; display: flex; gap: 10px; margin-bottom: 14px; padding: 10px 14px; }.cart-logo { align-items: center; background: #f0782a; border-radius: 10px; color: #fff; display: flex; height: 42px; justify-content: center; width: 42px; }.prototype-heading h1 { font-size: 20px; margin: 0; }.prototype-heading p { color: #b6c0ce; font-size: 12px; margin: 2px 0 0; }.list-selector { max-width: 240px; }.purchase-content { display: grid; gap: 12px; width: 100%; }.metrics-grid { display: grid; gap: 8px; grid-template-columns: repeat(3, 1fr); }.metrics-grid .v-card { background: #1d2a3d !important; }.metrics-grid .v-card-text { display: flex; flex-direction: column; gap: 5px; min-height: 92px; }.metrics-grid span { color: #d5dce6; font-size: 13px; }.metrics-grid strong { font-size: 21px; }.metrics-grid small { color: #d5dce6; font-size: 11px; margin-top: auto; }.orange { color: #ffb15c; }.green { color: #75d29c; }.quick-add { background: #1d2a3d !important; }.quick-add .v-card-title { font-size: 16px; }.quick-grid { display: grid; gap: 8px; grid-template-columns: 1fr 1fr 1fr; }.list-toolbar { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; justify-content: space-between; margin-bottom: 10px; }.filter-pills { display: flex; gap: 2px; }.search-field { max-width: 200px; }.category-field { max-width: 180px; }.item-list { display: grid; gap: 8px; }.item-row { align-items: center; background: #1d2a3d; border-radius: 9px; display: grid; gap: 8px; grid-template-columns: 36px minmax(0, 1fr) auto 32px 32px; min-height: 62px; padding: 8px 10px; }.item-main { display: flex; flex-direction: column; gap: 3px; min-width: 0; }.item-main strong { font-size: 14px; }.item-main span { color: #d5dce6; font-size: 12px; }.item-main .done { color: #8f9bad; text-decoration: line-through; }.item-value { align-items: flex-end; display: flex; flex-direction: column; gap: 4px; font-size: 14px; font-weight: 600; white-space: nowrap; }.empty-row, .empty-list { color: #b6c0ce; padding: 28px; text-align: center; }.share-card { background: #101927 !important; }.share-card .v-card-title { font-size: 16px; }.share-options { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; }.share-options :deep(.v-input) { margin: 0; }.share-actions { display: grid; gap: 8px; grid-template-columns: 1fr 1fr; }.message-preview { background: #006b59; border-radius: 10px; color: #fff; margin-top: 14px; padding: 12px; }.preview-title { align-items: center; display: flex; font-size: 14px; font-weight: 700; gap: 7px; }.message-preview pre { font-family: inherit; font-size: 12px; line-height: 1.55; margin: 10px 0 0; white-space: pre-wrap; }
@media (max-width: 800px) { .prototype-heading { flex-wrap: wrap; }.list-selector { flex: 1; max-width: none; }.quick-grid, .metrics-grid { grid-template-columns: 1fr; }.list-toolbar { align-items: stretch; flex-direction: column; }.search-field, .category-field { max-width: none; width: 100%; }.item-row { grid-template-columns: 34px minmax(0, 1fr) auto 30px 30px; }.item-value { font-size: 12px; }.share-actions { grid-template-columns: 1fr; } }
.purchases-page { box-sizing: border-box; max-width: none !important; min-height: 100vh; width: 100% !important; }
.purchase-content { margin: 0; max-width: none !important; width: 100% !important; }
.item-list { width: 100%; }
.item-list::before { color: #9eacbf; content: 'Status     Descrição                                      Quantidade / preço                 Total e situação                 Ações'; display: block; font-size: 11px; font-weight: 700; letter-spacing: .02em; padding: 0 10px 7px 58px; }
.item-row { box-sizing: border-box; grid-template-columns: 48px minmax(280px, 1fr) 180px 40px 40px; min-width: 0; width: 100%; }
.item-main { min-width: 0; }
.item-main strong, .item-main span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.item-value { min-width: 150px; }
@media (max-width: 800px) { .item-list::before { display: none; }.item-row { grid-template-columns: 34px minmax(0, 1fr) auto 30px 30px; }.item-value { min-width: 0; } }
.purchases-page { display: flex; flex-direction: column; gap: 12px; }
.prototype-heading { order: 1; }
.purchase-content { display: contents; }
.metrics-grid { display: none !important; }
.items-card { display: none !important; }
.quick-add { order: 3; width: 100%; }
.select-all-control { align-items: center; display: flex; height: 0; order: 4; padding: 0; position: relative; transform: translate(26px, 108px); z-index: 5; }
.select-all-control span { display: none; }
.purchase-table thead .check-column { font-size: 0; }
.select-all-control :deep(.v-selection-control) { min-height: 24px; }
.purchase-table-card { order: 5; width: 100%; }
.share-card { order: 99; }
.table-wrap { overflow-x: auto; width: 100%; }
.purchase-table { border-collapse: separate; border-spacing: 0 6px; min-width: 860px; width: 100%; }
.purchase-table th { color: #9eacbf; font-size: 11px; font-weight: 700; padding: 0 12px 5px; text-align: left; white-space: nowrap; }
.purchase-table td { background: #1d2a3d; color: #e6ebf2; font-size: 13px; padding: 10px 12px; vertical-align: middle; }
.purchase-table td:first-child { border-radius: 9px 0 0 9px; }
.purchase-table td:last-child { border-radius: 0 9px 9px 0; }
.purchase-table .check-column { text-align: center; width: 72px; }
.purchase-table .description-cell { min-width: 240px; }
.description-cell strong, .description-cell small { display: block; }
.description-cell strong { font-size: 14px; }
.description-cell small { color: #9eacbf; font-size: 11px; margin-top: 3px; }
.description-cell .done { color: #8f9bad; text-decoration: line-through; }
.purchase-table .quantity-cell { white-space: nowrap; }
.purchase-table .total-cell { font-weight: 700; white-space: nowrap; }
.purchase-table .actions-column, .purchase-table .actions-cell { text-align: center; width: 92px; }
.purchase-table .empty-row { color: #b6c0ce; padding: 28px; text-align: center; }
.quick-add .v-card-text { align-items: center; display: grid; gap: 8px; grid-template-columns: minmax(260px, 2fr) minmax(110px, .7fr) minmax(130px, 1fr) minmax(150px, 1fr) auto; }
.quick-add .v-card-text > .v-text-field { margin: 0; }
.quick-add .quick-grid { display: contents; }
.quick-add .quick-grid > * { min-width: 0; }
.quick-add .v-btn { align-self: start; min-width: 150px; margin-top: 0; width: auto !important; }
.prototype-heading, .metrics-grid .v-card, .quick-add, .purchase-table-card, .share-card { border-radius: 18px !important; }
.quick-add :deep(.v-field), .purchase-table-card :deep(.v-field), .share-card :deep(.v-field), .quick-add :deep(.v-btn), .purchase-table-card :deep(.v-btn), .share-card :deep(.v-btn) { border-radius: 12px !important; }
.purchase-table td:first-child { border-radius: 12px 0 0 12px; }
.purchase-table td:last-child { border-radius: 0 12px 12px 0; }
.purchase-table { border-spacing: 0; }
.purchase-table thead th { border-bottom: 1px solid #3c4d64; padding-bottom: 12px; }
.purchase-table tbody tr { transition: background .15s ease; }
.purchase-table tbody tr:hover td { background: #263650; }
.purchase-table tbody td { border-bottom: 1px solid #35465e; line-height: 1.2; padding-bottom: 6px; padding-top: 6px; }
.purchase-table tbody tr:last-child td { border-bottom: 0; }
.purchase-table th:not(:last-child), .purchase-table td:not(:last-child) { border-right: 1px solid rgba(92, 111, 137, .24); }
.purchase-table :deep(.v-selection-control) { min-height: 30px; }
.purchase-table :deep(.v-btn) { height: 30px !important; width: 30px !important; }
.share-options :deep(.v-radio-group) { display: none; }
@media (max-width: 800px) { .purchase-table { min-width: 760px; }.purchase-table th, .purchase-table td { padding-left: 8px; padding-right: 8px; } }
@media (max-width: 900px) { .quick-add .v-card-text { grid-template-columns: 1fr 1fr; }.quick-add .v-card-text > .v-text-field:first-child { grid-column: 1 / -1; }.quick-add .quick-grid { display: contents; }.quick-add .v-btn { width: 100% !important; } }
.prototype-heading, .quick-add, .purchase-table-card, .share-card { background: #182437 !important; border-radius: 9px !important; }
.quick-add :deep(.v-card-title), .purchase-table-card :deep(.v-card-title), .share-card :deep(.v-card-title) { font-size: 14px; font-weight: 600; padding: 12px; }
.quick-add :deep(.v-card-text), .purchase-table-card :deep(.v-card-text), .share-card :deep(.v-card-text) { padding: 0 12px 12px; }
.quick-add :deep(.v-field), .purchase-table-card :deep(.v-field), .share-card :deep(.v-field), .quick-add :deep(.v-btn), .purchase-table-card :deep(.v-btn), .share-card :deep(.v-btn) { border-radius: 8px !important; }
.list-toolbar .search-field { margin-left: auto; max-width: 180px; width: 100%; }
@media (max-width: 800px) { .list-toolbar .search-field { margin-left: 0; max-width: none; } }
.share-layout { align-items: center; display: grid; gap: 8px; grid-template-columns: minmax(240px, 1.25fr) auto minmax(420px, 2fr); }
.share-layout .share-phone { margin: 0; }
.share-layout .share-options { flex-wrap: nowrap; }
.share-layout .share-actions { gap: 8px; grid-template-columns: repeat(3, minmax(0, 1fr)); }
.share-layout .message-preview { grid-column: 1 / -1; margin-top: 4px; }
@media (max-width: 1000px) { .share-layout { grid-template-columns: 1fr; }.share-layout .share-options { justify-content: flex-start; }.share-layout .share-actions { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 700px) { .share-layout .share-actions { grid-template-columns: 1fr; } }
.purchases-page { box-sizing: border-box; }
.monitor-heading { align-items: center; border-bottom: 1px solid #29384b; display: flex; gap: 14px; margin-bottom: 16px; min-height: 60px; padding: 4px 0 14px; }
.brand-mark { align-items: center; background: #ec732d; border-radius: 8px; color: #fff; display: flex; height: 42px; justify-content: center; width: 42px; }
.brand-mark .v-icon { color: #fff; font-size: 24px; }
.monitor-heading h1 { font-size: 20px; line-height: 1.1; margin: 0; }
.monitor-heading p { color: #b6c0ce; font-size: 12px; margin: 2px 0 0; }
@media (max-width: 800px) { .monitor-heading { flex-wrap: wrap; }.monitor-heading .list-selector { flex: 1; max-width: none; } }
</style>
