<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import {
    ArrowLeft,
    ArrowRight,
    AudioLines,
    Building2,
    Check,
    ClipboardList,
    Clock,
    Hospital,
    House,
    Info,
    Landmark,
    ListChecks,
    LoaderCircle,
    LocateFixed,
    MapPin,
    MessageSquareHeart,
    Mic,
    Package,
    Phone,
    Plus,
    Receipt,
    Send,
    ShieldCheck,
    Square,
    UserRound,
} from '@lucide/vue';
import { computed, ref, useTemplateRef, watch } from 'vue';
import { toast } from 'vue-sonner';
import FeatureItem from '@/components/site/FeatureItem.vue';
import MapPicker from '@/components/site/MapPicker.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NumberField,
    NumberFieldContent,
    NumberFieldDecrement,
    NumberFieldIncrement,
    NumberFieldInput,
} from '@/components/ui/number-field';
import { Progress } from '@/components/ui/progress';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import {
    Stepper,
    StepperIndicator,
    StepperItem,
    StepperSeparator,
    StepperTitle,
    StepperTrigger,
} from '@/components/ui/stepper';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import type { GeoAddress } from '@/composables/use2gis';
import { useLocale } from '@/composables/useLocale';
import { useOrder } from '@/composables/useOrder';
import type { JanazaSlot, OrderForm } from '@/composables/useOrder';
import { contacts } from '@/data/site';
import { formatTime } from '@/lib/format';

type OptionItem<T extends string = string> = {
    value: T;
    label: string;
    description?: string;
    icon?: LucideIcon;
    disabled?: boolean;
};

const { t, l, content, localePath, price, plusPrice } = useLocale();

const {
    catalog,
    form,
    slots,
    reserve,
    selectedPackage,
    selectedSlot,
    selectedMosque,
    selectedCemetery,
    paidExtras,
    total,
    submit,
} = useOrder();

/** Bordered option row used for every radio / checkbox choice. */
const optionClass =
    'flex cursor-pointer items-start gap-3 rounded-lg border p-4 leading-normal has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5 has-[[data-disabled]]:cursor-not-allowed has-[[data-disabled]]:opacity-60';

const stepTitles = content<string[]>('order.steps');
const stepIcons: LucideIcon[] = [
    UserRound,
    Clock,
    Landmark,
    Package,
    ListChecks,
    MessageSquareHeart,
    Phone,
];
const steps = computed(() =>
    stepTitles.value.map((title, index) => ({
        title,
        icon: stepIcons[index]!,
    })),
);
const step = ref(0);
const isLast = computed(() => step.value === steps.value.length - 1);
const progressValue = computed(
    () => ((step.value + 1) / steps.value.length) * 100,
);

const genderItems = computed<OptionItem<OrderForm['gender']>[]>(() => [
    { label: t('order.male'), value: 'male' },
    { label: t('order.female'), value: 'female' },
]);
const ageItems = computed<OptionItem<OrderForm['age']>[]>(() => [
    { label: t('order.adult'), value: 'adult' },
    { label: t('order.child'), value: 'child' },
]);
const locationItems = computed<OptionItem<OrderForm['location']>[]>(() => [
    { label: t('order.home'), value: 'home', icon: House },
    { label: t('order.hospital'), value: 'hospital', icon: Hospital },
    { label: t('order.morgue'), value: 'morgue', icon: Building2 },
]);
const dayItems = computed<OptionItem<OrderForm['deathDay']>[]>(() => [
    { label: t('common.today'), value: 'today' },
    { label: t('common.yesterday'), value: 'yesterday' },
]);
const relationItems = content<string[]>('order.relations');
const districtItems = computed(() =>
    catalog.value.districts.map((district) => ({
        value: district.value,
        label: l(district.label),
    })),
);

const reserveLabel = computed(() =>
    t('order.reserve', {
        h: Math.floor(reserve.value / 60),
        m: reserve.value % 60,
    }),
);

function slotTitle(slot: JanazaSlot, lower = false): string {
    const day = t(`common.${slot.day}`);
    const prayer = t(`common.${slot.prayer}`);

    return t('order.slotLabel', {
        day: lower ? day.toLowerCase() : day,
        prayer: prayer.toLowerCase(),
        time: formatTime(slot.janaza),
    });
}

const slotItems = computed<OptionItem[]>(() =>
    slots.value.map((slot) => ({
        value: slot.id,
        label: slotTitle(slot),
        description: slot.available
            ? t('order.vidolashAt', { time: formatTime(slot.vidolash) })
            : t('order.tooLate', { reserve: reserveLabel.value }),
        disabled: !slot.available,
    })),
);

const firstAvailable = computed(() =>
    slots.value.find((slot) => slot.available),
);

watch(
    firstAvailable,
    (slot) => {
        if (!selectedSlot.value?.available) {
            form.value.slot = slot?.id;
        }
    },
    { immediate: true },
);

const mosqueItems = computed<OptionItem[]>(() =>
    catalog.value.mosques
        .filter((mosque) => mosque.district === form.value.district)
        .map((mosque) => ({
            value: mosque.id,
            label: l(mosque.name),
            description: mosque.offset
                ? t('order.mosqueOffset', { m: mosque.offset })
                : t('order.mosqueNoOffset'),
        })),
);

watch(
    () => form.value.district,
    () => {
        if (
            !mosqueItems.value.some(
                (mosque) => mosque.value === form.value.mosque,
            )
        ) {
            form.value.mosque = mosqueItems.value[0]?.value;
        }
    },
    { immediate: true },
);

const cemeteryItems = computed(() =>
    catalog.value.cemeteries.map((cemetery) => ({
        value: cemetery.id,
        label: `${l(cemetery.name)} (${t('order.zone', { zone: cemetery.zone })})`,
    })),
);

const packageItems = computed<OptionItem[]>(() =>
    catalog.value.packages.map((item) => ({
        value: item.id,
        label: `${l(item.title)} · ${price(item.price)}`,
        description: l(item.tagline),
    })),
);

const packageAccordion = computed(() =>
    catalog.value.packages.map((item) => ({
        label: t('order.whatsIncluded', { name: l(item.title) }),
        value: item.id,
        features: item.features.map((feature) => l(feature)),
    })),
);
const openedPackage = ref<string | undefined>(form.value.packageId);

const extraItems = computed(() =>
    catalog.value.extras.map((extra) => {
        const included = !!extra.includedIn?.includes(form.value.packageId);

        return {
            value: extra.id,
            label: l(extra.label),
            description: l(extra.description),
            why: l(extra.why),
            priceLabel: plusPrice(extra.price),
            included,
            disabled: included,
        };
    }),
);

const mapPicker = useTemplateRef('map-picker');

/** A vague address (district only) does not overwrite what the person already typed. */
function onMapPick({ address }: { address: GeoAddress | null }): void {
    if (address && (address.precise || !form.value.address.trim())) {
        form.value.address = address.text;
    }
}

function selectPackage(value: OrderForm['packageId']): void {
    form.value.packageId = value;
    openedPackage.value = value;
}

function toggleExtra(id: string, checked: boolean): void {
    form.value.extras = checked
        ? [...form.value.extras, id]
        : form.value.extras.filter((extraId) => extraId !== id);
}

const recording = ref(false);
const voiceNote = ref<string | null>(null);

function toggleRecording(): void {
    if (recording.value) {
        recording.value = false;
        voiceNote.value = '0:14';
    } else {
        recording.value = true;
        voiceNote.value = null;
    }
}

const canNext = computed(() => {
    if (step.value === 1) {
        return !!selectedSlot.value?.available;
    }

    if (step.value === 2) {
        return !!form.value.mosque && !!form.value.cemetery;
    }

    if (step.value === 3) {
        return !!selectedPackage.value;
    }

    if (step.value === 6) {
        return (
            form.value.contactName.trim().length > 1 &&
            form.value.contactPhone.trim().length >= 7
        );
    }

    return true;
});

function next(): void {
    if (!canNext.value) {
        return;
    }

    if (isLast.value) {
        const id = submit();
        toast.success(t('order.sentTitle'), {
            description: t('order.sentText', { id }),
        });
        router.visit(localePath('/order/done'));

        return;
    }

    step.value++;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function back(): void {
    if (step.value > 0) {
        step.value--;
    }
}
</script>

<template>
    <div class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <Head :title="t('order.metaTitle')" />

        <div class="grid gap-10 lg:grid-cols-10">
            <div class="lg:col-span-7">
                <PageHeader
                    :headline="t('order.headline')"
                    :title="t('order.title')"
                    :description="t('order.description')"
                >
                    <template #links>
                        <Button variant="outline" as-child>
                            <a :href="contacts.phoneHref">
                                <Phone />
                                {{
                                    t('order.preferTalk', {
                                        phone: contacts.shortPhone,
                                    })
                                }}
                            </a>
                        </Button>
                    </template>
                </PageHeader>

                <div class="mt-8 flex flex-col gap-8">
                    <Stepper
                        :model-value="step + 1"
                        class="hidden w-full items-start md:flex"
                        @update:model-value="
                            (value) => (step = (value ?? 1) - 1)
                        "
                    >
                        <StepperItem
                            v-for="(item, index) in steps"
                            :key="item.title"
                            :step="index + 1"
                            class="relative flex w-full flex-col items-center"
                        >
                            <StepperSeparator
                                v-if="index < steps.length - 1"
                                class="absolute top-5 right-[calc(-50%+1.25rem)] left-[calc(50%+1.25rem)] h-px"
                            />
                            <StepperTrigger>
                                <StepperIndicator>
                                    <component :is="item.icon" class="size-4" />
                                </StepperIndicator>
                                <StepperTitle
                                    class="text-xs font-medium whitespace-normal"
                                >
                                    {{ item.title }}
                                </StepperTitle>
                            </StepperTrigger>
                        </StepperItem>
                    </Stepper>

                    <div class="flex flex-col gap-2 md:hidden">
                        <p class="text-sm text-muted-foreground">
                            {{
                                t('order.stepOf', {
                                    n: step + 1,
                                    total: steps.length,
                                    title: steps[step]?.title ?? '',
                                })
                            }}
                        </p>
                        <Progress :model-value="progressValue" />
                    </div>

                    <Card>
                        <CardContent class="flex flex-col gap-6">
                            <!-- 1. Deceased -->
                            <template v-if="step === 0">
                                <div class="grid gap-2">
                                    <Label>{{ t('order.gender') }}</Label>
                                    <RadioGroup
                                        :model-value="form.gender"
                                        class="sm:grid-cols-2"
                                        @update:model-value="
                                            (value) =>
                                                (form.gender =
                                                    value as OrderForm['gender'])
                                        "
                                    >
                                        <Label
                                            v-for="item in genderItems"
                                            :key="item.value"
                                            :class="optionClass"
                                        >
                                            <RadioGroupItem
                                                :value="item.value"
                                            />
                                            {{ item.label }}
                                        </Label>
                                    </RadioGroup>
                                </div>

                                <div class="grid gap-2">
                                    <Label>{{ t('order.age') }}</Label>
                                    <RadioGroup
                                        :model-value="form.age"
                                        class="sm:grid-cols-2"
                                        @update:model-value="
                                            (value) =>
                                                (form.age =
                                                    value as OrderForm['age'])
                                        "
                                    >
                                        <Label
                                            v-for="item in ageItems"
                                            :key="item.value"
                                            :class="optionClass"
                                        >
                                            <RadioGroupItem
                                                :value="item.value"
                                            />
                                            {{ item.label }}
                                        </Label>
                                    </RadioGroup>
                                </div>

                                <div class="grid gap-2">
                                    <Label>{{ t('order.location') }}</Label>
                                    <RadioGroup
                                        :model-value="form.location"
                                        class="sm:grid-cols-3"
                                        @update:model-value="
                                            (value) =>
                                                (form.location =
                                                    value as OrderForm['location'])
                                        "
                                    >
                                        <Label
                                            v-for="item in locationItems"
                                            :key="item.value"
                                            :class="optionClass"
                                        >
                                            <RadioGroupItem
                                                :value="item.value"
                                            />
                                            <component
                                                :is="item.icon"
                                                class="size-4 shrink-0 text-muted-foreground"
                                            />
                                            {{ item.label }}
                                        </Label>
                                    </RadioGroup>
                                </div>

                                <div class="grid gap-2">
                                    <div
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <Label for="order-address">
                                            {{ t('order.address') }}
                                        </Label>
                                        <span
                                            class="text-sm text-muted-foreground"
                                        >
                                            {{ t('order.addressHint') }}
                                        </span>
                                    </div>
                                    <div class="flex gap-2">
                                        <div class="relative flex-1">
                                            <MapPin
                                                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                            />
                                            <Input
                                                id="order-address"
                                                v-model="form.address"
                                                :placeholder="
                                                    t(
                                                        'order.addressPlaceholder',
                                                    )
                                                "
                                                class="pr-10 pl-9"
                                            />
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon-sm"
                                                class="absolute top-1/2 right-0.5 -translate-y-1/2"
                                                :disabled="mapPicker?.busy"
                                                :aria-label="
                                                    t('order.mapLocate')
                                                "
                                                :title="t('order.mapLocate')"
                                                @click="
                                                    mapPicker?.locateDirect()
                                                "
                                            >
                                                <LoaderCircle
                                                    v-if="mapPicker?.busy"
                                                    class="animate-spin"
                                                />
                                                <LocateFixed v-else />
                                            </Button>
                                        </div>
                                        <MapPicker
                                            ref="map-picker"
                                            v-model:point="form.point"
                                            :label="t('order.map')"
                                            @pick="onMapPick"
                                        />
                                    </div>
                                </div>

                                <div class="grid gap-6 sm:grid-cols-2">
                                    <div class="grid content-start gap-2">
                                        <Label for="order-floor">{{
                                            t('order.floor')
                                        }}</Label>
                                        <NumberField
                                            id="order-floor"
                                            :model-value="form.floor"
                                            :min="1"
                                            :max="30"
                                            @update:model-value="
                                                (value) =>
                                                    (form.floor = value ?? 1)
                                            "
                                        >
                                            <NumberFieldContent>
                                                <NumberFieldDecrement />
                                                <NumberFieldInput />
                                                <NumberFieldIncrement />
                                            </NumberFieldContent>
                                        </NumberField>
                                    </div>
                                    <div class="grid content-start gap-2">
                                        <Label for="order-lift">{{
                                            t('order.lift')
                                        }}</Label>
                                        <p
                                            class="text-sm text-muted-foreground"
                                        >
                                            {{ t('order.liftHint') }}
                                        </p>
                                        <div class="flex items-center gap-2">
                                            <Switch
                                                id="order-lift"
                                                v-model="form.lift"
                                            />
                                            <Label
                                                for="order-lift"
                                                class="font-normal"
                                            >
                                                {{ t('order.hasLift') }}
                                            </Label>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- 2. Time -->
                            <template v-else-if="step === 1">
                                <div class="grid gap-6 sm:grid-cols-2">
                                    <div class="grid content-start gap-2">
                                        <Label>{{ t('order.deathDay') }}</Label>
                                        <RadioGroup
                                            :model-value="form.deathDay"
                                            class="grid-cols-2"
                                            @update:model-value="
                                                (value) =>
                                                    (form.deathDay =
                                                        value as OrderForm['deathDay'])
                                            "
                                        >
                                            <Label
                                                v-for="item in dayItems"
                                                :key="item.value"
                                                :class="optionClass"
                                            >
                                                <RadioGroupItem
                                                    :value="item.value"
                                                />
                                                {{ item.label }}
                                            </Label>
                                        </RadioGroup>
                                    </div>
                                    <div class="grid content-start gap-2">
                                        <Label for="order-death-time">
                                            {{ t('order.deathTime') }}
                                        </Label>
                                        <div class="relative">
                                            <Clock
                                                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                            />
                                            <Input
                                                id="order-death-time"
                                                v-model="form.deathTime"
                                                type="time"
                                                class="pl-9"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <div class="grid gap-2">
                                    <Label>{{ t('order.slot') }}</Label>
                                    <p class="text-sm text-muted-foreground">
                                        {{
                                            t('order.slotHint', {
                                                reserve: reserveLabel,
                                            })
                                        }}
                                    </p>
                                    <RadioGroup
                                        :model-value="form.slot"
                                        @update:model-value="
                                            (value) =>
                                                (form.slot = value as string)
                                        "
                                    >
                                        <Label
                                            v-for="item in slotItems"
                                            :key="item.value"
                                            :class="optionClass"
                                        >
                                            <RadioGroupItem
                                                :value="item.value"
                                                :disabled="item.disabled"
                                                class="mt-0.5"
                                            />
                                            <span class="grid gap-1">
                                                <span>{{ item.label }}</span>
                                                <span
                                                    class="font-normal text-muted-foreground"
                                                >
                                                    {{ item.description }}
                                                </span>
                                            </span>
                                        </Label>
                                    </RadioGroup>
                                </div>

                                <Alert
                                    v-if="
                                        firstAvailable &&
                                        firstAvailable.day === 'tomorrow'
                                    "
                                >
                                    <Info />
                                    <AlertTitle>{{
                                        t('order.tomorrowTitle')
                                    }}</AlertTitle>
                                    <AlertDescription>
                                        {{
                                            t('order.tomorrowText', {
                                                prayer: t(
                                                    `common.${firstAvailable.prayer}`,
                                                ).toLowerCase(),
                                                time: formatTime(
                                                    firstAvailable.janaza,
                                                ),
                                            })
                                        }}
                                    </AlertDescription>
                                </Alert>
                            </template>

                            <!-- 3. Mosque and cemetery -->
                            <template v-else-if="step === 2">
                                <div class="grid gap-2">
                                    <Label for="order-district">{{
                                        t('order.district')
                                    }}</Label>
                                    <Select
                                        :model-value="form.district"
                                        @update:model-value="
                                            (value) =>
                                                (form.district =
                                                    value as string)
                                        "
                                    >
                                        <SelectTrigger
                                            id="order-district"
                                            class="w-full"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="item in districtItems"
                                                :key="item.value"
                                                :value="item.value"
                                            >
                                                {{ item.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div class="grid gap-2">
                                    <Label>{{ t('order.mosque') }}</Label>
                                    <RadioGroup
                                        :model-value="form.mosque"
                                        @update:model-value="
                                            (value) =>
                                                (form.mosque = value as string)
                                        "
                                    >
                                        <Label
                                            v-for="item in mosqueItems"
                                            :key="item.value"
                                            :class="optionClass"
                                        >
                                            <RadioGroupItem
                                                :value="item.value"
                                                class="mt-0.5"
                                            />
                                            <span class="grid gap-1">
                                                <span>{{ item.label }}</span>
                                                <span
                                                    class="font-normal text-muted-foreground"
                                                >
                                                    {{ item.description }}
                                                </span>
                                            </span>
                                        </Label>
                                    </RadioGroup>
                                </div>

                                <div class="grid gap-2">
                                    <Label for="order-cemetery">{{
                                        t('order.cemetery')
                                    }}</Label>
                                    <Select
                                        :model-value="form.cemetery"
                                        @update:model-value="
                                            (value) =>
                                                (form.cemetery =
                                                    value as string)
                                        "
                                    >
                                        <SelectTrigger
                                            id="order-cemetery"
                                            class="w-full"
                                        >
                                            <SelectValue
                                                :placeholder="
                                                    t(
                                                        'order.cemeteryPlaceholder',
                                                    )
                                                "
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="item in cemeteryItems"
                                                :key="item.value"
                                                :value="item.value"
                                            >
                                                {{ item.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <Label :class="optionClass">
                                    <Checkbox
                                        v-model="form.hasPlot"
                                        class="mt-0.5"
                                    />
                                    <span class="grid gap-1">
                                        <span>{{ t('order.hasPlot') }}</span>
                                        <span
                                            class="font-normal text-muted-foreground"
                                        >
                                            {{ t('order.hasPlotHint') }}
                                        </span>
                                    </span>
                                </Label>
                            </template>

                            <!-- 4. Package -->
                            <template v-else-if="step === 3">
                                <RadioGroup
                                    :model-value="form.packageId"
                                    @update:model-value="
                                        (value) =>
                                            selectPackage(
                                                value as OrderForm['packageId'],
                                            )
                                    "
                                >
                                    <Label
                                        v-for="item in packageItems"
                                        :key="item.value"
                                        :class="optionClass"
                                    >
                                        <RadioGroupItem
                                            :value="item.value"
                                            class="mt-0.5"
                                        />
                                        <span class="grid gap-1">
                                            <span>{{ item.label }}</span>
                                            <span
                                                class="font-normal text-muted-foreground"
                                            >
                                                {{ item.description }}
                                            </span>
                                        </span>
                                    </Label>
                                </RadioGroup>

                                <Accordion
                                    v-model="openedPackage"
                                    type="single"
                                    collapsible
                                >
                                    <AccordionItem
                                        v-for="item in packageAccordion"
                                        :key="item.value"
                                        :value="item.value"
                                    >
                                        <AccordionTrigger>{{
                                            item.label
                                        }}</AccordionTrigger>
                                        <AccordionContent>
                                            <div class="flex flex-col gap-3">
                                                <FeatureItem
                                                    v-for="feature in item.features"
                                                    :key="feature"
                                                    :title="feature"
                                                    :icon="Check"
                                                />
                                            </div>
                                        </AccordionContent>
                                    </AccordionItem>
                                </Accordion>
                            </template>

                            <!-- 5. Extra services -->
                            <template v-else-if="step === 4">
                                <div class="grid gap-3">
                                    <Label
                                        v-for="item in extraItems"
                                        :key="item.value"
                                        :class="optionClass"
                                    >
                                        <Checkbox
                                            :model-value="
                                                form.extras.includes(item.value)
                                            "
                                            :disabled="item.disabled"
                                            class="mt-0.5"
                                            @update:model-value="
                                                (checked) =>
                                                    toggleExtra(
                                                        item.value,
                                                        checked === true,
                                                    )
                                            "
                                        />
                                        <span class="grid flex-1 gap-1">
                                            <span
                                                class="flex flex-wrap items-center gap-2"
                                            >
                                                {{ item.label }}
                                                <Badge
                                                    v-if="item.included"
                                                    variant="secondary"
                                                >
                                                    {{ t('order.inPackage') }}
                                                </Badge>
                                                <Badge v-else variant="outline">
                                                    {{ item.priceLabel }}
                                                </Badge>
                                            </span>
                                            <span
                                                class="font-normal text-muted-foreground"
                                            >
                                                {{ item.description }}
                                            </span>
                                            <Alert
                                                v-if="item.why"
                                                class="mt-2 font-normal"
                                            >
                                                <Info />
                                                <AlertDescription>{{
                                                    item.why
                                                }}</AlertDescription>
                                            </Alert>
                                        </span>
                                    </Label>
                                </div>
                            </template>

                            <!-- 6. Wishes -->
                            <template v-else-if="step === 5">
                                <div class="grid gap-2">
                                    <Label for="order-wishes">{{
                                        t('order.wishes')
                                    }}</Label>
                                    <p class="text-sm text-muted-foreground">
                                        {{ t('order.wishesHint') }}
                                    </p>
                                    <Textarea
                                        id="order-wishes"
                                        v-model="form.wishes"
                                        :rows="5"
                                        :placeholder="
                                            t('order.wishesPlaceholder')
                                        "
                                    />
                                </div>
                                <div class="flex">
                                    <Button
                                        type="button"
                                        size="lg"
                                        :variant="
                                            recording
                                                ? 'destructive'
                                                : 'secondary'
                                        "
                                        @click="toggleRecording"
                                    >
                                        <Square v-if="recording" />
                                        <Mic v-else />
                                        {{
                                            recording
                                                ? t('order.stopVoice')
                                                : t('order.recordVoice')
                                        }}
                                    </Button>
                                </div>
                                <Badge v-if="voiceNote" variant="secondary">
                                    <AudioLines />
                                    {{ t('order.voiceNote', { d: voiceNote }) }}
                                </Badge>
                            </template>

                            <!-- 7. Contact -->
                            <template v-else-if="step === 6">
                                <div class="grid gap-2">
                                    <Label for="order-name">
                                        {{ t('order.name') }}
                                        <span class="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="order-name"
                                        v-model="form.contactName"
                                        :placeholder="
                                            t('order.namePlaceholder')
                                        "
                                    />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="order-phone">
                                        {{ t('order.phone') }}
                                        <span class="text-destructive">*</span>
                                    </Label>
                                    <p class="text-sm text-muted-foreground">
                                        {{ t('order.phoneHint') }}
                                    </p>
                                    <div class="relative">
                                        <Phone
                                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                        />
                                        <Input
                                            id="order-phone"
                                            v-model="form.contactPhone"
                                            type="tel"
                                            placeholder="+992 ..."
                                            class="pl-9"
                                        />
                                    </div>
                                </div>
                                <div class="grid gap-2">
                                    <Label for="order-relation">{{
                                        t('order.relation')
                                    }}</Label>
                                    <Select
                                        :model-value="
                                            form.contactRelation || undefined
                                        "
                                        @update:model-value="
                                            (value) =>
                                                (form.contactRelation =
                                                    (value as string) ?? '')
                                        "
                                    >
                                        <SelectTrigger
                                            id="order-relation"
                                            class="w-full"
                                        >
                                            <SelectValue
                                                :placeholder="
                                                    t(
                                                        'order.relationPlaceholder',
                                                    )
                                                "
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="relation in relationItems"
                                                :key="relation"
                                                :value="relation"
                                            >
                                                {{ relation }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <Alert>
                                    <ShieldCheck />
                                    <AlertTitle>{{
                                        t('order.privacyTitle')
                                    }}</AlertTitle>
                                    <AlertDescription>{{
                                        t('order.privacyText')
                                    }}</AlertDescription>
                                </Alert>
                            </template>
                        </CardContent>

                        <CardFooter class="gap-3 border-t">
                            <Button
                                v-if="step > 0"
                                type="button"
                                size="lg"
                                variant="ghost"
                                @click="back"
                            >
                                <ArrowLeft />
                                {{ t('common.back') }}
                            </Button>
                            <Button
                                type="button"
                                size="lg"
                                class="ms-auto"
                                :disabled="!canNext"
                                @click="next"
                            >
                                {{
                                    isLast
                                        ? t('order.submit')
                                        : t('common.next')
                                }}
                                <Send v-if="isLast" />
                                <ArrowRight v-else />
                            </Button>
                        </CardFooter>
                    </Card>
                </div>
            </div>

            <aside class="lg:col-span-3 lg:pt-8">
                <Card class="lg:sticky lg:top-24">
                    <CardHeader>
                        <div class="flex items-center gap-3">
                            <Avatar class="size-10">
                                <AvatarFallback>
                                    <ClipboardList class="size-5" />
                                </AvatarFallback>
                            </Avatar>
                            <div>
                                <p class="font-medium">
                                    {{ t('order.summary') }}
                                </p>
                                <p
                                    v-if="selectedPackage"
                                    class="text-sm text-muted-foreground"
                                >
                                    {{
                                        t('order.packageName', {
                                            name: l(selectedPackage.title),
                                        })
                                    }}
                                </p>
                            </div>
                        </div>
                    </CardHeader>

                    <CardContent class="flex flex-col gap-4">
                        <div class="flex flex-col gap-4">
                            <FeatureItem
                                v-if="selectedSlot"
                                :icon="Clock"
                                :title="slotTitle(selectedSlot)"
                                :description="
                                    t('order.vidolashAt', {
                                        time: formatTime(selectedSlot.vidolash),
                                    })
                                "
                            />
                            <FeatureItem
                                v-if="selectedMosque"
                                :icon="Landmark"
                                :title="l(selectedMosque.name)"
                                :description="l(selectedCemetery?.name)"
                            />
                        </div>

                        <Separator />

                        <div class="flex flex-col gap-4">
                            <FeatureItem
                                v-if="selectedPackage"
                                :icon="Package"
                                :title="`«${l(selectedPackage.title)}»`"
                                :description="price(selectedPackage.price)"
                            />
                            <FeatureItem
                                v-for="extra in paidExtras"
                                :key="extra.id"
                                :icon="Plus"
                                :title="l(extra.label)"
                                :description="plusPrice(extra.price)"
                            />
                        </div>
                    </CardContent>

                    <CardFooter class="border-t">
                        <FeatureItem :icon="Receipt" :title="t('order.total')">
                            <p
                                class="mt-1 text-xl font-semibold text-foreground"
                            >
                                {{ price(total) }}
                            </p>
                        </FeatureItem>
                    </CardFooter>
                </Card>
            </aside>
        </div>
    </div>
</template>
