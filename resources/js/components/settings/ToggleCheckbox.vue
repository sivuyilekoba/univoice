<script setup lang="ts">
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

defineProps<{
    id: string;
    label: string;
    description?: string;
}>();

const model = defineModel<boolean>({ required: true });
</script>

<template>
    <div class="flex items-start gap-2.5">
        <Checkbox
            :id="id"
            :model-value="model"
            class="mt-0.5"
            @update:model-value="model = $event === true"
        />
        <div class="grid min-w-0 gap-0.5">
            <Label :for="id">{{ label }}</Label>
            <p
                v-if="description"
                class="text-xs leading-relaxed text-muted-foreground"
            >
                {{ description }}
            </p>
        </div>
    </div>
</template>
