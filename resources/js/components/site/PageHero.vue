<script setup lang="ts">
defineProps<{
    headline?: string;
    title: string;
    description?: string;
}>();
</script>

<template>
    <section
        class="mx-auto max-w-7xl px-4 py-24 text-center sm:px-6 sm:py-32 lg:px-8"
    >
        <p v-if="headline" class="mb-4 font-semibold text-primary">
            {{ headline }}
        </p>
        <h1
            class="mx-auto max-w-3xl text-5xl font-bold tracking-tight text-balance sm:text-7xl"
        >
            {{ title }}
        </h1>
        <p
            v-if="description"
            class="mx-auto mt-6 max-w-3xl text-lg text-balance text-muted-foreground sm:text-xl/8"
        >
            {{ description }}
        </p>
        <div
            v-if="$slots.links"
            class="mt-10 flex flex-wrap items-center justify-center gap-3"
        >
            <slot name="links" />
        </div>
    </section>
</template>
