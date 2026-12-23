<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useAuth } from '@/composables/useAuth';
import { roleLabel } from '@/lib/roles';
import { update } from '@/routes/crm/users';

type EditableUser = {
    id: number;
    name: string;
    email: string;
    role: string | null;
};

const props = defineProps<{
    roles: string[];
}>();

/** The user being edited; the dialog is open while it is set. */
const user = defineModel<EditableUser | null>('user', { required: true });

const { user: currentUser } = useAuth();

/** The server forbids changing your own role, so the field is locked. */
const isEditingSelf = computed(
    () => user.value !== null && user.value.id === currentUser.value?.id,
);

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: '',
});

watch(user, (value) => {
    // Keep the values on close so the fields don't blank out mid-animation.
    if (!value) {
        return;
    }

    form.clearErrors();
    form.name = value.name;
    form.email = value.email;
    form.password = '';
    form.password_confirmation = '';
    form.role = value.role ?? props.roles[0] ?? '';
});

function onOpenChange(open: boolean): void {
    if (!open) {
        user.value = null;
    }
}

function submit(): void {
    if (!user.value) {
        return;
    }

    form.put(update(user.value.id).url, {
        preserveScroll: true,
        onSuccess: () => (user.value = null),
    });
}
</script>

<template>
    <Dialog :open="user !== null" @update:open="onOpenChange">
        <DialogContent class="max-h-[calc(100dvh-2rem)] overflow-y-auto">
            <DialogHeader>
                <DialogTitle>Редактирование пользователя</DialogTitle>
                <DialogDescription>Обновите данные и роль</DialogDescription>
            </DialogHeader>

            <form class="space-y-6" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="name">Имя</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        required
                        autocomplete="off"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Email</Label>
                    <Input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autocomplete="off"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Новый пароль</Label>
                    <Input
                        id="password"
                        v-model="form.password"
                        type="password"
                        autocomplete="new-password"
                    />
                    <p class="text-xs text-muted-foreground">
                        Оставьте пустым, чтобы не менять.
                    </p>
                    <InputError :message="form.errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation"
                        >Повторите новый пароль</Label
                    >
                    <Input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="role">Роль</Label>
                    <Select v-model="form.role" :disabled="isEditingSelf">
                        <SelectTrigger id="role">
                            <SelectValue placeholder="Выберите роль" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="role in roles"
                                :key="role"
                                :value="role"
                            >
                                {{ roleLabel(role) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p
                        v-if="isEditingSelf"
                        class="text-xs text-muted-foreground"
                    >
                        Свою роль изменить нельзя.
                    </p>
                    <InputError :message="form.errors.role" />
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" @click="user = null"
                        >Отмена</Button
                    >
                    <Button type="submit" :disabled="form.processing"
                        >Сохранить</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
