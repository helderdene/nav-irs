<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft, GripVertical, Pencil, Plus, Settings, Trash2 } from 'lucide-vue-next';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import draggable from 'vuedraggable';

import { index } from '@/actions/App/Http/Controllers/Admin/IncidentCategoryController';
import {
    fields,
    updateFieldSchema,
} from '@/actions/App/Http/Controllers/Admin/IncidentTypeController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Separator } from '@/components/ui/separator';
import { Switch } from '@/components/ui/switch';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { AdminIncidentType, FieldSchemaEntry } from '@/types/admin';

interface FieldsPageProps {
    incidentType: AdminIncidentType & {
        category: { id: number; name: string; icon: string; color: string };
    };
}

const props = defineProps<FieldsPageProps>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Incident Types', href: index().url },
    { title: props.incidentType.category.name, href: index().url },
];

const fieldTypeBadgeClasses: Record<string, { bg: string; text: string; label: string }> = {
    text: { bg: 'bg-gray-100', text: 'text-gray-700', label: 'Text' },
    textarea: { bg: 'bg-gray-100', text: 'text-gray-600', label: 'Text Area' },
    number: { bg: 'bg-green-100', text: 'text-green-700', label: 'Number' },
    select: { bg: 'bg-blue-100', text: 'text-blue-700', label: 'Dropdown' },
    combobox: { bg: 'bg-indigo-100', text: 'text-indigo-700', label: 'Searchable' },
    date: { bg: 'bg-amber-100', text: 'text-amber-700', label: 'Date' },
    checkbox: { bg: 'bg-purple-100', text: 'text-purple-700', label: 'Checkbox' },
    photo: { bg: 'bg-rose-100', text: 'text-rose-700', label: 'Photo' },
};

const fieldTypeOptions = [
    { value: 'text', label: 'Text' },
    { value: 'textarea', label: 'Text Area' },
    { value: 'number', label: 'Number' },
    { value: 'select', label: 'Dropdown (Select)' },
    { value: 'combobox', label: 'Searchable Dropdown (Combobox)' },
    { value: 'date', label: 'Date' },
    { value: 'checkbox', label: 'Checkbox' },
    { value: 'photo', label: 'Photo Upload' },
];

// Local state
const localFields = ref<FieldSchemaEntry[]>([...props.incidentType.field_schema]);
const showFieldDialog = ref(false);
const editingField = ref<FieldSchemaEntry | null>(null);
const showDeleteDialog = ref(false);
const deletingField = ref<FieldSchemaEntry | null>(null);
const dialogErrors = ref<Record<string, string>>({});

const fieldForm = reactive({
    type: 'text',
    label: '',
    key: '',
    required: false,
    options: [] as string[],
    allow_custom: false,
    auto_fill_enforcer: false,
});

// Sync local state from props after successful PATCH
watch(
    () => props.incidentType.field_schema,
    (newSchema) => {
        localFields.value = [...newSchema];
    },
    { deep: true },
);

// Computed
const isEditing = computed(() => editingField.value !== null);
const showOptionsSection = computed(() => ['select', 'combobox'].includes(fieldForm.type));
const showAllowCustom = computed(() => fieldForm.type === 'combobox');

// snake_case key generation
function toSnakeCase(str: string): string {
    return str
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9\s]/g, '')
        .replace(/\s+/g, '_')
        .replace(/^_+|_+$/g, '');
}

// Watch label to auto-generate key (only in add mode)
watch(
    () => fieldForm.label,
    (newLabel) => {
        if (!editingField.value) {
            fieldForm.key = toSnakeCase(newLabel);
        }
    },
);

// saveSchema helper
function saveSchema(updatedSchema: FieldSchemaEntry[], successMessage: string): void {
    router.patch(
        updateFieldSchema(props.incidentType.id).url,
        { field_schema: updatedSchema },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => toast.success(successMessage),
            onError: () => {
                localFields.value = [...props.incidentType.field_schema];
                toast.error('Failed to save changes. Please try again.');
            },
        },
    );
}

// Dialog open/close functions
function openAddDialog(): void {
    editingField.value = null;
    Object.assign(fieldForm, {
        type: 'text',
        label: '',
        key: '',
        required: false,
        options: [],
        allow_custom: false,
        auto_fill_enforcer: false,
    });
    dialogErrors.value = {};
    showFieldDialog.value = true;
}

function openEditDialog(field: FieldSchemaEntry): void {
    editingField.value = field;
    Object.assign(fieldForm, {
        type: field.type,
        label: field.label,
        key: field.key,
        required: field.required,
        options: field.options ? [...field.options] : [],
        allow_custom: field.allow_custom ?? false,
        auto_fill_enforcer: field.auto_fill_enforcer ?? false,
    });
    dialogErrors.value = {};
    showFieldDialog.value = true;
}

function closeDialog(): void {
    showFieldDialog.value = false;
}

// Client-side validation for dialog
function validateFieldForm(): boolean {
    dialogErrors.value = {};
    if (!fieldForm.label.trim()) {
        dialogErrors.value.label = 'Label is required.';
    }
    if (!fieldForm.key.trim()) {
        dialogErrors.value.key = 'Key is required.';
    } else {
        // Check duplicate key (exclude current field if editing)
        const isDuplicate = localFields.value.some(
            (f) => f.key === fieldForm.key && f !== editingField.value,
        );
        if (isDuplicate) {
            dialogErrors.value.key = 'A field with this key already exists.';
        }
    }
    if (['select', 'combobox'].includes(fieldForm.type)) {
        const nonEmpty = fieldForm.options.filter((o) => o.trim() !== '');
        if (nonEmpty.length === 0) {
            dialogErrors.value.options = 'At least one option is required for this field type.';
        }
    }
    return Object.keys(dialogErrors.value).length === 0;
}

// Save field from dialog
function saveField(): void {
    if (!validateFieldForm()) return;

    // Trim options and remove blank ones
    const cleanOptions = fieldForm.options.map((o) => o.trim()).filter((o) => o !== '');

    const fieldEntry: FieldSchemaEntry = {
        key: fieldForm.key.trim(),
        type: fieldForm.type,
        label: fieldForm.label.trim(),
        required: fieldForm.required,
        sort_order: 0, // calculated below
    };

    if (['select', 'combobox'].includes(fieldForm.type)) {
        fieldEntry.options = cleanOptions;
    }
    if (fieldForm.type === 'combobox') {
        fieldEntry.allow_custom = fieldForm.allow_custom;
    }
    if (fieldForm.auto_fill_enforcer) {
        fieldEntry.auto_fill_enforcer = true;
    }

    let updatedSchema: FieldSchemaEntry[];

    if (editingField.value) {
        // Edit mode: replace the existing field, keep its sort_order
        updatedSchema = localFields.value.map((f) =>
            f === editingField.value ? { ...fieldEntry, sort_order: f.sort_order } : f,
        );
    } else {
        // Add mode: append with next sort_order
        const maxSort = localFields.value.reduce((max, f) => Math.max(max, f.sort_order), 0);
        fieldEntry.sort_order = maxSort + 1;
        updatedSchema = [...localFields.value, fieldEntry];
    }

    localFields.value = updatedSchema;
    closeDialog();
    saveSchema(updatedSchema, editingField.value ? 'Field updated' : 'Field added');
}

// Delete field
function confirmDeleteField(field: FieldSchemaEntry): void {
    deletingField.value = field;
    showDeleteDialog.value = true;
}

function deleteField(): void {
    if (!deletingField.value) return;
    const updatedSchema = localFields.value.filter((f) => f !== deletingField.value);
    localFields.value = updatedSchema;
    showDeleteDialog.value = false;
    deletingField.value = null;
    saveSchema(updatedSchema, 'Field deleted');
}

// Drag-and-drop reorder
function onFieldDragEnd(): void {
    const updatedSchema = localFields.value.map((field, index) => ({
        ...field,
        sort_order: index + 1,
    }));
    localFields.value = updatedSchema;
    saveSchema(updatedSchema, 'Fields reordered');
}

// Option management for dropdown options editor
const optionRefs = ref<HTMLInputElement[]>([]);

function addOption(): void {
    fieldForm.options.push('');
    nextTick(() => {
        const inputs = optionRefs.value;
        if (inputs.length > 0) {
            inputs[inputs.length - 1]?.focus();
        }
    });
}

function removeOption(index: number): void {
    fieldForm.options.splice(index, 1);
}

// Type change warning computed
const showTypeChangeWarning = computed(() => {
    if (!editingField.value) return false;
    return editingField.value.type !== fieldForm.type;
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="incidentType.name + ' - Fields'" />

        <div class="p-4 space-y-4">
            <!-- Page header -->
            <div class="space-y-2">
                <Button
                    variant="ghost"
                    size="sm"
                    @click="router.visit(index().url)"
                >
                    <ArrowLeft class="mr-1 size-4" />
                    Incident Types
                </Button>

                <div class="flex items-center gap-3">
                    <DynamicIcon
                        :name="incidentType.icon"
                        class="size-6 text-muted-foreground"
                    />
                    <h1 class="text-lg font-semibold">
                        {{ incidentType.name }}
                    </h1>
                    <div class="flex-1" />
                    <Button @click="openAddDialog">
                        <Plus class="mr-1 size-4" />
                        Add Field
                    </Button>
                </div>

                <p class="text-sm text-muted-foreground">
                    Configure the fields operators fill in for this incident
                    type.
                </p>
            </div>

            <!-- Field list container -->
            <div class="rounded-lg border">
                <!-- Empty state -->
                <div
                    v-if="localFields.length === 0"
                    class="flex flex-col items-center justify-center py-16 text-center"
                >
                    <h2 class="text-lg font-semibold">
                        No custom fields defined yet
                    </h2>
                    <p
                        class="mx-auto mt-2 max-w-sm text-sm text-muted-foreground"
                    >
                        Add fields to configure what operators fill in for this
                        incident type.
                    </p>
                    <Button class="mt-6" @click="openAddDialog">
                        <Plus class="mr-1 size-4" />
                        Add First Field
                    </Button>
                </div>

                <!-- Field rows -->
                <draggable
                    v-else
                    v-model="localFields"
                    item-key="key"
                    handle=".field-drag-handle"
                    ghost-class="opacity-50"
                    @end="onFieldDragEnd"
                >
                    <template #item="{ element: field }">
                        <div
                            class="flex items-center gap-2 border-b border-border px-3 hover:bg-muted/50"
                            style="height: 44px"
                        >
                            <GripVertical
                                class="field-drag-handle size-4 shrink-0 cursor-grab text-muted-foreground"
                            />
                            <span class="truncate text-sm font-semibold">
                                {{ field.label }}
                            </span>
                            <span
                                class="hidden font-mono text-xs text-muted-foreground sm:inline"
                            >
                                {{ field.key }}
                            </span>
                            <div class="flex-1" />
                            <span
                                :class="[
                                    fieldTypeBadgeClasses[field.type]?.bg,
                                    fieldTypeBadgeClasses[field.type]?.text,
                                    'rounded-full px-2 py-0.5 text-xs font-semibold',
                                ]"
                                :aria-label="'Field type: ' + field.type"
                            >
                                {{
                                    fieldTypeBadgeClasses[field.type]?.label
                                }}
                            </span>
                            <span
                                v-if="field.options?.length"
                                class="hidden text-xs text-muted-foreground md:inline"
                            >
                                {{ field.options.length }} opts
                            </span>
                            <span
                                :class="[
                                    field.required
                                        ? 'bg-red-100 text-red-700'
                                        : 'bg-gray-100 text-gray-500',
                                    'rounded-full px-2 py-0.5 text-xs font-semibold',
                                ]"
                            >
                                {{
                                    field.required ? 'Required' : 'Optional'
                                }}
                            </span>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                :aria-label="'Edit ' + field.label"
                                @click="openEditDialog(field)"
                            >
                                <Pencil class="size-3.5" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-7 text-destructive"
                                :aria-label="'Delete ' + field.label"
                                @click="confirmDeleteField(field)"
                            >
                                <Trash2 class="size-3.5" />
                            </Button>
                        </div>
                    </template>
                </draggable>
            </div>
        </div>

        <!-- Add/Edit Field Dialog -->
        <Dialog
            :open="showFieldDialog"
            @update:open="
                (val) => {
                    if (!val) closeDialog();
                }
            "
        >
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditing ? 'Edit Field' : 'Add Field' }}
                    </DialogTitle>
                    <DialogDescription>
                        Configure the field properties below.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4">
                    <!-- Field Type -->
                    <FormSelect
                        id="field-type"
                        label="Field Type"
                        :options="fieldTypeOptions"
                        :model-value="fieldForm.type"
                        @update:model-value="fieldForm.type = $event"
                    />

                    <!-- Type change warning -->
                    <p
                        v-if="showTypeChangeWarning"
                        class="text-sm text-amber-600"
                    >
                        Changing field type may cause data loss for existing
                        records.
                    </p>

                    <!-- Label -->
                    <FormField
                        id="field-label"
                        label="Label"
                        :error="dialogErrors.label"
                        required
                        :model-value="fieldForm.label"
                        @update:model-value="fieldForm.label = $event"
                        placeholder="e.g., Violation Type"
                    />

                    <!-- Field Key -->
                    <div>
                        <Label for="field-key">
                            Field Key
                            <span class="ml-0.5 text-red-500">*</span>
                        </Label>
                        <Input
                            id="field-key"
                            v-model="fieldForm.key"
                            :disabled="isEditing"
                            :class="[
                                'mt-1 font-mono text-xs',
                                isEditing &&
                                    'cursor-not-allowed bg-muted opacity-60',
                                dialogErrors.key &&
                                    'border-red-500 focus-visible:ring-red-500',
                            ]"
                            placeholder="auto_generated_key"
                        />
                        <p
                            v-if="isEditing"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            Key cannot be changed after creation
                        </p>
                        <InputError
                            :message="dialogErrors.key"
                            class="mt-1"
                        />
                    </div>

                    <!-- Required toggle -->
                    <div class="flex items-center justify-between">
                        <Label for="field-required">Required</Label>
                        <Switch
                            id="field-required"
                            :model-value="fieldForm.required"
                            @update:model-value="fieldForm.required = $event"
                        />
                    </div>

                    <!-- Options section (select/combobox only) -->
                    <Transition
                        enter-active-class="transition duration-200 ease-out"
                        enter-from-class="opacity-0 -translate-y-1"
                        enter-to-class="opacity-100 translate-y-0"
                        leave-active-class="transition duration-150 ease-in"
                        leave-from-class="opacity-100 translate-y-0"
                        leave-to-class="opacity-0 -translate-y-1"
                    >
                        <div
                            v-if="showOptionsSection"
                            class="space-y-3"
                        >
                            <Separator />
                            <Label>Dropdown Options</Label>

                            <draggable
                                v-model="fieldForm.options"
                                :item-key="(_, index) => index"
                                handle=".option-drag-handle"
                                ghost-class="opacity-50"
                            >
                                <template #item="{ index }">
                                    <div
                                        class="mb-2 flex items-center gap-2"
                                    >
                                        <GripVertical
                                            class="option-drag-handle size-4 shrink-0 cursor-grab text-muted-foreground"
                                        />
                                        <Input
                                            :ref="
                                                (el) => {
                                                    if (el?.$el)
                                                        optionRefs[index] =
                                                            el.$el;
                                                }
                                            "
                                            v-model="
                                                fieldForm.options[index]
                                            "
                                            placeholder="Option value"
                                            class="flex-1"
                                        />
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="size-7 text-destructive"
                                            :aria-label="
                                                'Remove option ' +
                                                (fieldForm.options[index] ||
                                                    'empty')
                                            "
                                            @click="removeOption(index)"
                                        >
                                            <Trash2 class="size-3.5" />
                                        </Button>
                                    </div>
                                </template>
                            </draggable>

                            <Button
                                variant="outline"
                                size="sm"
                                @click="addOption"
                            >
                                <Plus class="mr-1 size-3.5" />
                                Add Option
                            </Button>

                            <InputError :message="dialogErrors.options" />

                            <!-- Allow custom values (combobox only) -->
                            <div
                                v-if="showAllowCustom"
                                class="flex items-start gap-2 pt-2"
                            >
                                <Checkbox
                                    id="allow-custom"
                                    :model-value="fieldForm.allow_custom"
                                    @update:model-value="
                                        fieldForm.allow_custom = !!$event
                                    "
                                />
                                <div>
                                    <Label
                                        for="allow-custom"
                                        class="cursor-pointer"
                                    >
                                        Allow custom values
                                    </Label>
                                    <p
                                        class="text-xs text-muted-foreground"
                                    >
                                        Operators can type values not in the
                                        list
                                    </p>
                                </div>
                            </div>
                        </div>
                    </Transition>
                </div>

                <DialogFooter class="gap-2 pt-4">
                    <Button variant="outline" @click="closeDialog">
                        Discard Changes
                    </Button>
                    <Button @click="saveField">
                        {{ isEditing ? 'Save Changes' : 'Add Field' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Delete Confirmation Dialog -->
        <ConfirmDialog
            :open="showDeleteDialog"
            title="Delete field?"
            :message="
                'Remove &quot;' +
                (deletingField?.label ?? '') +
                '&quot; from this incident type? This cannot be undone.'
            "
            confirm-label="Delete Field"
            cancel-label="Keep Field"
            variant="destructive"
            @update:open="showDeleteDialog = $event"
            @confirm="deleteField"
        />
    </AppLayout>
</template>
