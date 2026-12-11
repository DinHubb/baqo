<script setup lang="ts">
import { Check } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';

defineProps<{
    title: string;
    description?: string;
    tagline?: string;
    price: string;
    billingPeriod?: string;
    features: string[];
    highlight?: boolean;
    badge?: string;
    buttonLabel?: string;
    terms?: string;
}>();

defineEmits<{
    select: [];
}>();
</script>

<template>
    <Card
        :class="
            cn(
                'h-full',
                highlight &&
                    'border-primary ring-1 ring-primary lg:-my-4 lg:py-10',
            )
        "
    >
        <CardHeader>
            <div class="flex items-center justify-between gap-2">
                <CardTitle class="text-xl">{{ title }}</CardTitle>
                <Badge v-if="badge">{{ badge }}</Badge>
            </div>
            <CardDescription v-if="description">
                {{ description }}
            </CardDescription>
        </CardHeader>
        <CardContent class="flex flex-1 flex-col gap-6">
            <div>
                <p class="text-3xl font-semibold">
                    {{ price }}
                    <span
                        v-if="billingPeriod"
                        class="text-sm font-normal text-muted-foreground"
                    >
                        {{ billingPeriod }}
                    </span>
                </p>
                <p v-if="tagline" class="mt-1 text-sm text-muted-foreground">
                    {{ tagline }}
                </p>
            </div>
            <ul class="flex flex-col gap-3 text-sm">
                <li
                    v-for="feature in features"
                    :key="feature"
                    class="flex items-start gap-2"
                >
                    <Check class="mt-0.5 size-4 shrink-0 text-primary" />
                    <span>{{ feature }}</span>
                </li>
            </ul>
        </CardContent>
        <CardFooter
            v-if="buttonLabel || terms || $slots.footer"
            class="flex-col items-stretch gap-2"
        >
            <slot name="footer">
                <Button
                    v-if="buttonLabel"
                    :variant="highlight ? 'default' : 'outline'"
                    size="lg"
                    @click="$emit('select')"
                >
                    {{ buttonLabel }}
                </Button>
            </slot>
            <p v-if="terms" class="text-center text-xs text-muted-foreground">
                {{ terms }}
            </p>
        </CardFooter>
    </Card>
</template>
