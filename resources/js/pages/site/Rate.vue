<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Heart, Star } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/site/EmptyState.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useLocale } from '@/composables/useLocale';
import { cn } from '@/lib/utils';

const props = defineProps<{
    id: string;
}>();

const { t, localePath } = useLocale();

const stars = [1, 2, 3, 4, 5];
const rating = ref(0);
const hovered = ref(0);
const comment = ref('');
const sent = ref(false);
</script>

<template>
    <div class="mx-auto max-w-2xl px-4 pb-16 sm:px-6 lg:px-8">
        <Head :title="t('rate.metaTitle')" />

        <PageHeader
            :headline="t('rate.headline', { id: props.id })"
            :title="t('rate.title')"
            :description="t('rate.description')"
        />

        <Card v-if="!sent" class="my-8">
            <CardContent class="flex flex-col gap-6">
                <div class="grid gap-2">
                    <Label>{{ t('rate.rating') }}</Label>
                    <div
                        class="flex items-center"
                        role="radiogroup"
                        :aria-label="t('rate.rating')"
                        @mouseleave="hovered = 0"
                    >
                        <Button
                            v-for="star in stars"
                            :key="star"
                            variant="ghost"
                            size="icon"
                            role="radio"
                            :aria-checked="rating === star"
                            :aria-label="String(star)"
                            @mouseenter="hovered = star"
                            @click="rating = star"
                        >
                            <Star
                                :class="
                                    cn(
                                        'size-6',
                                        star <= (hovered || rating)
                                            ? 'fill-primary text-primary'
                                            : 'text-muted-foreground',
                                    )
                                "
                            />
                        </Button>
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="rate-comment">{{ t('rate.comment') }}</Label>
                    <p class="text-sm text-muted-foreground">
                        {{ t('rate.optional') }}
                    </p>
                    <Textarea
                        id="rate-comment"
                        v-model="comment"
                        :rows="4"
                        :placeholder="t('rate.commentPlaceholder')"
                    />
                </div>
                <div>
                    <Button size="lg" :disabled="!rating" @click="sent = true">
                        {{ t('common.send') }}
                    </Button>
                </div>
            </CardContent>
        </Card>

        <EmptyState
            v-else
            :icon="Heart"
            :title="t('rate.thanks')"
            :description="t('rate.thanksText')"
            class="my-8"
        >
            <Button variant="outline" as-child>
                <Link :href="localePath('/')">
                    {{ t('common.toHome') }}
                </Link>
            </Button>
        </EmptyState>
    </div>
</template>
