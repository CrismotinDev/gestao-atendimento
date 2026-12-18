<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useInitials } from '@/composables/useInitials';
import { edit } from '@/routes/profile';
import { logout } from '@/routes';

const page = usePage<{
    auth: {
        user: { name: string; username?: string | null };
        isSystemAdmin?: boolean;
    };
}>();
const user = computed(() => page.props.auth.user);
const { getInitials } = useInitials();
const roleLabel = computed(() =>
    page.props.auth.user?.username?.toLowerCase() === 'admin' || page.props.auth.isSystemAdmin ? 'ADM' : 'USUÁRIO',
);

function handleLogout() {
    router.flushAll();
    router.visit(logout().url, { method: 'post' });
}
</script>

<template>
    <v-menu location="bottom end" offset="8" class="nav-user-menu">
        <template #activator="{ props }">
            <v-list-item v-bind="props" class="nav-user-trigger" rounded="xl">
                <template #prepend>
                    <v-avatar color="info" size="36">
                        <span class="text-body-2 font-weight-bold">{{ getInitials(user.name) }}</span>
                    </v-avatar>
                </template>
                <div class="nav-user-copy">
                    <div class="nav-user-name">{{ user.name }}</div>
                    <div class="nav-user-role">{{ roleLabel }}</div>
                </div>
                <template #append><v-icon icon="mdi-chevron-down" size="20" /></template>
            </v-list-item>
        </template>
        <v-card class="nav-user-card" min-width="248">
            <v-list-item class="px-4 py-3">
                <template #prepend>
                    <v-avatar color="info" size="40">
                        <span class="text-body-2 font-weight-bold">{{ getInitials(user.name) }}</span>
                    </v-avatar>
                </template>
                <div class="font-weight-medium">{{ user.name }}</div>
                <div class="text-caption text-medium-emphasis">{{ roleLabel }}</div>
            </v-list-item>
            <v-divider />
            <v-list>
                <v-list-item prepend-icon="mdi-cog-outline" title="Configurações" @click="router.visit(edit().url)" />
                <v-divider />
                <v-list-item prepend-icon="mdi-logout" title="Sair" @click="handleLogout" />
            </v-list>
        </v-card>
    </v-menu>
</template>

<style scoped>
.nav-user-trigger {
    width: max-content;
    min-width: 118px;
    max-width: 220px;
    height: 46px;
    min-height: 46px !important;
    padding: 3px 6px !important;
    background: rgba(52, 64, 84, 0.72);
}

.nav-user-copy {
    margin-left: 10px;
    min-width: 0;
    max-width: 130px;
}

.nav-user-name,
.nav-user-role {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.nav-user-name {
    line-height: 18px;
    font-size: 13px;
    font-weight: 600;
}

.nav-user-role {
    line-height: 12px;
    font-size: 9px;
    font-weight: 700;
    color: rgba(245, 247, 251, 0.62);
}

.nav-user-card {
    overflow: hidden;
}
</style>
