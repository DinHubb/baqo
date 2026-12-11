<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { BookOpen } from '@lucide/vue';
import LinkCard from '@/components/site/LinkCard.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { CardFooter } from '@/components/ui/card';
import { useLocale } from '@/composables/useLocale';
import { articles } from '@/data/knowledge';

const { t, l, localePath } = useLocale();
</script>

<template>
    <div class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <Head :title="t('knowledge.metaTitle')" />

        <PageHeader
            :headline="t('knowledge.headline')"
            :title="t('knowledge.title')"
            :description="t('knowledge.description')"
        />

        <div class="my-8 grid gap-6 lg:grid-cols-2">
            <LinkCard
                v-for="article in articles"
                :key="article.slug"
                :title="l(article.title)"
                :description="l(article.description)"
                :icon="article.icon"
                :href="localePath(`/knowledge/${article.slug}`)"
            >
                <CardFooter>
                    <Badge variant="secondary">
                        <BookOpen />
                        {{ l(article.readTime) }}
                    </Badge>
                </CardFooter>
            </LinkCard>
        </div>
    </div>
</template>
