<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, reactive, ref, watch } from "vue";
import ScreenHeader from "@/components/ScreenHeader.vue";

defineOptions({
    layout: {
        breadcrumbs: [{ title: "Despesas", href: "/financeiro/despesas" }],
    },
});

type Category = { id: number; name: string; active?: boolean };
type Expense = {
    id: number;
    description: string;
    category_id: number;
    category: string | null;
    expense_type: string;
    amount: number;
    expense_date: string;
    due_date: string | null;
    paid_at: string | null;
    event: string | null;
    supplier: string | null;
    payment_method: string | null;
    status: string;
    notes: string | null;
    include_in_totals: boolean;
};
type Indicators = {
    total: number;
    lunch: number;
    fixed: number;
    other: number;
    paid: number;
    pending: number;
    overdue: number;
};
type ActiveEmployee = { id: number; full_name: string; primary_role: string; daily_rate: number | null };

const props = defineProps<{
    expenses: Expense[];
    indicators: Indicators;
    categories: Category[];
    all_categories: Category[];
    events: string[];
    types: string[];
    payment_methods: string[];
    active_employees: ActiveEmployee[];
    filters: Record<string, string | number | null>;
}>();
const today = new Date().toISOString().slice(0, 10);
const showExpenseDialog = ref(false);
const showCategoryDialog = ref(false);
const showDailyDialog = ref(false);
const editing = ref<Expense | null>(null);
const paymentTarget = ref<Expense | null>(null);
const deleteTarget = ref<Expense | null>(null);
const saving = ref(false);
const categoryEditing = ref<Category | null>(null);
const selectedEmployeeIds = ref<number[]>([]);
const dailySearch = ref('');
const expenseForm = reactive({
    description: "",
    category_id: null as number | null,
    expense_type: "Outras",
    amount: null as number | null,
    expense_date: today,
    due_date: "",
    event: "",
    supplier: "",
    payment_method: "",
    notes: "",
});
const paymentForm = reactive({ paid_at: today, payment_method: "" });
const categoryForm = reactive({ name: "" });
const selectedEmployees = computed(() => props.active_employees.filter((employee) => selectedEmployeeIds.value.includes(employee.id)));
const dailyTotal = computed(() => selectedEmployees.value.reduce((total, employee) => total + Number(employee.daily_rate ?? 0), 0));
const employeesWithoutRate = computed(() => selectedEmployees.value.filter((employee) => employee.daily_rate === null).length);
const filteredDailyEmployees = computed(() => {
    const query = dailySearch.value.trim().toLocaleLowerCase();
    if (!query) return props.active_employees;

    return props.active_employees.filter((employee) =>
        `${employee.full_name} ${employee.primary_role}`.toLocaleLowerCase().includes(query),
    );
});
const employeeCategory = computed(() => props.categories.find((category) => category.name === "Funcionários"));
watch(() => expenseForm.expense_type, (type, previousType) => {
    if (editing.value) return;
    if (type === "Fixa" && previousType !== undefined) expenseForm.due_date = "";
    if (type !== "Fixa" && previousType === "Fixa") expenseForm.due_date = today;
});
const filters = reactive({
    start_date: String(props.filters.start_date ?? today),
    end_date: String(props.filters.end_date ?? today),
    event: String(props.filters.event ?? ""),
    category_id: props.filters.category_id
        ? Number(props.filters.category_id)
        : (null as number | null),
    expense_type: String(props.filters.expense_type ?? ""),
    status: String(props.filters.status ?? ""),
    payment_method: String(props.filters.payment_method ?? ""),
    search: String(props.filters.search ?? ""),
});

const headers = [
    { title: "Contabilizar", key: "include_in_totals", sortable: false },
    { title: "Descrição", key: "description" },
    { title: "Tipo de despesa", key: "expense_type" },
    { title: "Evento", key: "event" },
    { title: "Data", key: "expense_date" },
    { title: "Vencimento", key: "due_date" },
    { title: "Valor", key: "amount", align: "end" as const },
    { title: "Situação", key: "status" },
    { title: "Ações", key: "actions", sortable: false, align: "end" as const },
];

const totalLabel = computed(
    () =>
        `R$ ${displayIndicators.value.total.toLocaleString("pt-BR", { minimumFractionDigits: 2 })}`,
);
const tableSearch = ref("");
const expenseTypeTab = ref("Todos");
const includeOverrides = reactive<Record<number, boolean>>({});
const itemIncluded = (item: Expense) => includeOverrides[item.id] ?? item.include_in_totals;
const expensesForDisplay = computed(() => {
    const included = props.expenses.filter((item) => itemIncluded(item) && item.status !== "Cancelado");
    return expenseTypeTab.value === "Todos"
        ? included
        : included.filter((item) => item.expense_type === expenseTypeTab.value);
});
const displayIndicators = computed(() => {
    const sum = (items: Expense[]) => items.reduce((total, item) => total + Number(item.amount), 0);
    return {
        total: sum(expensesForDisplay.value),
        lunch: sum(expensesForDisplay.value.filter((item) => item.expense_type === "Almoço ou evento")),
        fixed: sum(expensesForDisplay.value.filter((item) => item.expense_type === "Fixa")),
        other: sum(expensesForDisplay.value.filter((item) => item.expense_type === "Outras")),
        paid: sum(expensesForDisplay.value.filter((item) => item.status === "Pago")),
        pending: sum(expensesForDisplay.value.filter((item) => item.status === "Pendente")),
        overdue: sum(expensesForDisplay.value.filter((item) => item.status === "Vencido")),
    };
});
const visibleExpenses = computed(() =>
    expenseTypeTab.value === "Todos"
        ? props.expenses
        : props.expenses.filter(
              (expense) => expense.expense_type === expenseTypeTab.value,
          ),
);
function money(value: number) {
    return value.toLocaleString("pt-BR", {
        style: "currency",
        currency: "BRL",
    });
}
function percentage(value: number) {
    return displayIndicators.value.total > 0
        ? Math.round((value / displayIndicators.value.total) * 100)
        : 0;
}
function date(value: string | null) {
    return value
        ? new Date(`${value}T12:00:00`).toLocaleDateString("pt-BR")
        : "—";
}
function statusColor(status: string) {
    return status === "Pago"
        ? "success"
        : status === "Vencido"
          ? "error"
          : status === "Cancelado"
            ? "grey"
            : "warning";
}
function applyFilters() {
    router.get(
        "/financeiro/despesas",
        Object.fromEntries(
            Object.entries(filters).filter(
                ([, value]) => value !== "" && value !== null,
            ),
        ),
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
function clearFilters() {
    Object.assign(filters, {
        start_date: "",
        end_date: "",
        event: "",
        category_id: null,
        expense_type: "",
        status: "",
        payment_method: "",
        search: "",
    });
    applyFilters();
}
function openNew() {
    editing.value = null;
    Object.assign(expenseForm, {
        description: "",
        category_id: null,
        expense_type: "Outras",
        amount: null,
        expense_date: today,
        due_date: today,
        event: "",
        supplier: "",
        payment_method: "",
        notes: "",
    });
    showExpenseDialog.value = true;
}
function openDailyExpense() {
    selectedEmployeeIds.value = [];
    dailySearch.value = '';
    showDailyDialog.value = true;
}
function selectAllEmployees() {
    selectedEmployeeIds.value = props.active_employees.map((employee) => employee.id);
}
function clearEmployeeSelection() {
    selectedEmployeeIds.value = [];
}
function toggleEmployee(id: number) {
    selectedEmployeeIds.value = selectedEmployeeIds.value.includes(id)
        ? selectedEmployeeIds.value.filter((selectedId) => selectedId !== id)
        : [...selectedEmployeeIds.value, id];
}
function useDailyExpense() {
    if (!selectedEmployees.value.length) return;
    const names = selectedEmployees.value.map((employee) => employee.full_name).join(", ");
    openNew();
    Object.assign(expenseForm, {
        description: "Diárias da equipe",
        category_id: employeeCategory.value?.id ?? null,
        expense_type: "Almoço ou evento",
        amount: dailyTotal.value,
        notes: `Funcionários incluídos: ${names}. Valores calculados pelas diárias padrão vigentes.`,
    });
    showDailyDialog.value = false;
}
function openEdit(item: Expense) {
    editing.value = item;
    Object.assign(expenseForm, {
        description: item.description,
        category_id: item.category_id,
        expense_type: item.expense_type,
        amount: item.amount,
        expense_date: item.expense_date,
        due_date: item.due_date ?? "",
        event: item.event ?? "",
        supplier: item.supplier ?? "",
        payment_method: item.payment_method ?? "",
        notes: item.notes ?? "",
    });
    showExpenseDialog.value = true;
}
function saveExpense() {
    if (!expenseForm.description.trim() || !expenseForm.amount) return;
    saving.value = true;
    const options = {
        preserveScroll: true,
        onFinish: () => {
            saving.value = false;
            showExpenseDialog.value = false;
            editing.value = null;
        },
    };
    editing.value
        ? router.put(
              `/financeiro/despesas/${editing.value.id}`,
              expenseForm,
              options,
          )
        : router.post("/financeiro/despesas", expenseForm, options);
}
function openPayment(item: Expense) {
    paymentTarget.value = item;
    Object.assign(paymentForm, {
        paid_at: today,
        payment_method: item.payment_method ?? "",
    });
}
function markPaid() {
    if (!paymentTarget.value || !paymentForm.payment_method) return;
    router.post(
        `/financeiro/despesas/${paymentTarget.value.id}/pagar`,
        paymentForm,
        {
            preserveScroll: true,
            onFinish: () => {
                paymentTarget.value = null;
            },
        },
    );
}
function toggleTotals(item: Expense) {
    const nextValue = !itemIncluded(item);
    includeOverrides[item.id] = nextValue;
    router.post(`/financeiro/despesas/${item.id}/contabilizar`, {}, {
        preserveState: true,
        preserveScroll: true,
        onError: () => { includeOverrides[item.id] = !nextValue; },
        onSuccess: () => { delete includeOverrides[item.id]; },
    });
}
function cancelExpense(item: Expense) {
    if (window.confirm(`Cancelar a despesa "${item.description}"?`))
        router.post(
            `/financeiro/despesas/${item.id}/cancelar`,
            {},
            { preserveScroll: true },
        );
}
function requestDelete(item: Expense) {
    deleteTarget.value = item;
}
function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/financeiro/despesas/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
function saveCategory() {
    if (!categoryForm.name.trim()) return;
    categoryEditing.value
        ? router.put(
              `/financeiro/categorias/${categoryEditing.value.id}`,
              categoryForm,
              {
                  onFinish: () => {
                      showCategoryDialog.value = false;
                  },
              },
          )
        : router.post("/financeiro/categorias", categoryForm, {
              onFinish: () => {
                  showCategoryDialog.value = false;
              },
          });
}
function editCategory(category: Category) {
    categoryEditing.value = category;
    categoryForm.name = category.name;
    showCategoryDialog.value = true;
}
function newCategory() {
    categoryEditing.value = null;
    categoryForm.name = "";
    showCategoryDialog.value = true;
}
function removeCategory(category: Category) {
    if (window.confirm(`Excluir a categoria "${category.name}"?`))
        router.delete(`/financeiro/categorias/${category.id}`);
}
</script>

<template>
    <v-defaults-provider
        :defaults="{
            VTextField: { rounded: 'lg', density: 'comfortable' },
            VSelect: { rounded: 'lg', density: 'comfortable' },
            VTextarea: { rounded: 'lg', density: 'comfortable' },
            VDataTable: { hover: true, density: 'comfortable' },
        }"
    >
        <v-container fluid class="app-page-container">
            <ScreenHeader
                title="Controle de despesas"
                subtitle="Cantinho Gestão · Financeiro"
                icon="mdi-wallet-outline"
            >
                <template #actions
                    ><div class="d-flex flex-wrap ga-2">
                        <v-btn
                            variant="tonal"
                            color="primary"
                            prepend-icon="mdi-account-cash-outline"
                            :disabled="!active_employees.length"
                            @click="openDailyExpense"
                            >Adicionar diárias</v-btn
                        ><v-btn
                            color="primary"
                            prepend-icon="mdi-plus"
                            @click="openNew"
                            >Nova despesa</v-btn
                    ></div></template
                >
            </ScreenHeader>

            <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3">
                <div class="text-body-2 text-medium-emphasis">Visualização financeira</div>
                <v-btn-toggle v-model="expenseTypeTab" color="primary" density="compact" mandatory class="ga-1">
                    <v-btn value="Todos">Todos</v-btn>
                    <v-btn value="Almoço ou evento">Almoço</v-btn>
                    <v-btn value="Fixa">Fixas</v-btn>
                    <v-btn value="Outras">Outras</v-btn>
                </v-btn-toggle>
            </div>

            <v-row dense class="mb-3">
                <v-col
                    v-for="card in [
                        {
                            label: 'Total de despesas',
                            value: totalLabel,
                            color: 'text-high-emphasis',
                        },
                        {
                            label: 'Despesas do almoço',
                            value: money(displayIndicators.lunch),
                            color: 'text-orange',
                        },
                        {
                            label: 'Despesas fixas',
                            value: money(displayIndicators.fixed),
                            color: 'text-info',
                        },
                        {
                            label: 'Outras despesas',
                            value: money(displayIndicators.other),
                            color: 'text-deep-purple-lighten-2',
                        },
                        {
                            label: 'Total pago',
                            value: money(displayIndicators.paid),
                            color: 'text-success',
                        },
                        {
                            label: 'Total pendente',
                            value: money(displayIndicators.pending),
                            color: 'text-warning',
                        },
                        {
                            label: 'Total vencido',
                            value: money(displayIndicators.overdue),
                            color: 'text-error',
                        },
                    ]"
                    :key="card.label"
                    cols="12"
                    sm="6"
                    md="auto"
                    class="flex-grow-1"
                >
                    <v-card rounded="lg" border class="pa-3 h-100"
                        ><div class="text-caption text-medium-emphasis">
                            {{ card.label }}
                        </div>
                        <div
                            class="text-h6 font-weight-bold mt-1"
                            :class="card.color"
                        >
                            {{ card.value }}
                        </div></v-card
                    >
                </v-col>
            </v-row>

            <v-card rounded="lg" border class="mb-3">
                <v-card-title class="text-subtitle-1 font-weight-bold">Distribuição das despesas</v-card-title>
                <v-card-text class="pt-0">
                    <div v-for="distribution in [{ label: 'Despesas do almoço', value: displayIndicators.lunch, color: 'primary' }, { label: 'Despesas fixas', value: displayIndicators.fixed, color: 'info' }, { label: 'Outras despesas', value: displayIndicators.other, color: 'deep-purple-lighten-2' }]" :key="distribution.label" class="mb-3">
                        <div class="d-flex justify-space-between text-body-2 mb-1">
                            <span>{{ distribution.label }}</span>
                            <strong>{{ money(distribution.value) }}</strong>
                        </div>
                        <v-progress-linear :model-value="percentage(distribution.value)" :color="distribution.color" height="8" rounded />
                    </div>
                </v-card-text>
            </v-card>

            <!-- Filtros removidos nesta etapa. -->
            <!--
        <v-card rounded="lg" border class="mb-3">
            <v-card-title class="text-subtitle-1">Filtros</v-card-title>
            <v-card-text><v-row dense align="center"><v-col cols="12" md="2"><v-text-field v-model="filters.start_date" type="date" label="De" density="compact" variant="outlined" hide-details /></v-col><v-col cols="12" md="2"><v-text-field v-model="filters.end_date" type="date" label="Até" density="compact" variant="outlined" hide-details /></v-col><v-col cols="12" sm="6" md="2"><v-select v-model="filters.expense_type" :items="types" label="Tipo" clearable density="compact" variant="outlined" hide-details /></v-col><v-col cols="12" sm="6" md="2"><v-select v-model="filters.category_id" :items="categories" item-title="name" item-value="id" label="Categoria" clearable density="compact" variant="outlined" hide-details /></v-col><v-col cols="12" sm="6" md="2"><v-select v-model="filters.status" :items="['Pendente', 'Pago', 'Vencido', 'Cancelado']" label="Situação" clearable density="compact" variant="outlined" hide-details /></v-col><v-col cols="12" sm="6" md="2"><v-text-field v-model="filters.search" label="Pesquisar descrição" prepend-inner-icon="mdi-magnify" density="compact" variant="outlined" hide-details @keyup.enter="applyFilters" /></v-col></v-row><v-row dense class="mt-2"><v-col cols="12" sm="6" md="4"><v-select v-model="filters.event" :items="events" label="Evento" clearable density="compact" variant="outlined" hide-details /></v-col><v-col cols="12" sm="6" md="4"><v-select v-model="filters.payment_method" :items="payment_methods" label="Forma de pagamento" clearable density="compact" variant="outlined" hide-details /></v-col></v-row><div class="d-flex justify-end ga-2 mt-3"><v-btn variant="text" @click="clearFilters">Limpar</v-btn><v-btn color="primary" prepend-icon="mdi-filter-outline" @click="applyFilters">Aplicar filtros</v-btn></div></v-card-text>
        </v-card>
        -->

            <v-card rounded="lg" border
                ><v-card-title
                    class="d-flex align-center justify-space-between flex-wrap ga-3"
                    ><div class="d-flex align-center ga-2">
                        <v-icon color="primary" size="20"
                            >mdi-format-list-bulleted</v-icon
                        ><span class="text-subtitle-1 font-weight-bold"
                            >Lançamentos</span
                        ><v-chip size="small" variant="tonal"
                            >{{ visibleExpenses.length }} registros</v-chip
                        >
                    </div>
                    <v-text-field
                        v-model="tableSearch"
                        label="Pesquisar lançamentos"
                        prepend-inner-icon="mdi-magnify"
                        density="compact"
                        variant="outlined"
                        hide-details
                        clearable
                        class="flex-grow-1"
                        max-width="360" /></v-card-title
                ><v-data-table
                    :headers="headers"
                    :items="visibleExpenses"
                    :items-per-page="10"
                    density="comfortable"
                    ><template #item.include_in_totals="{ item }"
                        ><v-tooltip :text="itemIncluded(item) ? 'Retirar dos totais' : 'Incluir nos totais'"><template #activator="{ props: tooltipProps }"><v-checkbox-btn v-bind="tooltipProps" :model-value="itemIncluded(item)" :disabled="item.status === 'Cancelado'" color="primary" @click.stop="toggleTotals(item)" /></template></v-tooltip></template
                    ><template #item.expense_type="{ item }"
                        ><v-chip
                            size="small"
                            variant="tonal"
                            :color="
                                item.expense_type === 'Almoço ou evento'
                                    ? 'orange'
                                    : item.expense_type === 'Fixa'
                                      ? 'info'
                                      : 'deep-purple-lighten-2'
                            "
                            >{{ item.expense_type }}</v-chip
                        ></template
                    ><template #item.expense_date="{ item }">{{
                        date(item.expense_date)
                    }}</template
                    ><template #item.due_date="{ item }">{{
                        date(item.due_date)
                    }}</template
                    ><template #item.amount="{ item }"
                        ><strong>{{ money(item.amount) }}</strong></template
                    ><template #item.status="{ item }"
                        ><v-chip
                            size="small"
                            :color="statusColor(item.status)"
                            variant="tonal"
                            >{{ item.status }}</v-chip
                        ></template
                    ><template #item.actions="{ item }"
                        ><div class="d-flex justify-end ga-1">
                            <v-btn
                                icon="mdi-pencil-outline"
                                size="small"
                                variant="text"
                                :disabled="item.status === 'Cancelado'"
                                @click="openEdit(item)"
                            /><v-btn
                                v-if="
                                    item.status !== 'Pago' &&
                                    item.status !== 'Cancelado'
                                "
                                icon="mdi-check-circle-outline"
                                size="small"
                                color="success"
                                variant="text"
                                @click="openPayment(item)"
                            /><v-btn
                                v-if="item.status !== 'Cancelado'"
                                icon="mdi-cancel"
                                size="small"
                                color="error"
                                variant="text"
                                @click="cancelExpense(item)"
                            /><v-btn
                                icon="mdi-delete-outline"
                                size="small"
                                color="error"
                                variant="text"
                                @click="requestDelete(item)"
                            /></div></template
                    ><template #no-data
                        ><div class="pa-6 text-medium-emphasis">
                            Nenhuma despesa encontrada.
                        </div></template
                    ></v-data-table
                ></v-card
            >

            <v-dialog v-model="showDailyDialog" max-width="1280">
                <v-card rounded="lg" class="daily-dialog">
                    <v-card-title class="d-flex align-start ga-3 pa-4">
                        <v-avatar color="primary" variant="tonal" size="40"><v-icon icon="mdi-account-cash-outline" /></v-avatar>
                        <div class="flex-grow-1">
                            <div class="text-h6 font-weight-bold">Adicionar diárias à despesa</div>
                            <div class="text-caption text-medium-emphasis">Selecione os funcionários ativos que participarão deste lançamento.</div>
                        </div>
                        <v-btn icon="mdi-close" variant="text" size="small" aria-label="Fechar" @click="showDailyDialog = false" />
                    </v-card-title>
                    <v-divider />
                    <v-card-text class="pa-4">
                        <v-text-field v-model="dailySearch" class="daily-search mb-3" density="compact" variant="outlined" prepend-inner-icon="mdi-magnify" placeholder="Buscar funcionário ou função..." hide-details />
                        <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-3">
                            <div class="text-body-2 font-weight-medium">{{ selectedEmployees.length }} selecionados</div>
                            <div class="d-flex ga-1">
                                <v-btn size="small" variant="text" color="primary" @click="selectAllEmployees">Selecionar todos</v-btn>
                                <v-btn size="small" variant="text" @click="clearEmployeeSelection">Limpar</v-btn>
                            </div>
                        </div>
                        <v-sheet rounded="lg" border class="daily-employee-grid pa-2">
                            <v-row dense>
                                <v-col v-for="employee in filteredDailyEmployees" :key="employee.id" cols="12" sm="6" md="3">
                                    <v-card rounded="lg" variant="tonal" class="daily-employee-card pa-2" :class="{ 'daily-employee-card--selected': selectedEmployeeIds.includes(employee.id) }" @click="toggleEmployee(employee.id)">
                                        <div class="d-flex align-start ga-1">
                                            <v-checkbox-btn size="x-small" :model-value="selectedEmployeeIds.includes(employee.id)" color="success" @click.stop="toggleEmployee(employee.id)" />
                                            <div class="daily-employee-copy">
                                        <div class="daily-employee-name">{{ employee.full_name }}</div>
                                        <div class="daily-employee-role">{{ employee.primary_role }}</div>
                                        <div class="daily-employee-rate" :class="employee.daily_rate === null ? 'text-medium-emphasis' : 'text-primary'">{{ employee.daily_rate === null ? 'Sem diária' : money(employee.daily_rate) }}</div>
                                            </div>
                                        </div>
                                    </v-card>
                                </v-col>
                            </v-row>
                        </v-sheet>
                        <v-alert v-if="employeesWithoutRate" class="mt-4" density="compact" type="warning" variant="tonal">
                            {{ employeesWithoutRate }} funcionário(s) selecionado(s) sem valor de diária. Eles não serão somados ao total.
                        </v-alert>
                        <v-sheet rounded="lg" color="surface-variant" class="daily-summary d-flex align-center justify-space-between ga-3 pa-3 mt-3">
                            <div><div class="text-caption text-medium-emphasis">Total das diárias selecionadas</div><div class="text-body-2">{{ selectedEmployees.length }} funcionário(s)</div></div>
                            <strong class="text-subtitle-1 text-primary">{{ money(dailyTotal) }}</strong>
                        </v-sheet>
                    </v-card-text>
                    <v-divider />
                    <v-card-actions class="daily-dialog-actions px-4 pb-4 pt-3"><v-spacer /><v-btn size="small" variant="text" @click="showDailyDialog = false">Cancelar</v-btn><v-btn size="small" color="success" variant="flat" :disabled="!selectedEmployees.length" prepend-icon="mdi-check" @click="useDailyExpense">Adicionar diárias</v-btn></v-card-actions>
                </v-card>
            </v-dialog>

            <v-dialog v-model="showExpenseDialog" max-width="640"
                ><v-card
                    ><v-card-title class="d-flex align-center ga-2"
                        ><v-icon color="primary" size="22">mdi-cash-plus</v-icon
                        ><span>{{ editing ? "Editar despesa" : "Nova despesa" }}</span></v-card-title
                    ><v-card-text class="d-grid ga-3"
                        ><v-text-field
                            v-model="expenseForm.description"
                            label="Descrição *"
                            variant="outlined"
                            autofocus /><v-row dense
                            ><v-col cols="12" md="5"
                                ><v-select
                                    v-model="expenseForm.expense_type"
                                    :items="types"
                                    label="Tipo de despesa *"
                                    variant="outlined" /></v-col
                            ><v-col cols="12" md="7"
                                ><v-text-field
                                    v-model.number="expenseForm.amount"
                                    label="Valor *"
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    prefix="R$"
                                    variant="outlined" /></v-col
                            ><v-col cols="12" md="6"
                                ><v-text-field
                                    v-model="expenseForm.expense_date"
                                    label="Data da despesa *"
                                    type="date"
                                    variant="outlined" /></v-col
                            ><v-col cols="12" md="6"
                                ><v-text-field
                                    v-model="expenseForm.due_date"
                                    :label="expenseForm.expense_type === 'Fixa' ? 'Vencimento da conta fixa' : 'Data de vencimento'"
                                    :hint="expenseForm.expense_type === 'Fixa' ? 'Informe o dia de vencimento da conta' : undefined"
                                    :persistent-hint="expenseForm.expense_type === 'Fixa'"
                                    type="date"
                                    variant="outlined" /></v-col
                            ><v-col cols="12"
                                ><v-select
                                    v-model="expenseForm.payment_method"
                                    :items="payment_methods"
                                    label="Forma de pagamento"
                                    clearable
                                    variant="outlined" /></v-col></v-row
                        ><v-textarea
                            v-model="expenseForm.notes"
                            label="Observações"
                            rows="2"
                            variant="outlined" /></v-card-text
                    ><v-card-actions
                        ><v-spacer /><v-btn @click="showExpenseDialog = false"
                            >Cancelar</v-btn
                        ><v-btn
                            color="primary"
                            :loading="saving"
                            @click="saveExpense"
                            >Salvar</v-btn
                        ></v-card-actions
                    ></v-card
                ></v-dialog
            >
            <v-dialog
                :model-value="!!paymentTarget"
                max-width="450"
                @update:model-value="
                    (value) => !value && (paymentTarget = null)
                "
                ><v-card rounded="lg"
                    ><v-card-title>Marcar como paga</v-card-title
                    ><v-card-text
                        ><v-text-field
                            v-model="paymentForm.paid_at"
                            label="Data do pagamento"
                            type="date"
                            variant="outlined" /><v-select
                            v-model="paymentForm.payment_method"
                            :items="payment_methods"
                            label="Forma de pagamento *"
                            variant="outlined" /></v-card-text
                    ><v-card-actions
                        ><v-spacer /><v-btn
                            variant="text"
                            @click="paymentTarget = null"
                            >Cancelar</v-btn
                        ><v-btn color="success" @click="markPaid"
                            >Confirmar pagamento</v-btn
                        ></v-card-actions
                    ></v-card
                ></v-dialog
            >
            <v-dialog
                :model-value="!!deleteTarget"
                max-width="460"
                @update:model-value="(value) => !value && (deleteTarget = null)"
                ><v-card rounded="lg" border
                    ><v-card-title class="d-flex align-center ga-3"
                        ><v-avatar color="error" variant="tonal" size="40"
                            ><v-icon>mdi-trash-can-outline</v-icon></v-avatar
                        ><span>Remover despesa?</span></v-card-title
                    ><v-card-text
                        >Tem certeza que deseja remover
                        <strong>{{ deleteTarget?.description }}</strong
                        >? Essa ação não poderá ser desfeita.</v-card-text
                    ><v-card-actions
                        ><v-spacer /><v-btn
                            variant="text"
                            @click="deleteTarget = null"
                            >Cancelar</v-btn
                        ><v-btn
                            color="error"
                            prepend-icon="mdi-delete-outline"
                            @click="confirmDelete"
                            >Remover</v-btn
                        ></v-card-actions
                    ></v-card
                ></v-dialog
            >
            <v-dialog v-model="showCategoryDialog" max-width="420"
                ><v-card rounded="lg"
                    ><v-card-title>{{
                        categoryEditing ? "Editar categoria" : "Nova categoria"
                    }}</v-card-title
                    ><v-card-text
                        ><v-text-field
                            v-model="categoryForm.name"
                            label="Nome da categoria"
                            variant="outlined"
                            @keyup.enter="saveCategory" /><v-divider
                            class="my-2" /><v-list
                            density="compact"
                            class="pa-0"
                            ><v-list-item
                                v-for="category in all_categories"
                                :key="category.id"
                                :title="category.name"
                                :subtitle="
                                    category.active ? 'Ativa' : 'Inativa'
                                "
                                ><template #append
                                    ><v-btn
                                        icon="mdi-pencil-outline"
                                        size="small"
                                        variant="text"
                                        @click="editCategory(category)" /><v-btn
                                        icon="mdi-delete-outline"
                                        size="small"
                                        color="error"
                                        variant="text"
                                        @click="
                                            removeCategory(category)
                                        " /></template></v-list-item></v-list></v-card-text
                    ><v-card-actions
                        ><v-spacer /><v-btn
                            variant="text"
                            @click="showCategoryDialog = false"
                            >Cancelar</v-btn
                        ><v-btn color="primary" @click="saveCategory"
                            >Salvar</v-btn
                        ></v-card-actions
                    ></v-card
                ></v-dialog
            >
        </v-container>
    </v-defaults-provider>
</template>
