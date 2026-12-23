<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import CallbackDialog from '@/components/site/CallbackDialog.vue';
import FeatureItem from '@/components/site/FeatureItem.vue';
import PageHero from '@/components/site/PageHero.vue';
import PageSection from '@/components/site/PageSection.vue';
import PricingPlan from '@/components/site/PricingPlan.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useLocale } from '@/composables/useLocale';
import { carePlans, marakaItems, sadaqaItems } from '@/data/services';
import type { ServiceItem } from '@/data/services';

type Feature = {
    icon: ServiceItem['icon'];
    title: string;
    description: string;
};

const { t, l, localePath, price } = useLocale();

const plans = computed(() =>
    carePlans.map((plan) => ({
        title: l(plan.title),
        description: l(plan.description),
        badge: l(plan.badge),
        price: price(plan.price),
        billingPeriod: plan.perMonth ? t('services.perMonth') : undefined,
        features: plan.features.map((feature) => l(feature)),
        highlight: !!plan.highlight,
    })),
);

function toFeatures(items: ServiceItem[]): Feature[] {
    return items.map((item) => ({
        icon: item.icon,
        title: l(item.title),
        description: l(item.description),
    }));
}

const maraka = computed(() => toFeatures(marakaItems));
const sadaqa = computed(() => toFeatures(sadaqaItems));
</script>

<template>
    <div>
        <Head :title="t('services.metaTitle')" />

        <PageHero
            :headline="t('services.headline')"
            :title="t('services.title')"
            :description="t('services.description')"
        />

        <PageSection
            id="care"
            :title="t('services.careTitle')"
            :description="t('services.careDescription')"
            container-class="pt-0 sm:pt-0 lg:pt-0"
        >
            <div class="grid items-stretch gap-6 lg:grid-cols-3">
                <PricingPlan
                    v-for="plan in plans"
                    :key="plan.title"
                    :title="plan.title"
                    :description="plan.description"
                    :badge="plan.badge"
                    :price="plan.price"
                    :billing-period="plan.billingPeriod"
                    :features="plan.features"
                    :highlight="plan.highlight"
                    :button-label="t('services.subscribe')"
                />
            </div>
        </PageSection>

        <PageSection
            id="maraka"
            :title="t('services.marakaTitle')"
            :description="t('services.marakaDescription')"
            class="bg-muted/40"
        >
            <template #links>
                <CallbackDialog
                    topic="maraka"
                    :title="t('services.marakaTitle')"
                    :description="t('services.marakaModal')"
                    :label="t('services.marakaButton')"
                />
            </template>
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <FeatureItem
                    v-for="item in maraka"
                    :key="item.title"
                    :title="item.title"
                    :description="item.description"
                    :icon="item.icon"
                />
            </div>
        </PageSection>

        <PageSection
            id="sadaqa"
            :title="t('services.sadaqaTitle')"
            :description="t('services.sadaqaDescription')"
        >
            <template #links>
                <CallbackDialog
                    topic="sadaqa"
                    :title="t('services.sadaqaTitle')"
                    :description="t('services.sadaqaModal')"
                    :label="t('services.sadaqaButton')"
                />
            </template>
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                <FeatureItem
                    v-for="item in sadaqa"
                    :key="item.title"
                    :title="item.title"
                    :description="item.description"
                    :icon="item.icon"
                />
            </div>
        </PageSection>

        <PageSection>
            <Card class="bg-muted/50">
                <CardContent
                    class="flex flex-col items-center gap-6 py-10 text-center"
                >
                    <h2
                        class="text-3xl font-bold tracking-tight text-balance sm:text-4xl"
                    >
                        {{ t('services.khotiraTitle') }}
                    </h2>
                    <p
                        class="max-w-2xl text-lg text-balance text-muted-foreground"
                    >
                        {{ t('services.khotiraDescription') }}
                    </p>
                    <div class="flex flex-wrap justify-center gap-3">
                        <Button size="lg" variant="outline" as-child>
                            <Link :href="localePath('/khotira')">
                                {{ t('services.khotiraButton') }}
                                <ArrowRight />
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </PageSection>
    </div>
</template>
