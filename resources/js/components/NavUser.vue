<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import UserInfo from '@/components/UserInfo.vue';
import { edit } from '@/routes/profile';
import { logout } from '@/routes';

const page = usePage();
const user = computed(() => page.props.auth.user);

function handleLogout() {
    router.flushAll();
    router.visit(logout().url, { method: 'post' });
}
</script>

<template>
    <v-menu location="top end" offset="8">
        <template #activator="{ props }">
            <v-list-item v-bind="props" class="ma-2" rounded="lg">
                <template #prepend><UserInfo :user="user" /></template>
                <template #append><v-icon icon="mdi-chevron-up" size="18" /></template>
            </v-list-item>
        </template>
        <v-card min-width="220">
            <v-list>
                <v-list-item prepend-icon="mdi-cog-outline" title="Configurações" @click="router.visit(edit().url)" />
                <v-divider />
                <v-list-item
                    prepend-icon="mdi-logout"
                    title="Sair"
                    @click="handleLogout"
                />
            </v-list>
        </v-card>
    </v-menu>
</template>
