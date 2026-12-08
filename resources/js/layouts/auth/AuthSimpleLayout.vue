<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { home } from "@/routes";

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="auth-shell flex min-h-svh flex-col items-center justify-center bg-background p-4 text-foreground md:p-8"
    >
        <div
            class="auth-card grid min-h-[680px] w-full max-w-6xl overflow-hidden rounded-[28px] border border-white/10 bg-card shadow-[0_24px_80px_rgba(0,0,0,0.3)] lg:grid-cols-[0.92fr_1.08fr]"
        >
            <section
                class="brand-panel relative hidden overflow-hidden p-10 text-white lg:flex lg:flex-col lg:justify-between xl:p-14"
            >
                <div class="brand-glow brand-glow-one" />
                <div class="brand-glow brand-glow-two" />
                <Link
                    :href="home()"
                    class="relative z-10 flex items-center gap-3"
                >
                    <span
                        class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/15 text-sm font-bold tracking-tight ring-1 ring-white/25"
                        >CG</span
                    >
                    <span class="text-lg font-semibold tracking-tight"
                        >Gestão de Atendimento</span
                    >
                </Link>

                <div class="relative z-10 max-w-md">
                    <h2
                        class="text-4xl leading-tight font-semibold xl:text-5xl"
                    >
                        Cada atendimento começa com uma boa recepção.
                    </h2>
                    <p class="mt-6 max-w-sm text-base leading-7 text-white/75">
                        Organize reservas, mesas e a comunicação da equipe em um
                        só lugar.
                    </p>
                    <div class="mt-10 grid gap-4 text-sm text-white/85">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-white/12 text-[#f3c5a6]"
                                >✓</span
                            >
                            Recepção mais fluida
                        </div>
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-white/12 text-[#f3c5a6]"
                                >✓</span
                            >
                            Visão clara do salão
                        </div>
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-white/12 text-[#f3c5a6]"
                                >✓</span
                            >
                            Equipe sempre conectada
                        </div>
                    </div>
                </div>

                <p class="relative z-10 text-xs text-white/45">
                    Cantinho da Costela · Gestão de atendimento
                </p>
            </section>

            <section
                class="flex items-center justify-center px-6 py-10 sm:px-12 lg:px-16"
            >
                <div class="w-full max-w-md">
                    <div class="mb-8 flex items-center gap-3 lg:hidden">
                        <span
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#b85c38] text-xs font-bold text-white"
                            >CG</span
                        >
                        <span class="font-semibold text-foreground"
                            >Cantinho Gestão</span
                        >
                    </div>
                    <div class="mb-8 space-y-2">
                        <h1
                            class="text-2xl font-semibold tracking-tight text-foreground"
                        >
                            {{ title }}
                        </h1>
                        <p class="text-sm leading-6 text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                    <slot />
                </div>
            </section>
        </div>
    </div>
</template>

<style scoped>
.brand-panel {
    background: linear-gradient(145deg, #16243a 0%, #1d2a3d 56%, #29405c 100%);
}

.brand-glow {
    position: absolute;
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 999px;
}

.brand-glow-one {
    width: 520px;
    height: 520px;
    right: -210px;
    top: -120px;
}

.brand-glow-two {
    width: 360px;
    height: 360px;
    left: -210px;
    bottom: -130px;
}
</style>
