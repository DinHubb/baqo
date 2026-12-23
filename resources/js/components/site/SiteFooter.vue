<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { MessageCircle, Phone, PhoneCall, Send } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { useLastOrder } from '@/composables/useLastOrder';
import { useLocale } from '@/composables/useLocale';
import { articles } from '@/data/knowledge';
import { contacts } from '@/data/site';

const { t, l, localePath } = useLocale();
const lastOrder = useLastOrder();

const columns = computed(() => [
    {
        label: t('footer.families'),
        children: [
            { label: t('common.organize'), href: localePath('/order') },
            {
                label: t('footer.packagesPrices'),
                href: localePath('/#packages'),
            },
            ...(lastOrder.value
                ? [
                      {
                          label: t('nav.status'),
                          href: localePath(`/status/${lastOrder.value}`),
                      },
                  ]
                : []),
        ],
    },
    {
        label: t('footer.afterFuneral'),
        children: [
            {
                label: t('services.careTitle'),
                href: localePath('/services#care'),
            },
            {
                label: t('services.marakaTitle'),
                href: localePath('/services#maraka'),
            },
            {
                label: t('services.sadaqaTitle'),
                href: localePath('/services#sadaqa'),
            },
        ],
    },
    {
        label: t('footer.knowledge'),
        children: articles.slice(0, 3).map((article) => ({
            label: l(article.title),
            href: localePath(`/knowledge/${article.slug}`),
        })),
    },
]);
</script>

<template>
    <footer>
        <Separator />
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-8 xl:grid-cols-3">
                <div class="grid gap-8 sm:grid-cols-3 xl:col-span-2">
                    <div v-for="column in columns" :key="column.label">
                        <h3 class="text-sm font-semibold">
                            {{ column.label }}
                        </h3>
                        <ul class="mt-4 flex flex-col gap-3">
                            <li
                                v-for="link in column.children"
                                :key="link.href"
                            >
                                <Link
                                    :href="link.href"
                                    class="text-sm text-muted-foreground hover:text-foreground"
                                >
                                    {{ link.label }}
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>

                <Card class="bg-muted/50">
                    <CardHeader>
                        <PhoneCall class="mb-2 size-5 text-primary" />
                        <CardTitle>{{ t('footer.contactsTitle') }}</CardTitle>
                        <CardDescription>
                            {{
                                t('footer.contactsText', {
                                    short: contacts.shortPhone,
                                    phone: contacts.phone,
                                })
                            }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="flex gap-2">
                        <Button as-child>
                            <a :href="contacts.phoneHref">
                                <Phone />
                                {{ t('common.call') }}
                            </a>
                        </Button>
                        <Button variant="secondary" as-child>
                            <a
                                :href="contacts.telegram"
                                target="_blank"
                                rel="noopener"
                            >
                                <Send />
                                Telegram
                            </a>
                        </Button>
                        <Button variant="secondary" size="icon" as-child>
                            <a
                                :href="contacts.whatsapp"
                                target="_blank"
                                rel="noopener"
                                aria-label="WhatsApp"
                            >
                                <MessageCircle />
                            </a>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <p class="text-sm text-muted-foreground">
                {{ t('footer.copyright', { year: new Date().getFullYear() }) }}
            </p>
        </div>
    </footer>
</template>
