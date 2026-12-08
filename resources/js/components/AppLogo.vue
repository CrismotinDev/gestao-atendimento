<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';

const name = usePage().props.name;
</script>

<template>
    <v-avatar color="primary" rounded="lg" size="32">
        <span class="text-caption font-weight-bold">CG</span>
    </v-avatar>
    <span class="ms-2 text-body-2 font-weight-bold text-truncate">{{ name }}</span>
</template>
