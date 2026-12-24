<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { roleLabel } from '@/lib/roles';
import { index, store } from '@/routes/crm/users';

const props = defineProps<{
    roles: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Пользователи', href: index() },
            { title: 'Новый пользователь', href: store() },
        ],
    },
});

// Default to the least-privileged role so a hurried submit never mints an admin.
const defaultRole = props.roles.includes('operator') ? 'operator' : (props.roles[0] ?? '');

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: defaultRole,
});

function submit(): void {
    form.post(store().url);
}
</script>

<template>
    <Head title="Админка — Новый пользователь" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <Heading variant="small" title="Новый пользователь" description="Создайте учётную запись и назначьте роль" />

        <form class="max-w-xl space-y-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="name">Имя</Label>
                <Input id="name" v-model="form.name" required autocomplete="name" />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input id="email" v-model="form.email" type="email" required autocomplete="off" />
                <InputError :message="form.errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Пароль</Label>
                <Input id="password" v-model="form.password" type="password" required autocomplete="new-password" />
                <InputError :message="form.errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Повторите пароль</Label>
                <Input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                />
            </div>

            <div class="grid gap-2">
                <Label>Роль</Label>
                <Select v-model="form.role">
                    <SelectTrigger>
                        <SelectValue placeholder="Выберите роль" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="role in roles" :key="role" :value="role">
                            {{ roleLabel(role) }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="form.errors.role" />
            </div>

            <div class="flex items-center gap-3">
                <Button type="submit" :disabled="form.processing">Создать</Button>
            </div>
        </form>
    </div>
</template>
