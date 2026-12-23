<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import {
    ArrowRight,
    ClockCheck,
    Globe,
    HandCoins,
    HandHeart,
    Phone,
    PhoneCall,
    Radio,
    Receipt,
    Route,
    ShieldCheck,
    Sprout,
    Tent,
    UserRoundCheck,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import FeatureItem from '@/components/site/FeatureItem.vue';
import LinkCard from '@/components/site/LinkCard.vue';
import PageHero from '@/components/site/PageHero.vue';
import PageSection from '@/components/site/PageSection.vue';
import PricingPlan from '@/components/site/PricingPlan.vue';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useLocale } from '@/composables/useLocale';
import { useOrder } from '@/composables/useOrder';
import { articles } from '@/data/knowledge';
import { contacts } from '@/data/site';
import type { PackageId, PackageItem } from '@/data/site';

type Item = { title: string; description: string };

defineProps<{
    packages: PackageItem[];
}>();

const { t, l, content, localePath, price } = useLocale();
const { form } = useOrder();

const tileTexts = content<Item[]>('home.tiles');
const stepTexts = content<Item[]>('home.steps');
const promiseTexts = content<Item[]>('home.promises');
const faq = content<{ label: string; content: string }[]>('home.faq');

const tileMeta: { icon: LucideIcon; path: string; highlight?: boolean }[] = [
    { icon: HandHeart, path: '/order', highlight: true },
    { icon: Sprout, path: '/services#care' },
    { icon: Tent, path: '/services#maraka' },
    { icon: HandCoins, path: '/services#sadaqa' },
];

const tiles = computed(() =>
    tileTexts.value.map((text, index) => ({
        ...text,
        icon: tileMeta[index]!.icon,
        href: localePath(tileMeta[index]!.path),
        highlight: !!tileMeta[index]!.highlight,
    })),
);

const stepIcons: LucideIcon[] = [Phone, UserRoundCheck, Route, Radio];
const promiseIcons: LucideIcon[] = [
    ClockCheck,
    Receipt,
    ShieldCheck,
    Users,
    Globe,
    PhoneCall,
];

function choosePackage(id: PackageId): void {
    form.value.packageId = id;
    router.visit(localePath('/order'));
}
</script>

<template>
    <div>
        <Head :title="t('meta.title')" />

        <PageHero
            :headline="t('home.headline')"
            :title="t('home.title')"
            :description="t('home.description')"
        >
            <template #links>
                <Button size="lg" as-child>
                    <Link :href="localePath('/order')">
                        {{ t('common.organize') }}
                        <ArrowRight />
                    </Link>
                </Button>
                <Button size="lg" variant="outline" as-child>
                    <a :href="contacts.phoneHref">
                        <Phone />
                        {{
                            t('common.callNumber', {
                                phone: contacts.shortPhone,
                            })
                        }}
                    </a>
                </Button>
            </template>
        </PageHero>

        <PageSection
            id="services"
            :title="t('home.servicesTitle')"
            container-class="pt-0 sm:pt-0 lg:pt-0"
        >
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <LinkCard
                    v-for="tile in tiles"
                    :key="tile.title"
                    :title="tile.title"
                    :description="tile.description"
                    :icon="tile.icon"
                    :href="tile.href"
                    :highlight="tile.highlight"
                />
            </div>
        </PageSection>

        <PageSection
            :title="t('home.howTitle')"
            :description="t('home.howDescription')"
            class="bg-muted/40"
        >
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <FeatureItem
                    v-for="(step, index) in stepTexts"
                    :key="step.title"
                    :title="`${index + 1}. ${step.title}`"
                    :description="step.description"
                    :icon="stepIcons[index]"
                />
            </div>
        </PageSection>

        <PageSection
            id="packages"
            :title="t('home.packagesTitle')"
            :description="t('home.packagesDescription')"
        >
            <div class="grid items-stretch gap-6 lg:grid-cols-3">
                <PricingPlan
                    v-for="item in packages"
                    :key="item.id"
                    :title="l(item.title)"
                    :description="l(item.description)"
                    :tagline="l(item.tagline)"
                    :price="price(item.price)"
                    :features="item.features.map((feature) => l(feature))"
                    :highlight="item.highlight"
                    :badge="item.highlight ? t('home.popular') : undefined"
                    :button-label="t('common.choose')"
                    :terms="t('home.terms')"
                    @select="choosePackage(item.id)"
                />
            </div>
        </PageSection>

        <PageSection :title="t('home.promisesTitle')" class="bg-muted/40">
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                <FeatureItem
                    v-for="(promise, index) in promiseTexts"
                    :key="promise.title"
                    :title="promise.title"
                    :description="promise.description"
                    :icon="promiseIcons[index]"
                />
            </div>
        </PageSection>

        <PageSection
            :title="t('home.knowledgeTitle')"
            :description="t('home.knowledgeDescription')"
        >
            <template #links>
                <Button variant="link" as-child>
                    <Link :href="localePath('/knowledge')">
                        {{ t('common.allArticles') }}
                        <ArrowRight />
                    </Link>
                </Button>
            </template>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <LinkCard
                    v-for="article in articles"
                    :key="article.slug"
                    :title="l(article.title)"
                    :description="l(article.description)"
                    :icon="article.icon"
                    :href="localePath(`/knowledge/${article.slug}`)"
                />
            </div>
        </PageSection>

        <PageSection>
            <div class="grid gap-10 lg:grid-cols-3 lg:gap-16">
                <div class="flex flex-col items-start gap-4">
                    <h2
                        class="text-3xl font-bold tracking-tight text-balance sm:text-4xl lg:text-5xl"
                    >
                        {{ t('home.faqTitle') }}
                    </h2>
                    <p class="text-base text-muted-foreground sm:text-lg">
                        {{ t('home.faqDescription') }}
                    </p>
                    <Button size="lg" variant="outline" class="mt-2" as-child>
                        <a :href="contacts.phoneHref">
                            <Phone />
                            {{
                                t('common.callNumber', {
                                    phone: contacts.shortPhone,
                                })
                            }}
                        </a>
                    </Button>
                </div>
                <Accordion type="multiple" class="lg:col-span-2">
                    <AccordionItem
                        v-for="(item, index) in faq"
                        :key="item.label"
                        :value="String(index)"
                    >
                        <AccordionTrigger
                            class="text-base font-semibold hover:no-underline"
                        >
                            {{ item.label }}
                        </AccordionTrigger>
                        <AccordionContent
                            class="text-base text-muted-foreground"
                        >
                            {{ item.content }}
                        </AccordionContent>
                    </AccordionItem>
                </Accordion>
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
                        {{ t('home.ctaTitle') }}
                    </h2>
                    <p
                        class="max-w-2xl text-lg text-balance text-muted-foreground"
                    >
                        {{ t('home.ctaDescription') }}
                    </p>
                    <div class="flex flex-wrap justify-center gap-3">
                        <Button size="lg" as-child>
                            <Link :href="localePath('/order')">
                                {{ t('common.organize') }}
                                <ArrowRight />
                            </Link>
                        </Button>
                        <Button size="lg" variant="outline" as-child>
                            <a :href="contacts.phoneHref">
                                <Phone />
                                {{ contacts.phone }}
                            </a>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </PageSection>
    </div>
</template>
