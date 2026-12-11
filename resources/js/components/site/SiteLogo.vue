<script setup lang="ts">
import { MoonStar } from '@lucide/vue';
import { useLocale } from '@/composables/useLocale';

const { t } = useLocale();
</script>

<template>
    <div class="flex items-center gap-2">
        <span
            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary"
        >
            <MoonStar class="size-4" />
        </span>
        <span class="grid text-left leading-tight">
            <span class="truncate text-sm font-semibold">
                {{ t('common.brand') }}
            </span>
            <span class="truncate text-xs text-muted-foreground">
                {{ t('common.tagline') }}
            </span>
        </span>
    </div>
</template>
