<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Construction } from '@lucide/vue';

defineProps<{
    title: string;
}>();
</script>

<template>
    <Head :title="`Админка — ${title}`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <h1 class="text-xl font-semibold">{{ title }}</h1>

        <div
            class="flex flex-1 flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 p-10 text-center dark:border-sidebar-border"
        >
            <div class="flex size-12 items-center justify-center rounded-full bg-muted">
                <Construction class="size-6 text-muted-foreground" />
            </div>
            <p class="text-base font-medium">Раздел в разработке</p>
            <p class="max-w-sm text-sm text-muted-foreground">
                Модуль «{{ title }}» появится здесь. Сейчас доступна навигация и
                контроль доступа по ролям.
            </p>
        </div>
    </div>
</template>
