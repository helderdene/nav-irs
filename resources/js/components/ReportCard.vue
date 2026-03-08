<script setup lang="ts">
import { ref } from 'vue';
import { ChevronDown, FileSpreadsheet, FileText } from 'lucide-vue-next';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export interface ReportDefinition {
    key: string;
    name: string;
    description: string;
    routeUrl: string;
    filters: ('dateRange' | 'barangay' | 'caseType' | 'violationType' | 'monthYear' | 'year')[];
}

const props = defineProps<{
    report: ReportDefinition;
    barangays: { id: number; name: string }[];
    caseTypes: string[];
    violationTypes: string[];
}>();

const dateFrom = ref('');
const dateTo = ref('');
const barangayId = ref('');
const caseType = ref('');
const violationType = ref('');
const year = ref(new Date().getFullYear());
const month = ref(new Date().getMonth() + 1);

const months = [
    { value: 1, label: 'January' },
    { value: 2, label: 'February' },
    { value: 3, label: 'March' },
    { value: 4, label: 'April' },
    { value: 5, label: 'May' },
    { value: 6, label: 'June' },
    { value: 7, label: 'July' },
    { value: 8, label: 'August' },
    { value: 9, label: 'September' },
    { value: 10, label: 'October' },
    { value: 11, label: 'November' },
    { value: 12, label: 'December' },
];

function buildDownloadUrl(format: 'excel' | 'pdf'): string {
    const params = new URLSearchParams();
    params.set('format', format);

    if (props.report.filters.includes('dateRange')) {
        if (dateFrom.value) params.set('date_from', dateFrom.value);
        if (dateTo.value) params.set('date_to', dateTo.value);
    }

    if (props.report.filters.includes('barangay') && barangayId.value) {
        params.set('barangay_id', barangayId.value);
    }

    if (props.report.filters.includes('caseType') && caseType.value) {
        params.set('case_type', caseType.value);
    }

    if (props.report.filters.includes('violationType') && violationType.value) {
        params.set('violation_type', violationType.value);
    }

    if (props.report.filters.includes('monthYear')) {
        params.set('year', String(year.value));
        params.set('month', String(month.value));
    }

    if (props.report.filters.includes('year')) {
        params.set('year', String(year.value));
    }

    return `${props.report.routeUrl}?${params.toString()}`;
}

function download(format: 'excel' | 'pdf'): void {
    window.location.href = buildDownloadUrl(format);
}
</script>

<template>
    <Card class="flex flex-col">
        <CardHeader>
            <CardTitle>{{ report.name }}</CardTitle>
            <CardDescription>{{ report.description }}</CardDescription>
        </CardHeader>

        <CardContent class="flex flex-1 flex-col gap-3">
            <template v-if="report.filters.includes('dateRange')">
                <div class="grid grid-cols-2 gap-2">
                    <div class="space-y-1">
                        <Label class="text-xs">From</Label>
                        <Input v-model="dateFrom" type="date" class="h-8 text-xs" />
                    </div>
                    <div class="space-y-1">
                        <Label class="text-xs">To</Label>
                        <Input v-model="dateTo" type="date" class="h-8 text-xs" />
                    </div>
                </div>
            </template>

            <template v-if="report.filters.includes('barangay')">
                <div class="space-y-1">
                    <Label class="text-xs">Barangay</Label>
                    <select
                        v-model="barangayId"
                        class="border-input bg-transparent h-8 w-full rounded-md border px-2 text-xs shadow-xs focus:outline-none"
                    >
                        <option value="">All Barangays</option>
                        <option v-for="b in barangays" :key="b.id" :value="b.id">
                            {{ b.name }}
                        </option>
                    </select>
                </div>
            </template>

            <template v-if="report.filters.includes('caseType')">
                <div class="space-y-1">
                    <Label class="text-xs">Case Type</Label>
                    <select
                        v-model="caseType"
                        class="border-input bg-transparent h-8 w-full rounded-md border px-2 text-xs shadow-xs focus:outline-none"
                    >
                        <option value="">All Types</option>
                        <option v-for="ct in caseTypes" :key="ct" :value="ct">
                            {{ ct }}
                        </option>
                    </select>
                </div>
            </template>

            <template v-if="report.filters.includes('violationType')">
                <div class="space-y-1">
                    <Label class="text-xs">Violation Type</Label>
                    <select
                        v-model="violationType"
                        class="border-input bg-transparent h-8 w-full rounded-md border px-2 text-xs shadow-xs focus:outline-none"
                    >
                        <option value="">All Types</option>
                        <option v-for="vt in violationTypes" :key="vt" :value="vt">
                            {{ vt }}
                        </option>
                    </select>
                </div>
            </template>

            <template v-if="report.filters.includes('monthYear')">
                <div class="grid grid-cols-2 gap-2">
                    <div class="space-y-1">
                        <Label class="text-xs">Month</Label>
                        <select
                            v-model="month"
                            class="border-input bg-transparent h-8 w-full rounded-md border px-2 text-xs shadow-xs focus:outline-none"
                        >
                            <option v-for="m in months" :key="m.value" :value="m.value">
                                {{ m.label }}
                            </option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <Label class="text-xs">Year</Label>
                        <Input v-model="year" type="number" :min="2020" :max="2099" class="h-8 text-xs" />
                    </div>
                </div>
            </template>

            <template v-if="report.filters.includes('year') && !report.filters.includes('monthYear')">
                <div class="space-y-1">
                    <Label class="text-xs">Year</Label>
                    <Input v-model="year" type="number" :min="2020" :max="2099" class="h-8 text-xs" />
                </div>
            </template>
        </CardContent>

        <CardFooter>
            <div class="flex w-full items-center gap-2">
                <Button class="flex-1" @click="download('excel')">
                    <FileSpreadsheet class="size-4" />
                    Generate
                </Button>

                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="outline" size="icon">
                            <ChevronDown class="size-4" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem @click="download('excel')">
                            <FileSpreadsheet class="mr-2 size-4" />
                            Download Excel
                        </DropdownMenuItem>
                        <DropdownMenuItem @click="download('pdf')">
                            <FileText class="mr-2 size-4" />
                            Download PDF
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </CardFooter>
    </Card>
</template>
