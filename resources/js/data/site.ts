import {
    Check,
    Droplets,
    HeartHandshake,
    Landmark,
    PhoneCall,
    Shovel,
} from '@lucide/vue';
// Демо-данные публичной части (в продакшене приходят с бэкенда / из справочников CRM).
// Системные тексты интерфейса — в i18n/locales/*.json, здесь только данные на двух языках.

export interface Localized<T = string> {
    ru: T;
    tg: T;
}

export const contacts = {
    shortPhone: '1515',
    phone: '+992 44 600 15 15',
    phoneHref: 'tel:+992446001515',
    telegram: 'https://t.me/amonat_bot',
    whatsapp: 'https://wa.me/992446001515',
};

/** Package slug from the server catalogue. */
export type PackageId = string;

export interface PackageItem {
    id: PackageId;
    price: number;
    highlight?: boolean;
    title: Localized;
    tagline: Localized;
    description: Localized;
    features: Localized[];
}

export interface ExtraService {
    id: string;
    price: number;
    includedIn?: PackageId[];
    label: Localized;
    description: Localized;
    why?: Localized | null;
}

export interface Mosque {
    id: string;
    district: string;
    offset: number;
    name: Localized;
}

export interface District {
    value: string;
    label: Localized;
}

export interface Cemetery {
    id: string;
    zone: string;
    name: Localized;
}

/** Reference data the server passes to the order pages. */
export interface Catalog {
    packages: PackageItem[];
    extras: ExtraService[];
    districts: District[];
    mosques: Mosque[];
    cemeteries: Cemetery[];
}

/** Prayer times and crew timing the server passes to the order pages. */
export interface JanazaSchedule {
    prayers: {
        id: string;
        day: 'today' | 'tomorrow';
        prayer: 'zuhr' | 'asr';
        at: string;
    }[];
    reserve: {
        base: number;
        extra: number;
        high_floor: number;
        remote_zones: string[];
    };
    farewell_minutes_before: number;
}

/** An application as its family sees it. */
export interface PublicApplication {
    id: string;
    share_id: string;
    number: string;
    status: string;
    stages: { status: string; reached_at: string | null }[];
    package: Localized;
    total: number;
    janaza_at: string | null;
    janaza_prayer: 'zuhr' | 'asr' | null;
    mosque: Localized | null;
}

/** Time and place of the janaza for relatives. */
export interface SharedApplication {
    number: string;
    is_confirmed: boolean;
    deceased_name: string | null;
    gender: 'male' | 'female';
    farewell_at: string | null;
    farewell_address: string | null;
    janaza_at: string | null;
    janaza_prayer: 'zuhr' | 'asr' | null;
    mosque: Localized | null;
    cemetery: Localized | null;
    has_stream: boolean;
}

export const statusIcons = [
    PhoneCall,
    Shovel,
    Droplets,
    HeartHandshake,
    Landmark,
    Check,
];

export const firstSteps: Localized[] = [
    {
        ru: 'Сохраните спокойствие — мы рядом и всё организуем',
        tg: 'Оромиро нигоҳ доред — мо дар канори шумоем ва ҳамаро ташкил мекунем',
    },
    {
        ru: 'Подготовьте паспорт покойного и свой паспорт',
        tg: 'Шиносномаи марҳум ва шиносномаи худро омода кунед',
    },
    {
        ru: 'Если смерть дома — вызовите врача для справки (103)',
        tg: 'Агар фавт дар хона рух дода бошад — барои маълумотнома духтурро даъват кунед (103)',
    },
    {
        ru: 'Не мойте тело самостоятельно — это сделают гассолы',
        tg: 'Майитро худатон нашӯед — инро ғассолон иҷро мекунанд',
    },
    {
        ru: 'Сообщите близким: мы пришлём ссылку с временем джаназы',
        tg: 'Ба наздикон хабар диҳед: мо пайвандро бо вақти ҷаноза мефиристем',
    },
];
