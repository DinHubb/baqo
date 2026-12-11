<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    icon?: LucideIcon;
    title: string;
    description?: string;
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <div
        :class="
            cn(
                'flex flex-col items-center gap-4 rounded-xl border px-6 py-12 text-center',
                props.class,
            )
        "
    >
        <div
            v-if="props.icon"
            class="flex size-12 items-center justify-center rounded-full bg-muted"
        >
            <component :is="props.icon" class="size-6 text-muted-foreground" />
        </div>
        <div class="flex max-w-md flex-col gap-1">
            <p class="text-lg font-semibold">{{ props.title }}</p>
            <p v-if="props.description" class="text-sm text-muted-foreground">
                {{ props.description }}
            </p>
        </div>
        <div v-if="$slots.default" class="flex flex-wrap justify-center gap-3">
            <slot />
        </div>
    </div>
</template>
