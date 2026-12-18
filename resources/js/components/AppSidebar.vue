<script setup lang="ts">
import { CalendarDays, ClipboardList, ConciergeBell, LayoutDashboard, LayoutGrid, Monitor, ShoppingCart, ShieldCheck, UsersRound, WalletCards } from '@lucide/vue';
import NavMain from '@/components/NavMain.vue';
import type { NavItem } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps<{ visible: boolean }>();
const emit = defineEmits<{ 'update:visible': [value: boolean] }>();
const page = usePage<{ auth: { user?: { username?: string | null }; permissions?: string[]; permissionsConfigured?: boolean; isSystemAdmin?: boolean } }>();
const itemPermissions: Record<string, string> = {
    '/dashboard': 'dashboard.view',
    '/recepcao': 'reception.view',
    '/recepcao?view=reservas': 'reception.view',
    '/atendimento-salao': 'service-desk.view',
    '/atendimento-salao?tv=1': 'tv.view',
    '/mapa-mesas': 'tables.view',
    '/compras': 'purchases.view',
    '/administracao/permissoes': 'permissions.manage',
    '/financeiro/despesas': 'expenses.view',
    '/equipe/funcionarios': 'employees.view',
    '/eventos': 'events.view',
};

function visibleItems(items: NavItem[]): NavItem[] {
    const permissions = page.props.auth?.permissions ?? [];
    if (page.props.auth?.isSystemAdmin || page.props.auth?.user?.username?.toLowerCase() === 'admin') return items;
    if (!page.props.auth?.permissionsConfigured) return items;
    return items.filter((item) => !itemPermissions[String(item.href)] || permissions.includes(itemPermissions[String(item.href)]));
}

const operationNavItems: NavItem[] = [
    { title: 'Monitoramento', href: '/dashboard', icon: LayoutDashboard },
    { title: 'Central de atendimento', href: '/recepcao', icon: ConciergeBell },
    { title: 'Reservas e fila', href: '/recepcao?view=reservas', icon: CalendarDays },
    { title: 'Atendimento do salão', href: '/atendimento-salao', icon: ClipboardList },
    { title: 'Painel TV', href: '/atendimento-salao?tv=1', icon: Monitor },
    { title: 'Mapa de mesas', href: '/mapa-mesas', icon: LayoutGrid },
];

const administrativeNavItems: NavItem[] = [
    { title: 'Compras', href: '/compras', icon: ShoppingCart },
    { title: 'Permissões', href: '/administracao/permissoes', icon: ShieldCheck },
];
const financialNavItems: NavItem[] = [
    { title: 'Despesas', href: '/financeiro/despesas', icon: WalletCards },
    { title: 'Funcionários', href: '/equipe/funcionarios', icon: UsersRound },
];
const eventNavItems: NavItem[] = [{ title: 'Central de eventos', href: '/eventos', icon: CalendarDays }];
const visibleOperationItems = computed(() => visibleItems(operationNavItems));
const visibleAdministrativeItems = computed(() => visibleItems(administrativeNavItems));
const visibleFinancialItems = computed(() => visibleItems(financialNavItems));
const visibleEventItems = computed(() => visibleItems(eventNavItems));
</script>

<template>
    <v-navigation-drawer
        :model-value="visible"
        :temporary="false"
        :scrim="false"
        width="260"
        @update:model-value="emit('update:visible', $event)"
    >
        <v-list-item slim density="compact" class="app-sidebar-brand px-2 py-3">
            <template #prepend>
                <v-icon icon="mdi-fire" color="primary" size="20" class="mr-n2" />
            </template>
            <span class="text-body-2 font-weight-bold text-no-wrap overflow-visible">Cantinho da Costela</span>
        </v-list-item>
        <v-divider class="mx-3" />
        <template v-if="visibleOperationItems.length">
            <div class="px-3 pt-4 pb-1 text-disabled"><small class="text-overline">OPERAÇÃO</small></div>
            <NavMain :items="visibleOperationItems" />
        </template>
        <v-divider v-if="visibleAdministrativeItems.length" class="mx-4 my-2" />
        <template v-if="visibleAdministrativeItems.length">
            <div class="px-3 pt-2 pb-1 text-disabled"><small class="text-overline">ADMINISTRATIVO</small></div>
            <NavMain :items="visibleAdministrativeItems" />
        </template>
        <v-divider v-if="visibleFinancialItems.length" class="mx-4 my-2" />
        <template v-if="visibleFinancialItems.length">
            <div class="px-3 pt-2 pb-1 text-disabled"><small class="text-overline">FINANCEIRO</small></div>
            <NavMain :items="visibleFinancialItems" />
        </template>
        <v-divider v-if="visibleEventItems.length" class="mx-4 my-2" />
        <template v-if="visibleEventItems.length">
            <div class="px-3 pt-2 pb-1 text-disabled"><small class="text-overline">EVENTOS</small></div>
            <NavMain :items="visibleEventItems" />
        </template>
    </v-navigation-drawer>
    <slot />
</template>

<style scoped>
.app-sidebar-brand {
    height: 64px;
    min-height: 64px !important;
}
</style>
