import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type { Catalog, JanazaSchedule, PackageId } from '@/data/site';

export interface OrderForm {
    gender: 'male' | 'female';
    age: 'adult' | 'child';
    location: 'home' | 'hospital' | 'morgue';
    address: string;
    point?: { lat: number; lon: number };
    floor: number;
    lift: boolean;
    deathDay: 'today' | 'yesterday';
    deathTime: string;
    slot?: string;
    district: string;
    mosque?: string;
    cemetery?: string;
    hasPlot: boolean;
    packageId: PackageId;
    extras: string[];
    wishes: string;
    contactName: string;
    contactPhone: string;
    contactRelation: string;
}

export interface JanazaSlot {
    id: string;
    day: 'today' | 'tomorrow';
    prayer: 'zuhr' | 'asr';
    janaza: Date;
    vidolash: Date;
    available: boolean;
}

// Состояние заявки живёт на уровне модуля и сохраняется между Inertia-переходами
const form = ref<OrderForm>({
    gender: 'male',
    age: 'adult',
    location: 'home',
    address: '',
    point: undefined,
    floor: 1,
    lift: true,
    deathDay: 'today',
    deathTime: '',
    slot: undefined,
    district: 'sino',
    mosque: undefined,
    cemetery: undefined,
    hasPlot: false,
    packageId: 'komil',
    extras: [],
    wishes: '',
    contactName: '',
    contactPhone: '',
    contactRelation: '',
});

const orderId = ref<string | null>(null);

/** Used while leaving the order pages, when the next page has no catalogue. */
const emptyCatalog: Catalog = {
    packages: [],
    extras: [],
    districts: [],
    mosques: [],
    cemeteries: [],
};

const emptyJanaza: JanazaSchedule = {
    prayers: [],
    reserve: { base: 0, extra: 0 },
};

export function useOrder() {
    const page = usePage<{ catalog?: Catalog; janaza?: JanazaSchedule }>();
    const catalog = computed(() => page.props.catalog ?? emptyCatalog);
    const janaza = computed(() => page.props.janaza ?? emptyJanaza);

    const selectedPackage = computed(() =>
        catalog.value.packages.find((p) => p.id === form.value.packageId),
    );
    const selectedMosque = computed(() =>
        catalog.value.mosques.find((m) => m.id === form.value.mosque),
    );
    const selectedCemetery = computed(() =>
        catalog.value.cemeteries.find((c) => c.id === form.value.cemetery),
    );

    const paidExtras = computed(() =>
        catalog.value.extras.filter(
            (e) =>
                form.value.extras.includes(e.id) &&
                !e.includedIn?.includes(form.value.packageId),
        ),
    );

    const total = computed(
        () =>
            (selectedPackage.value?.price ?? 0) +
            paidExtras.value.reduce((sum, e) => sum + e.price, 0),
    );

    // Движок слотов (упрощённо): запас 4ч30 + 30 мин для зоны В или высотного выноса без лифта
    const reserve = computed(() => {
        const highNoLift = form.value.floor >= 5 && !form.value.lift;
        const zoneC = selectedCemetery.value?.zone === 'В';
        return (
            janaza.value.reserve.base +
            (highNoLift || zoneC ? janaza.value.reserve.extra : 0)
        );
    });

    const slots = computed<JanazaSlot[]>(() => {
        const now = new Date();
        const offset = selectedMosque.value?.offset ?? 0;

        return janaza.value.prayers.map(({ id, day, prayer, at }) => {
            const time = new Date(new Date(at).getTime() + offset * 60 * 1000);

            return {
                id,
                day,
                prayer,
                janaza: time,
                vidolash: new Date(time.getTime() - 60 * 60 * 1000),
                available:
                    (time.getTime() - now.getTime()) / 60000 >= reserve.value,
            };
        });
    });

    const selectedSlot = computed(() =>
        slots.value.find((s) => s.id === form.value.slot),
    );

    function submit() {
        orderId.value = `A-${Math.floor(1000 + Math.random() * 9000)}`;
        return orderId.value;
    }

    return {
        catalog,
        form,
        orderId,
        selectedPackage,
        selectedMosque,
        selectedCemetery,
        selectedSlot,
        paidExtras,
        total,
        reserve,
        slots,
        submit,
    };
}
