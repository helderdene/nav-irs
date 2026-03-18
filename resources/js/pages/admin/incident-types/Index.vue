<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Copy, GripVertical, Pencil, Plus, Settings, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import draggable from 'vuedraggable';

import {
    destroy as destroyCategory,
    index,
    reorder as reorderCategories,
    store as storeCategory,
    update as updateCategory,
} from '@/actions/App/Http/Controllers/Admin/IncidentCategoryController';
import {
    clone as cloneType,
    reorder as reorderTypes,
    store as storeType,
    toggleActive,
    update as updateType,
} from '@/actions/App/Http/Controllers/Admin/IncidentTypeController';
import ColorPicker from '@/components/ColorPicker.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import IconPicker from '@/components/IconPicker.vue';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { AdminIncidentCategory, AdminIncidentType } from '@/types/admin';

interface IncidentTypesPageProps {
    categories: AdminIncidentCategory[];
    roles: string[];
}

const props = defineProps<IncidentTypesPageProps>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Incident Types', href: index().url },
];

const colorClasses: Record<string, { bg50: string; border500: string }> = {
    red: { bg50: 'bg-red-50', border500: 'border-red-500' },
    orange: { bg50: 'bg-orange-50', border500: 'border-orange-500' },
    amber: { bg50: 'bg-amber-50', border500: 'border-amber-500' },
    yellow: { bg50: 'bg-yellow-50', border500: 'border-yellow-500' },
    green: { bg50: 'bg-green-50', border500: 'border-green-500' },
    emerald: { bg50: 'bg-emerald-50', border500: 'border-emerald-500' },
    sky: { bg50: 'bg-sky-50', border500: 'border-sky-500' },
    blue: { bg50: 'bg-blue-50', border500: 'border-blue-500' },
    purple: { bg50: 'bg-purple-50', border500: 'border-purple-500' },
    rose: { bg50: 'bg-rose-50', border500: 'border-rose-500' },
    slate: { bg50: 'bg-slate-50', border500: 'border-slate-500' },
    gray: { bg50: 'bg-gray-50', border500: 'border-gray-500' },
};

// Reactive state
const localCategories = ref<AdminIncidentCategory[]>([]);
const showCategoryForm = ref(false);
const showTypeForm = ref(false);
const editingCategory = ref<AdminIncidentCategory | null>(null);
const editingType = ref<AdminIncidentType | null>(null);
const showDeleteDialog = ref(false);
const deletingCategory = ref<AdminIncidentCategory | null>(null);

// Sync local categories from props
function syncCategories(): void {
    localCategories.value = props.categories.map((c) => ({
        ...c,
        incident_types: [...c.incident_types],
    }));
}

syncCategories();

watch(
    () => props.categories,
    () => {
        syncCategories();
    },
    { deep: true },
);

// Category form
const categoryForm = useForm({
    name: '',
    icon: '',
    color: '',
});

// Type form
const selectedRoles = ref<string[]>([]);
const typeForm = useForm({
    name: '',
    description: '',
    icon: '',
    incident_category_id: '',
    doc_number_suffix: '',
    doc_number_module: '',
});

const categoryOptions = computed(() =>
    props.categories.map((c) => ({ value: String(c.id), label: c.name })),
);

function getCategoryClasses(color: string): {
    bg50: string;
    border500: string;
} {
    return (
        colorClasses[color] ?? {
            bg50: 'bg-gray-50',
            border500: 'border-gray-500',
        }
    );
}

// Category functions
function openCreateCategory(): void {
    categoryForm.reset();
    categoryForm.clearErrors();
    editingCategory.value = null;
    showCategoryForm.value = true;
}

function openEditCategory(category: AdminIncidentCategory): void {
    categoryForm.name = category.name;
    categoryForm.icon = category.icon;
    categoryForm.color = category.color;
    categoryForm.clearErrors();
    editingCategory.value = category;
    showCategoryForm.value = true;
}

function submitCategory(): void {
    if (editingCategory.value) {
        categoryForm.put(updateCategory(editingCategory.value.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                showCategoryForm.value = false;
            },
        });
    } else {
        categoryForm.post(storeCategory().url, {
            preserveScroll: true,
            onSuccess: () => {
                showCategoryForm.value = false;
            },
        });
    }
}

function openDeleteDialog(category: AdminIncidentCategory): void {
    deletingCategory.value = category;
    showDeleteDialog.value = true;
}

function handleDeleteCategory(): void {
    if (!deletingCategory.value) {
        return;
    }
    router.delete(destroyCategory(deletingCategory.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
    });
}

function onCategoryDragEnd(): void {
    const ids = localCategories.value.map((c) => c.id);
    router.patch(
        reorderCategories().url,
        { ids },
        {
            preserveState: true,
            preserveScroll: true,
            onError: () => {
                syncCategories();
                toast.error('Failed to save order');
            },
        },
    );
}

// Type functions
function openCreateType(categoryId?: number): void {
    typeForm.reset();
    typeForm.clearErrors();
    selectedRoles.value = [];
    if (categoryId) {
        typeForm.incident_category_id = String(categoryId);
    }
    editingType.value = null;
    showTypeForm.value = true;
}

function openEditType(type: AdminIncidentType): void {
    typeForm.name = type.name;
    typeForm.description = type.description ?? '';
    typeForm.icon = type.icon;
    typeForm.incident_category_id = String(type.incident_category_id);
    typeForm.doc_number_suffix = type.doc_number_suffix ?? '';
    typeForm.doc_number_module = type.doc_number_module ?? '';
    selectedRoles.value = [...type.allowed_roles];
    typeForm.clearErrors();
    editingType.value = type;
    showTypeForm.value = true;
}

function submitType(): void {
    const data = {
        ...typeForm.data(),
        allowed_roles: selectedRoles.value,
    };
    if (editingType.value) {
        router.put(updateType(editingType.value.id).url, data, {
            preserveScroll: true,
            onSuccess: () => {
                showTypeForm.value = false;
            },
            onError: (errors) => {
                Object.assign(typeForm.errors, errors);
            },
        });
    } else {
        router.post(storeType().url, data, {
            preserveScroll: true,
            onSuccess: () => {
                showTypeForm.value = false;
            },
            onError: (errors) => {
                Object.assign(typeForm.errors, errors);
            },
        });
    }
}

function handleToggle(type: AdminIncidentType): void {
    router.patch(toggleActive(type.id).url, {}, {
        preserveScroll: true,
        preserveState: true,
    });
}

function handleClone(type: AdminIncidentType): void {
    const originalName = type.name;
    router.post(
        cloneType(type.id).url,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                // After Inertia refreshes props, find the cloned type and open edit
                const cloneName = `Copy of ${originalName}`;
                for (const cat of props.categories) {
                    const cloned = cat.incident_types.find(
                        (t) => t.name === cloneName,
                    );
                    if (cloned) {
                        openEditType(cloned);
                        break;
                    }
                }
            },
        },
    );
}

function onTypeDragEnd(categoryId: number): void {
    const category = localCategories.value.find((c) => c.id === categoryId);
    if (!category) {
        return;
    }
    const ids = category.incident_types.map((t) => t.id);
    router.patch(
        reorderTypes().url,
        { ids },
        {
            preserveState: true,
            preserveScroll: true,
            onError: () => {
                syncCategories();
                toast.error('Failed to save order');
            },
        },
    );
}

function toggleRole(role: string, checked: boolean): void {
    if (checked) {
        selectedRoles.value = [...selectedRoles.value, role];
    } else {
        selectedRoles.value = selectedRoles.value.filter((r) => r !== role);
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Incident Types" />

        <template #actions>
            <div class="flex items-center gap-2">
                <Button size="sm" @click="openCreateCategory">
                    <Plus class="mr-1.5 size-4" />
                    Create Category
                </Button>
                <Button size="sm" @click="openCreateType()">
                    <Plus class="mr-1.5 size-4" />
                    Create Type
                </Button>
            </div>
        </template>

        <div class="p-4 space-y-4">
            <!-- Empty state -->
            <div
                v-if="localCategories.length === 0"
                class="flex flex-col items-center justify-center rounded-lg border border-dashed py-16 text-center"
            >
                <h2 class="text-lg font-semibold">
                    No incident types configured
                </h2>
                <p class="mt-2 max-w-sm text-sm text-muted-foreground">
                    Create your first category to start organizing incident
                    types. Categories group related types and appear in the
                    sidebar navigation.
                </p>
                <Button class="mt-6" @click="openCreateCategory">
                    <Plus class="mr-1.5 size-4" />
                    Create Category
                </Button>
            </div>

            <!-- Category tree -->
            <draggable
                v-else
                v-model="localCategories"
                item-key="id"
                handle=".category-drag-handle"
                ghost-class="opacity-50"
                @end="onCategoryDragEnd"
            >
                <template #item="{ element: category }">
                    <div
                        class="mb-4 last:mb-0 rounded-lg border-l-4"
                        :class="[
                            getCategoryClasses(category.color).bg50,
                            getCategoryClasses(category.color).border500,
                        ]"
                    >
                        <!-- Category header -->
                        <div class="flex items-center gap-2 px-4 py-3">
                            <div
                                class="category-drag-handle flex min-h-[44px] min-w-[44px] cursor-grab items-center justify-center active:cursor-grabbing"
                            >
                                <GripVertical
                                    :size="16"
                                    class="text-muted-foreground/50"
                                />
                            </div>
                            <DynamicIcon
                                :name="category.icon"
                                :size="20"
                            />
                            <span class="flex-1 text-lg font-semibold">
                                {{ category.name }}
                            </span>
                            <Button
                                variant="ghost"
                                size="icon"
                                :aria-label="`Edit ${category.name}`"
                                @click="openEditCategory(category)"
                            >
                                <Pencil class="size-4" />
                            </Button>
                            <TooltipProvider
                                v-if="
                                    category.incident_types.length > 0
                                "
                            >
                                <Tooltip>
                                    <TooltipTrigger as-child>
                                        <span>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                disabled
                                                :aria-label="`Delete ${category.name}`"
                                            >
                                                <Trash2 class="size-4" />
                                            </Button>
                                        </span>
                                    </TooltipTrigger>
                                    <TooltipContent>
                                        Remove all types first
                                    </TooltipContent>
                                </Tooltip>
                            </TooltipProvider>
                            <Button
                                v-else
                                variant="ghost"
                                size="icon"
                                :aria-label="`Delete ${category.name}`"
                                @click="openDeleteDialog(category)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>

                        <!-- Nested types -->
                        <draggable
                            v-model="category.incident_types"
                            item-key="id"
                            handle=".type-drag-handle"
                            ghost-class="opacity-50"
                            :group="`types-${category.id}`"
                            @end="() => onTypeDragEnd(category.id)"
                        >
                            <template #item="{ element: type }">
                                <div
                                    class="ml-8 flex items-center gap-2 border-b border-border px-4 py-3 transition-colors hover:bg-muted/50"
                                    :class="{ 'opacity-50': !type.is_active }"
                                >
                                    <div
                                        class="type-drag-handle flex min-h-[44px] min-w-[44px] cursor-grab items-center justify-center active:cursor-grabbing"
                                    >
                                        <GripVertical
                                            :size="16"
                                            class="text-muted-foreground/50"
                                        />
                                    </div>
                                    <DynamicIcon
                                        :name="type.icon"
                                        :size="16"
                                        class="text-muted-foreground"
                                    />
                                    <span class="text-sm font-medium">
                                        {{ type.name }}
                                    </span>
                                    <span
                                        v-if="type.description"
                                        class="max-w-xs truncate text-sm text-muted-foreground"
                                    >
                                        {{ type.description }}
                                    </span>
                                    <StatusBadge
                                        v-if="!type.is_active"
                                        status="inactive"
                                    />
                                    <div
                                        class="ml-auto flex items-center gap-2"
                                    >
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            :aria-label="`Edit ${type.name}`"
                                            @click="openEditType(type)"
                                        >
                                            <Pencil class="size-4" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            :aria-label="`Clone ${type.name}`"
                                            @click="handleClone(type)"
                                        >
                                            <Copy class="size-4" />
                                        </Button>
                                        <Switch
                                            :checked="type.is_active"
                                            :aria-label="`Toggle ${type.name} active status`"
                                            @update:checked="
                                                () => handleToggle(type)
                                            "
                                        />
                                    </div>
                                </div>
                            </template>
                        </draggable>
                    </div>
                </template>
            </draggable>
        </div>

        <!-- Category slide-over -->
        <Sheet v-model:open="showCategoryForm">
            <SheetContent side="right" class="sm:max-w-md overflow-y-auto">
                <SheetHeader>
                    <SheetTitle>
                        {{
                            editingCategory ? 'Edit Category' : 'New Category'
                        }}
                    </SheetTitle>
                    <SheetDescription>
                        {{
                            editingCategory
                                ? 'Update category details.'
                                : 'Create a new incident category.'
                        }}
                    </SheetDescription>
                </SheetHeader>
                <form
                    class="space-y-6 py-6"
                    @submit.prevent="submitCategory"
                >
                    <FormField
                        id="category-name"
                        v-model="categoryForm.name"
                        label="Name"
                        :error="categoryForm.errors.name"
                        required
                    />
                    <IconPicker
                        v-model="categoryForm.icon"
                        :error="categoryForm.errors.icon"
                    />
                    <ColorPicker
                        v-model="categoryForm.color"
                        :error="categoryForm.errors.color"
                    />
                    <SheetFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="showCategoryForm = false"
                        >
                            Discard
                        </Button>
                        <Button
                            type="submit"
                            :disabled="categoryForm.processing"
                        >
                            {{
                                editingCategory
                                    ? 'Save Changes'
                                    : 'Create Category'
                            }}
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>

        <!-- Type slide-over -->
        <Sheet v-model:open="showTypeForm">
            <SheetContent side="right" class="sm:max-w-md overflow-y-auto">
                <SheetHeader>
                    <SheetTitle>
                        {{
                            editingType
                                ? 'Edit Incident Type'
                                : 'New Incident Type'
                        }}
                    </SheetTitle>
                    <SheetDescription>
                        {{
                            editingType
                                ? 'Update incident type details.'
                                : 'Create a new incident type.'
                        }}
                    </SheetDescription>
                </SheetHeader>
                <form
                    class="space-y-6 py-6"
                    @submit.prevent="submitType"
                >
                    <FormField
                        id="type-name"
                        v-model="typeForm.name"
                        label="Name"
                        :error="typeForm.errors.name"
                        required
                    />
                    <div>
                        <Label for="type-description">Description</Label>
                        <Textarea
                            id="type-description"
                            v-model="typeForm.description"
                            :rows="3"
                            class="mt-1"
                        />
                    </div>
                    <IconPicker
                        v-model="typeForm.icon"
                        :error="typeForm.errors.icon"
                    />
                    <FormSelect
                        id="type-category"
                        v-model="typeForm.incident_category_id"
                        label="Category"
                        :options="categoryOptions"
                        :error="typeForm.errors.incident_category_id"
                        required
                    />
                    <FormField
                        id="type-doc-suffix"
                        v-model="typeForm.doc_number_suffix"
                        label="Document Number Suffix"
                        placeholder="e.g. VIO"
                        :error="typeForm.errors.doc_number_suffix"
                    />
                    <FormField
                        id="type-doc-module"
                        v-model="typeForm.doc_number_module"
                        label="Document Number Module"
                        placeholder="e.g. violations"
                        :error="typeForm.errors.doc_number_module"
                    />

                    <Separator />

                    <!-- Roles checkbox group -->
                    <div>
                        <Label>
                            Allowed Roles
                            <span class="ml-0.5 text-red-500">*</span>
                        </Label>
                        <div class="mt-2 space-y-2">
                            <div
                                v-for="role in props.roles"
                                :key="role"
                                class="flex items-center gap-2"
                            >
                                <Checkbox
                                    :id="`role-${role}`"
                                    :model-value="
                                        selectedRoles.includes(role)
                                    "
                                    @update:model-value="
                                        (checked: boolean) =>
                                            toggleRole(role, checked)
                                    "
                                />
                                <Label
                                    :for="`role-${role}`"
                                    class="capitalize"
                                >
                                    {{ role }}
                                </Label>
                            </div>
                        </div>
                        <InputError
                            :message="typeForm.errors.allowed_roles"
                            class="mt-1"
                        />
                    </div>

                    <Separator />

                    <!-- Field Schema Preview -->
                    <div
                        v-if="editingType?.field_schema?.length"
                        class="space-y-2"
                    >
                        <h4 class="text-sm font-semibold">Field Schema</h4>
                        <div class="rounded-md bg-muted p-3">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-muted-foreground">
                                        <th class="py-1 text-left">Key</th>
                                        <th class="py-1 text-left">Type</th>
                                        <th class="py-1 text-left">
                                            Required
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="field in editingType
                                            .field_schema"
                                        :key="field.key"
                                        class="border-t border-border"
                                    >
                                        <td class="py-1 font-mono text-xs">
                                            {{ field.key }}
                                        </td>
                                        <td class="py-1">
                                            {{ field.type }}
                                        </td>
                                        <td class="py-1">
                                            {{
                                                field.required ? 'Yes' : 'No'
                                            }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <p
                        v-else-if="editingType"
                        class="text-sm text-muted-foreground"
                    >
                        No custom fields defined
                    </p>

                    <!-- Configure Fields button (disabled placeholder) -->
                    <TooltipProvider v-if="editingType">
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button
                                    variant="outline"
                                    disabled
                                    class="w-full"
                                >
                                    <Settings class="mr-2 size-4" />
                                    Configure Fields
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                Field builder coming in Phase 23
                            </TooltipContent>
                        </Tooltip>
                    </TooltipProvider>

                    <SheetFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="showTypeForm = false"
                        >
                            Discard
                        </Button>
                        <Button
                            type="submit"
                            :disabled="typeForm.processing"
                        >
                            {{
                                editingType ? 'Save Changes' : 'Create Type'
                            }}
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>

        <!-- Delete confirmation -->
        <ConfirmDialog
            :open="showDeleteDialog"
            title="Delete Category"
            :message="`Are you sure you want to delete &quot;${deletingCategory?.name}&quot;? This action cannot be undone.`"
            confirm-label="Delete Category"
            variant="destructive"
            @update:open="showDeleteDialog = $event"
            @confirm="handleDeleteCategory"
        />
    </AppLayout>
</template>
