<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';

defineProps<{
    icon?: LucideIcon;
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex items-start gap-3">
        <component
            :is="icon"
            v-if="icon"
            class="mt-0.5 size-5 shrink-0 text-primary"
        />
        <div>
            <p class="font-semibold">{{ title }}</p>
            <p v-if="description" class="mt-1 text-sm text-muted-foreground">
                {{ description }}
            </p>
            <slot />
        </div>
    </div>
</template>
