<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    id?: string;
    title?: string;
    description?: string;
    class?: HTMLAttributes['class'];
    containerClass?: HTMLAttributes['class'];
}>();
</script>

<template>
    <section :id="props.id" :class="cn('scroll-mt-16', props.class)">
        <div
            :class="
                cn(
                    'mx-auto flex max-w-7xl flex-col gap-8 px-4 py-16 sm:gap-12 sm:px-6 sm:py-24 lg:px-8 lg:py-24',
                    props.containerClass,
                )
            "
        >
            <div
                v-if="props.title || props.description || $slots.links"
                class="flex flex-col items-center gap-3 text-center"
            >
                <h2
                    v-if="props.title"
                    class="text-3xl font-bold tracking-tight text-balance sm:text-4xl lg:text-5xl"
                >
                    {{ props.title }}
                </h2>
                <p
                    v-if="props.description"
                    class="max-w-3xl text-base text-balance text-muted-foreground sm:text-lg"
                >
                    {{ props.description }}
                </p>
                <div v-if="$slots.links" class="mt-2 flex flex-wrap gap-3">
                    <slot name="links" />
                </div>
            </div>
            <slot />
        </div>
    </section>
</template>
