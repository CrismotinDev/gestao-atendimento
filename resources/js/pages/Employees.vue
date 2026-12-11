<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import ScreenHeader from '@/components/ScreenHeader.vue';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Funcionários', href: '/equipe/funcionarios' }] },
});

type Employee = {
    id: number;
    full_name: string;
    phone: string | null;
    primary_role: string;
    additional_roles: string[];
    daily_rate: number | null;
    pix_key_type: string | null;
    pix_key: string | null;
    notes: string | null;
    active: boolean;
    has_login: boolean;
    login_username: string | null;
};

const props = defineProps<{
    employees: Employee[];
    indicators: { total: number; active: number; inactive: number; daily_cost: number };
    roles: string[];
    pix_key_types: string[];
}>();

const headers = [
    { title: 'Funcionário', key: 'full_name' },
    { title: 'Função principal', key: 'primary_role' },
    { title: 'Telefone', key: 'phone' },
    { title: 'Acesso', key: 'login_username' },
    { title: 'Diária padrão', key: 'daily_rate', align: 'end' as const },
    { title: 'Situação', key: 'active' },
    { title: 'Ações', key: 'actions', sortable: false, align: 'end' as const },
];

const search = ref('');
const activeFilter = ref('Todos');
const roleFilter = ref('Todas');
const showDialog = ref(false);
const showConfirmDialog = ref(false);
const editing = ref<Employee | null>(null);
const target = ref<Employee | null>(null);
const saving = ref(false);
const form = reactive({
    full_name: '',
    phone: '',
    primary_role: '',
    additional_roles: [] as string[],
    daily_rate: null as number | null,
    pix_key_type: '',
    pix_key: '',
    notes: '',
    active: true,
    login_username: '',
    login_password: '',
});

const filteredEmployees = computed(() => {
    return props.employees.filter((item) => {
        const matchesStatus = activeFilter.value === 'Todos'
            || (activeFilter.value === 'Ativos' && item.active)
            || (activeFilter.value === 'Inativos' && !item.active);
        const matchesRole = roleFilter.value === 'Todas' || item.primary_role === roleFilter.value;
        return matchesStatus && matchesRole;
    });
});

function money(value: number | null) {
    return value === null ? 'Não informado' : value.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function openNew() {
    editing.value = null;
    Object.assign(form, {
        full_name: '', phone: '', primary_role: '', additional_roles: [], daily_rate: null,
        pix_key_type: '', pix_key: '', notes: '', active: true, login_username: '', login_password: '',
    });
    showDialog.value = true;
}

function openEdit(item: Employee) {
    editing.value = item;
    Object.assign(form, {
        full_name: item.full_name,
        phone: item.phone ?? '',
        primary_role: item.primary_role,
        additional_roles: [...item.additional_roles],
        daily_rate: item.daily_rate,
        pix_key_type: item.pix_key_type ?? '',
        pix_key: item.pix_key ?? '',
        notes: item.notes ?? '',
        active: item.active,
        login_username: item.login_username ?? '',
        login_password: '',
    });
    showDialog.value = true;
}

function save() {
    if (!form.full_name.trim() || !form.primary_role) return;
    saving.value = true;
    const options = {
        preserveScroll: true,
        onFinish: () => { saving.value = false; showDialog.value = false; editing.value = null; },
    };
    editing.value
        ? router.put(`/equipe/funcionarios/${editing.value.id}`, form, options)
        : router.post('/equipe/funcionarios', form, options);
}

function requestToggle(item: Employee) {
    target.value = item;
    showConfirmDialog.value = true;
}

function toggleActive() {
    if (!target.value) return;
    const item = target.value;
    router.put(`/equipe/funcionarios/${item.id}`, {
        full_name: item.full_name,
        phone: item.phone,
        primary_role: item.primary_role,
        additional_roles: item.additional_roles,
        daily_rate: item.daily_rate,
        pix_key_type: item.pix_key_type,
        pix_key: item.pix_key,
        notes: item.notes,
        active: !item.active,
    }, { preserveScroll: true, onFinish: () => { showConfirmDialog.value = false; target.value = null; } });
}
</script>

<template>
    <v-container fluid class="pa-0 px-3 pt-3 pb-6 px-md-7">
        <ScreenHeader title="Cadastro de funcionários" subtitle="Cantinho Gestão · Equipe" icon="mdi-account-group-outline">
            <template #actions>
                <v-btn color="primary" prepend-icon="mdi-plus" @click="openNew">Novo funcionário</v-btn>
            </template>
        </ScreenHeader>

        <v-row dense class="mb-4">
            <v-col cols="12" sm="6" lg="3">
                <v-card rounded="lg" color="surface" class="pa-4 h-100">
                    <div class="text-caption text-medium-emphasis">Total de funcionários</div>
                    <div class="text-h5 font-weight-bold mt-2">{{ props.indicators.total }}</div>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" lg="3">
                <v-card rounded="lg" color="surface" class="pa-4 h-100">
                    <div class="text-caption text-medium-emphasis">Funcionários ativos</div>
                    <div class="text-h5 font-weight-bold text-success mt-2">{{ props.indicators.active }}</div>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" lg="3">
                <v-card rounded="lg" color="surface" class="pa-4 h-100">
                    <div class="text-caption text-medium-emphasis">Funcionários inativos</div>
                    <div class="text-h5 font-weight-bold text-error mt-2">{{ props.indicators.inactive }}</div>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" lg="3">
                <v-card rounded="lg" color="surface" class="pa-4 h-100">
                    <div class="text-caption text-medium-emphasis">Custo diário previsto</div>
                    <div class="text-h5 font-weight-bold text-primary mt-2">{{ money(props.indicators.daily_cost) }}</div>
                </v-card>
            </v-col>
        </v-row>

        <v-card rounded="xl" color="surface" class="overflow-hidden">
            <div class="d-flex flex-wrap align-center justify-space-between ga-3 px-4 py-3 border-b">
                <div>
                    <div class="text-h6 font-weight-bold">Equipe</div>
                    <div class="text-caption text-medium-emphasis">{{ filteredEmployees.length }} funcionários cadastrados</div>
                </div>
                <div class="d-flex flex-wrap align-center ga-2">
                    <v-text-field v-model="search" prepend-inner-icon="mdi-magnify" label="Pesquisar funcionário" variant="outlined" density="compact" hide-details clearable width="260" />
                    <v-select v-model="activeFilter" :items="['Todos', 'Ativos', 'Inativos']" label="Situação" variant="outlined" density="compact" hide-details width="140" />
                    <v-select v-model="roleFilter" :items="['Todas', ...roles]" label="Função" variant="outlined" density="compact" hide-details width="190" />
                </div>
            </div>

            <v-data-table
                :headers="headers"
                :items="filteredEmployees"
                :search="search"
                :items-per-page="10"
                hover
                class="bg-transparent"
            >
                <template #item.full_name="{ item }">
                    <div class="font-weight-medium">{{ item.full_name }}</div>
                    <div v-if="item.additional_roles.length" class="text-caption text-medium-emphasis">{{ item.additional_roles.join(' · ') }}</div>
                </template>
                <template #item.phone="{ item }">{{ item.phone || '—' }}</template>
                <template #item.login_username="{ item }">
                    <v-chip v-if="item.has_login" size="small" color="success" variant="tonal" prepend-icon="mdi-shield-account-outline">{{ item.login_username }}</v-chip>
                    <span v-else class="text-caption text-medium-emphasis">Sem acesso</span>
                </template>
                <template #item.daily_rate="{ item }"><span class="font-weight-medium">{{ money(item.daily_rate) }}</span></template>
                <template #item.active="{ item }">
                    <v-chip :color="item.active ? 'success' : 'grey'" size="small" variant="tonal">{{ item.active ? 'Ativo' : 'Inativo' }}</v-chip>
                </template>
                <template #item.actions="{ item }">
                    <div class="d-flex justify-end ga-1">
                        <v-btn icon="mdi-pencil-outline" variant="text" size="small" aria-label="Editar funcionário" @click="openEdit(item)" />
                        <v-btn :icon="item.active ? 'mdi-account-off-outline' : 'mdi-account-check-outline'" variant="text" size="small" :color="item.active ? 'error' : 'success'" :aria-label="item.active ? 'Inativar funcionário' : 'Ativar funcionário'" @click="requestToggle(item)" />
                    </div>
                </template>
                <template #no-data>
                    <div class="pa-8 text-center text-medium-emphasis">Nenhum funcionário encontrado.</div>
                </template>
            </v-data-table>
        </v-card>
    </v-container>

    <v-dialog v-model="showDialog" max-width="840">
        <v-card rounded="xl">
            <v-card-title class="d-flex align-center ga-3 pa-4">
                <v-avatar color="primary" variant="tonal" size="38"><v-icon icon="mdi-account-plus-outline" /></v-avatar>
                <div>
                    <div class="text-h6">{{ editing ? 'Editar funcionário' : 'Novo funcionário' }}</div>
                    <div class="text-caption text-medium-emphasis">Informe os dados da equipe</div>
                </div>
            </v-card-title>
            <v-divider />
            <v-card-text class="pa-4">
                <v-row dense>
                    <v-col cols="12"><v-text-field v-model="form.full_name" label="Nome completo *" variant="outlined" density="compact" autofocus /></v-col>
                    <v-col cols="12" md="4"><v-text-field v-model="form.phone" label="Telefone / WhatsApp" variant="outlined" density="compact" /></v-col>
                    <v-col cols="12" md="4"><v-select v-model="form.primary_role" :items="roles" label="Função principal *" variant="outlined" density="compact" /></v-col>
                    <v-col cols="12" md="4"><v-text-field v-model.number="form.daily_rate" label="Valor da diária" type="number" min="0" step="0.01" prefix="R$" variant="outlined" density="compact" /></v-col>
                    <v-col cols="12" md="6"><v-combobox v-model="form.additional_roles" :items="roles" label="Funções adicionais" variant="outlined" density="compact" multiple chips closable-chips /></v-col>
                    <v-col cols="12" md="6"><v-select v-model="form.pix_key_type" :items="pix_key_types" label="Tipo de chave Pix" clearable variant="outlined" density="compact" /></v-col>
                    <v-col cols="12" md="6"><v-text-field v-model="form.pix_key" label="Chave Pix" variant="outlined" density="compact" /></v-col>
                    <v-col cols="12" md="6"><v-switch v-model="form.active" color="success" label="Funcionário ativo" hide-details density="compact" class="mt-0" /></v-col>
                    <v-col cols="12"><v-divider class="my-1" /><div class="text-subtitle-2 font-weight-medium mt-3">Acesso ao sistema <span class="text-caption text-medium-emphasis">(opcional)</span></div><div class="text-caption text-medium-emphasis mb-2">Crie um login para vincular este funcionário à tela de permissões.</div></v-col>
                    <v-col cols="12" md="6"><v-text-field v-model="form.login_username" label="Login / nome de usuário" prepend-inner-icon="mdi-account-key-outline" variant="outlined" density="compact" autocomplete="username" /></v-col>
                    <v-col cols="12" md="6"><v-text-field v-model="form.login_password" label="Senha" prepend-inner-icon="mdi-lock-outline" type="password" :placeholder="editing?.has_login ? 'Deixe vazio para manter a senha' : 'Mínimo de 6 caracteres'" variant="outlined" density="compact" autocomplete="new-password" /></v-col>
                    <v-col cols="12"><v-textarea v-model="form.notes" label="Observações" rows="2" variant="outlined" density="compact" /></v-col>
                </v-row>
            </v-card-text>
            <v-divider />
            <v-card-actions class="pa-4"><v-spacer /><v-btn variant="text" @click="showDialog = false">Cancelar</v-btn><v-btn color="primary" :loading="saving" prepend-icon="mdi-content-save-outline" @click="save">Salvar funcionário</v-btn></v-card-actions>
        </v-card>
    </v-dialog>

    <v-dialog v-model="showConfirmDialog" max-width="440">
        <v-card rounded="xl">
            <v-card-title>{{ target?.active ? 'Inativar funcionário?' : 'Ativar funcionário?' }}</v-card-title>
            <v-card-text>{{ target?.active ? 'O funcionário não aparecerá como disponível para novas escalas.' : 'O funcionário voltará a aparecer como disponível para escalas.' }}</v-card-text>
            <v-card-actions><v-spacer /><v-btn variant="text" @click="showConfirmDialog = false">Cancelar</v-btn><v-btn :color="target?.active ? 'error' : 'success'" @click="toggleActive">Confirmar</v-btn></v-card-actions>
        </v-card>
    </v-dialog>
</template>
