<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, FileX } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/site/EmptyState.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useLocale } from '@/composables/useLocale';
import { articles } from '@/data/knowledge';

const props = defineProps<{
    slug: string;
}>();

const { t, l, localePath } = useLocale();

const article = computed(() =>
    articles.find((item) => item.slug === props.slug),
);

const others = computed(() =>
    articles
        .filter((item) => item.slug !== props.slug)
        .map((item) => ({
            label: l(item.title),
            href: localePath(`/knowledge/${item.slug}`),
            icon: item.icon,
        })),
);
</script>

<template>
    <div class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <template v-if="article">
            <Head :title="l(article.title)">
                <meta
                    head-key="description"
                    name="description"
                    :content="l(article.description)"
                />
            </Head>

            <div class="grid gap-10 lg:grid-cols-10">
                <div class="lg:col-span-8">
                    <PageHeader
                        :headline="`${t('knowledge.headline')} · ${l(article.readTime)}`"
                        :title="l(article.title)"
                        :description="l(article.description)"
                    >
                        <template #links>
                            <Button variant="ghost" as-child>
                                <Link :href="localePath('/knowledge')">
                                    <ArrowLeft />
                                    {{ t('common.allArticles') }}
                                </Link>
                            </Button>
                        </template>
                    </PageHeader>

                    <article class="mt-8">
                        <template
                            v-for="(section, index) in article.sections"
                            :key="index"
                        >
                            <h2
                                :id="`section-${index}`"
                                class="mt-12 mb-6 scroll-mt-24 text-2xl font-bold tracking-tight first:mt-0"
                            >
                                {{ l(section.title) }}
                            </h2>
                            <p
                                v-for="(paragraph, paragraphIndex) in section.paragraphs"
                                :key="paragraphIndex"
                                class="my-5 leading-7"
                            >
                                {{ l(paragraph) }}
                            </p>
                            <ul
                                v-if="section.list"
                                class="my-5 flex list-disc flex-col gap-2 ps-6 leading-7 marker:text-muted-foreground"
                            >
                                <li
                                    v-for="(item, itemIndex) in section.list"
                                    :key="itemIndex"
                                    class="ps-1.5"
                                >
                                    {{ l(item) }}
                                </li>
                            </ul>
                        </template>
                    </article>

                    <Card class="mt-12 bg-muted/50">
                        <CardContent
                            class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <h2
                                    class="text-2xl font-bold tracking-tight text-balance"
                                >
                                    {{ t('knowledge.helpTitle') }}
                                </h2>
                                <p class="mt-2 text-muted-foreground">
                                    {{ t('knowledge.helpText') }}
                                </p>
                            </div>
                            <Button size="lg" as-child>
                                <Link :href="localePath('/order')">
                                    {{ t('common.organize') }}
                                    <ArrowRight />
                                </Link>
                            </Button>
                        </CardContent>
                    </Card>
                </div>

                <aside class="lg:col-span-2 lg:pt-8">
                    <nav class="flex flex-col gap-3 lg:sticky lg:top-24">
                        <p class="text-sm font-semibold">
                            {{ t('knowledge.more') }}
                        </p>
                        <ul class="flex flex-col gap-2">
                            <li v-for="link in others" :key="link.href">
                                <Link
                                    :href="link.href"
                                    class="flex items-center gap-2 text-sm text-muted-foreground transition-colors hover:text-foreground"
                                >
                                    <component
                                        :is="link.icon"
                                        class="size-4 shrink-0"
                                    />
                                    {{ link.label }}
                                </Link>
                            </li>
                        </ul>
                    </nav>
                </aside>
            </div>
        </template>

        <template v-else>
            <Head :title="t('knowledge.notFound')" />

            <EmptyState
                :icon="FileX"
                :title="t('knowledge.notFound')"
                class="my-16"
            >
                <Button variant="outline" as-child>
                    <Link :href="localePath('/knowledge')">
                        <ArrowLeft />
                        {{ t('common.allArticles') }}
                    </Link>
                </Button>
            </EmptyState>
        </template>
    </div>
</template>
