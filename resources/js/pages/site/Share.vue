<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Lock, Navigation, Video } from '@lucide/vue';
import { computed } from 'vue';
import LinkCard from '@/components/site/LinkCard.vue';
import PageHero from '@/components/site/PageHero.vue';
import PageSection from '@/components/site/PageSection.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useLocale } from '@/composables/useLocale';
import { demoOrder } from '@/data/demo-order';
import { contacts } from '@/data/site';

const props = defineProps<{
    id: string;
}>();

const { t, l } = useLocale();

const details = computed(() =>
    demoOrder.details.map((detail) => ({
        icon: detail.icon,
        title: l(detail.title),
        description: l(detail.description),
    })),
);
</script>

<template>
    <div class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <Head :title="t('share.metaTitle')" />

        <PageHero
            :headline="t('share.headline')"
            :title="l(demoOrder.deceased.name)"
            :description="`${demoOrder.deceased.years}. ${t('share.invite')}`"
        />

        <div class="grid gap-6 lg:grid-cols-3">
            <LinkCard
                v-for="detail in details"
                :key="detail.title"
                :title="detail.title"
                :description="detail.description"
                :icon="detail.icon"
                class="bg-muted/50"
            />
        </div>

        <PageSection container-class="px-0 sm:px-0 lg:px-0">
            <Card class="bg-muted/50">
                <CardContent
                    class="flex flex-col items-center gap-6 py-10 text-center"
                >
                    <h2
                        class="text-3xl font-bold tracking-tight text-balance sm:text-4xl"
                    >
                        {{ t('share.ctaTitle') }}
                    </h2>
                    <p class="max-w-2xl text-lg text-balance text-muted-foreground">
                        {{ t('share.ctaDescription') }}
                    </p>
                    <div class="flex flex-wrap justify-center gap-3">
                        <Button size="lg" disabled>
                            <Video />
                            {{ t('share.watch') }}
                        </Button>
                        <Button size="lg" variant="outline" as-child>
                            <a
                                href="https://2gis.tj/dushanbe"
                                target="_blank"
                                rel="noopener"
                            >
                                <Navigation />
                                {{ t('share.route') }}
                            </a>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </PageSection>

        <Alert class="bg-muted/50">
            <Lock />
            <AlertTitle>
                {{ t('share.privateTitle', { id: props.id }) }}
            </AlertTitle>
            <AlertDescription>
                {{ t('share.privateText', { phone: contacts.shortPhone }) }}
            </AlertDescription>
        </Alert>
    </div>
</template>
