<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    HeartHandshake,
    Info,
    Landmark,
    Lock,
    MapPin,
    Navigation,
    Video,
} from '@lucide/vue';
import { computed } from 'vue';
import LinkCard from '@/components/site/LinkCard.vue';
import PageHero from '@/components/site/PageHero.vue';
import PageSection from '@/components/site/PageSection.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useLocale } from '@/composables/useLocale';
import { contacts } from '@/data/site';
import type { SharedApplication } from '@/data/site';
import { formatDate, formatTime } from '@/lib/format';

const props = defineProps<{
    application: SharedApplication;
}>();

const { t, l } = useLocale();

function line(...parts: (string | null | undefined)[]): string {
    return parts.filter(Boolean).join(' · ');
}

function dateTime(value: string | null): string | null {
    if (!value) {
        return null;
    }

    const date = new Date(value);

    return `${formatDate(date)}, ${formatTime(date)}`;
}

const details = computed(() =>
    [
        {
            icon: HeartHandshake,
            title: t('share.farewell'),
            description: line(
                dateTime(props.application.farewell_at),
                props.application.farewell_address,
            ),
        },
        {
            icon: Landmark,
            title: t('share.janaza'),
            description: line(
                dateTime(props.application.janaza_at),
                props.application.janaza_prayer &&
                    t(`common.${props.application.janaza_prayer}`),
                l(props.application.mosque),
            ),
        },
        {
            icon: MapPin,
            title: t('share.burial'),
            description: line(l(props.application.cemetery)),
        },
    ].filter((detail) => detail.description),
);

const invite = computed(() =>
    t(
        props.application.gender === 'female'
            ? 'share.inviteFemale'
            : 'share.invite',
    ),
);

const routeUrl = computed(() =>
    props.application.mosque
        ? `https://2gis.tj/dushanbe/search/${encodeURIComponent(props.application.mosque.ru)}`
        : 'https://2gis.tj/dushanbe',
);
</script>

<template>
    <div class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <Head :title="t('share.metaTitle')" />

        <PageHero
            :headline="t('share.headline')"
            :title="application.deceased_name ?? t('share.metaTitle')"
            :description="invite"
        />

        <Alert v-if="!application.is_confirmed" class="mb-6">
            <Info />
            <AlertTitle>{{ t('share.unconfirmedTitle') }}</AlertTitle>
            <AlertDescription>
                {{ t('share.unconfirmedText') }}
            </AlertDescription>
        </Alert>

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
                        v-if="application.has_stream"
                        class="text-3xl font-bold tracking-tight text-balance sm:text-4xl"
                    >
                        {{ t('share.ctaTitle') }}
                    </h2>
                    <p
                        v-if="application.has_stream"
                        class="max-w-2xl text-lg text-balance text-muted-foreground"
                    >
                        {{ t('share.ctaDescription') }}
                    </p>
                    <div class="flex flex-wrap justify-center gap-3">
                        <Button
                            v-if="application.has_stream"
                            size="lg"
                            disabled
                        >
                            <Video />
                            {{ t('share.watch') }}
                        </Button>
                        <Button size="lg" variant="outline" as-child>
                            <a :href="routeUrl" target="_blank" rel="noopener">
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
                {{ t('share.privateTitle', { id: application.number }) }}
            </AlertTitle>
            <AlertDescription>
                {{ t('share.privateText', { phone: contacts.shortPhone }) }}
            </AlertDescription>
        </Alert>
    </div>
</template>
