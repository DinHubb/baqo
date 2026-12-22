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
import { index, update } from '@/routes/admin/users';

type EditUser = {
    id: number;
    name: string;
    email: string;
    role: string | null;
};

const props = defineProps<{
    user: EditUser;
    roles: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Юзеры', href: index() },
            { title: 'Редактирование', href: index() },
        ],
    },
});

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    password: '',
    password_confirmation: '',
    role: props.user.role ?? props.roles[0] ?? '',
});

function submit(): void {
    form.put(update(props.user.id).url);
}
</script>

<template>
    <Head title="Админка — Редактирование пользователя" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <Heading variant="small" title="Редактирование пользователя" description="Обновите данные и роль" />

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
                <Label for="password">Новый пароль</Label>
                <Input id="password" v-model="form.password" type="password" autocomplete="new-password" />
                <p class="text-xs text-muted-foreground">Оставьте пустым, чтобы не менять.</p>
                <InputError :message="form.errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Повторите новый пароль</Label>
                <Input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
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
                <Button type="submit" :disabled="form.processing">Сохранить</Button>
            </div>
        </form>
    </div>
</template>
