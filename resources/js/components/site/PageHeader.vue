<script setup lang="ts">
defineProps<{
    headline?: string;
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="border-b py-8">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div>
                <p
                    v-if="headline"
                    class="mb-2.5 text-sm font-semibold text-primary"
                >
                    {{ headline }}
                </p>
                <h1
                    class="text-3xl font-bold tracking-tight text-balance sm:text-4xl"
                >
                    {{ title }}
                </h1>
                <p
                    v-if="description"
                    class="mt-4 text-lg text-pretty text-muted-foreground"
                >
                    {{ description }}
                </p>
            </div>
            <div v-if="$slots.links" class="flex flex-wrap gap-2">
                <slot name="links" />
            </div>
        </div>
    </div>
</template>
