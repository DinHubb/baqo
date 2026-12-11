<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Check, Languages, Menu, Moon, Phone, Sun } from '@lucide/vue';
import { computed } from 'vue';
import SiteLogo from '@/components/site/SiteLogo.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    NavigationMenu,
    NavigationMenuItem,
    NavigationMenuLink,
    NavigationMenuList,
    navigationMenuTriggerStyle,
} from '@/components/ui/navigation-menu';
import { Separator } from '@/components/ui/separator';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useAppearance } from '@/composables/useAppearance';
import { locales, useLocale } from '@/composables/useLocale';
import { contacts } from '@/data/site';
import { cn } from '@/lib/utils';

const page = usePage();
const { t, locale, localePath, switchLocalePath } = useLocale();
const { resolvedAppearance, updateAppearance } = useAppearance();

type NavLink = { label: string; href: string; active: boolean; badge?: string };

function isActive(path: string): boolean {
    return page.url.startsWith(localePath(path));
}

const nav = computed<NavLink[]>(() => [
    { label: t('nav.packages'), href: localePath('/#packages'), active: false },
    {
        label: t('nav.services'),
        href: localePath('/services'),
        active: isActive('/services'),
    },
    {
        label: t('nav.knowledge'),
        href: localePath('/knowledge'),
        active: isActive('/knowledge'),
    },
    {
        label: t('nav.status'),
        href: localePath('/status/A-1024'),
        active: isActive('/status'),
    },
    {
        label: t('nav.khotira'),
        href: localePath('/khotira'),
        active: isActive('/khotira'),
        badge: t('common.soon'),
    },
]);

function toggleAppearance(): void {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}
</script>

<template>
    <header class="sticky top-0 z-50 border-b bg-background/75 backdrop-blur">
        <div
            class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8"
        >
            <Link :href="localePath('/')" class="shrink-0">
                <SiteLogo />
            </Link>

            <NavigationMenu class="ms-6 hidden flex-1 justify-start lg:flex">
                <NavigationMenuList>
                    <NavigationMenuItem v-for="item in nav" :key="item.href">
                        <NavigationMenuLink as-child :active="item.active">
                            <Link
                                :href="item.href"
                                :class="
                                    cn(
                                        navigationMenuTriggerStyle(),
                                        'gap-1.5 bg-transparent',
                                        item.active && 'text-primary',
                                    )
                                "
                            >
                                {{ item.label }}
                                <Badge v-if="item.badge" variant="secondary">
                                    {{ item.badge }}
                                </Badge>
                            </Link>
                        </NavigationMenuLink>
                    </NavigationMenuItem>
                </NavigationMenuList>
            </NavigationMenu>

            <div class="ms-auto flex items-center gap-1.5">
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="ghost" :aria-label="t('nav.language')">
                            <Languages />
                            {{ locale === 'tg' ? 'TJ' : 'RU' }}
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem
                            v-for="item in locales"
                            :key="item.code"
                            @select="router.visit(switchLocalePath(item.code))"
                        >
                            <Check
                                :class="
                                    item.code === locale
                                        ? 'opacity-100'
                                        : 'opacity-0'
                                "
                            />
                            {{ item.name }}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>

                <Button
                    variant="ghost"
                    size="icon"
                    class="hidden sm:inline-flex"
                    @click="toggleAppearance"
                >
                    <Sun v-if="resolvedAppearance === 'dark'" />
                    <Moon v-else />
                </Button>

                <Button variant="outline" as-child>
                    <a :href="contacts.phoneHref">
                        <Phone />
                        {{ contacts.shortPhone }}
                    </a>
                </Button>

                <Button class="hidden lg:inline-flex" as-child>
                    <Link :href="localePath('/order')">
                        {{ t('common.organize') }}
                    </Link>
                </Button>

                <Sheet>
                    <SheetTrigger as-child>
                        <Button variant="ghost" size="icon" class="lg:hidden">
                            <Menu />
                        </Button>
                    </SheetTrigger>
                    <SheetContent side="right" class="w-[300px] p-6">
                        <SheetHeader class="p-0">
                            <SheetTitle class="sr-only">
                                {{ t('common.brand') }}
                            </SheetTitle>
                            <SiteLogo />
                        </SheetHeader>
                        <nav class="-mx-2.5 flex flex-col gap-1">
                            <Link
                                v-for="item in nav"
                                :key="item.href"
                                :href="item.href"
                                :class="
                                    cn(
                                        'flex items-center gap-1.5 rounded-md px-2.5 py-2 text-sm font-medium hover:bg-accent',
                                        item.active && 'text-primary',
                                    )
                                "
                            >
                                {{ item.label }}
                                <Badge v-if="item.badge" variant="secondary">
                                    {{ item.badge }}
                                </Badge>
                            </Link>
                        </nav>
                        <Separator />
                        <div class="flex flex-col gap-3">
                            <Button size="lg" as-child>
                                <Link :href="localePath('/order')">
                                    {{ t('common.organize') }}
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
                        </div>
                    </SheetContent>
                </Sheet>
            </div>
        </div>
    </header>
</template>
