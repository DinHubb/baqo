<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SiteFooter from '@/components/site/SiteFooter.vue';
import SiteHeader from '@/components/site/SiteHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import { useLocale } from '@/composables/useLocale';

const { t } = useLocale();
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <Head>
            <meta name="description" :content="t('meta.description')" />
        </Head>
        <SiteHeader />
        <main class="flex-1">
            <slot />
        </main>
        <SiteFooter />
        <Toaster />
    </div>
</template>
