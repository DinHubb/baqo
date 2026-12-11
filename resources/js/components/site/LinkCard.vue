<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';
import { computed } from 'vue';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';

const props = defineProps<{
    title: string;
    description?: string;
    icon?: LucideIcon;
    href?: string;
    highlight?: boolean;
    class?: HTMLAttributes['class'];
}>();

const isExternal = computed(
    () => !!props.href && /^(https?:|tel:|mailto:)/.test(props.href),
);
</script>

<template>
    <component
        :is="href ? (isExternal ? 'a' : Link) : 'div'"
        :href="href"
        :class="
            cn(
                'group block h-full',
                href &&
                    'rounded-xl outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
            )
        "
    >
        <Card
            :class="
                cn(
                    'h-full transition-colors',
                    href && 'group-hover:bg-accent/50',
                    highlight && 'border-primary bg-primary/5',
                    props.class,
                )
            "
        >
            <CardHeader>
                <component
                    :is="icon"
                    v-if="icon"
                    class="mb-2 size-8 text-primary"
                />
                <CardTitle>{{ title }}</CardTitle>
                <CardDescription v-if="description">
                    {{ description }}
                </CardDescription>
            </CardHeader>
            <slot />
        </Card>
    </component>
</template>
