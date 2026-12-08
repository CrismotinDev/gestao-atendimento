<script setup lang="ts">
import { computed } from 'vue';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';

const props = withDefaults(defineProps<{ user: User; showEmail?: boolean }>(), {
    showEmail: false,
});
const { getInitials } = useInitials();
const showAvatar = computed(() => Boolean(props.user.avatar));
</script>

<template>
    <v-avatar color="primary" size="32">
        <v-img v-if="showAvatar" :src="user.avatar!" :alt="user.name" />
        <span v-else class="text-caption font-weight-bold">{{ getInitials(user.name) }}</span>
    </v-avatar>
    <span class="ms-2 d-flex flex-column text-start">
        <span class="text-body-2 font-weight-medium text-truncate">{{ user.name }}</span>
        <span v-if="showEmail" class="text-caption text-medium-emphasis text-truncate">{{ user.email }}</span>
    </span>
</template>
