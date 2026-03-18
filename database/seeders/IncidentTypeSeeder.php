<?php

namespace Database\Seeders;

use App\Models\IncidentCategory;
use App\Models\IncidentType;
use Illuminate\Database\Seeder;

class IncidentTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Creates 3 incident categories and 7 incident types with
     * complete field_schema definitions matching existing hardcoded models.
     */
    public function run(): void
    {
        $trafficEnforcement = IncidentCategory::query()->firstOrCreate(
            ['name' => 'Traffic Enforcement'],
            ['icon' => 'Shield', 'color' => 'blue', 'sort_order' => 1],
        );

        $environmental = IncidentCategory::query()->firstOrCreate(
            ['name' => 'Environmental'],
            ['icon' => 'Leaf', 'color' => 'green', 'sort_order' => 2],
        );

        $services = IncidentCategory::query()->firstOrCreate(
            ['name' => 'Services'],
            ['icon' => 'Headset', 'color' => 'purple', 'sort_order' => 3],
        );

        $violationTypeField = [
            'key' => 'violation_type',
            'type' => 'select',
            'label' => 'Violation Type',
            'required' => true,
            'sort_order' => 1,
            'options' => [
                'Back Ride No Helmet', 'Substandard Helmet', 'No Helmet',
                'No Helmet and No License', 'DTS', 'Illegal Parking',
                'Double Parking', 'One Way Violation', 'Counterflow',
                'Obstruction', 'No Sticker', 'Expired Sticker', 'No License',
                'Illegal Truck Ban', 'Illegal Passenger Boarding', 'No Entry',
                'Trespassing', 'Reckless Driving', 'Unattended Vehicle',
                'Illegal Vendor', 'Other',
            ],
        ];

        $vehicleTypeField = [
            'key' => 'vehicle_type',
            'type' => 'select',
            'label' => 'Vehicle Type',
            'required' => false,
            'sort_order' => 2,
            'options' => [
                'Single Motor', 'Private Vehicle (Car)', 'Private Vehicle (SUV/Van)',
                'Tricycle', 'E-Trike', 'Pedicab', 'L300/Multicab', 'Truck',
                'PUV/Bus', 'Bicycle', 'E-Bike', 'Other',
            ],
        ];

        $plateNumberField = [
            'key' => 'plate_number',
            'type' => 'text',
            'label' => 'Plate Number',
            'required' => false,
            'sort_order' => 3,
        ];

        $types = [
            [
                'name' => 'Violation w/ OVR',
                'slug' => 'vio-ovr',
                'description' => 'Traffic violation with Official Violation Receipt',
                'icon' => 'FileWarning',
                'incident_category_id' => $trafficEnforcement->id,
                'sort_order' => 1,
                'is_active' => true,
                'allowed_roles' => ['admin', 'operator', 'enforcer'],
                'doc_number_module' => 'violation',
                'doc_number_suffix' => '-A',
                'field_schema' => [
                    $violationTypeField,
                    $vehicleTypeField,
                    $plateNumberField,
                    ['key' => 'enforcer_name', 'type' => 'combobox', 'label' => 'CTPMO Enforcer', 'required' => false, 'sort_order' => 4, 'options' => [], 'allow_custom' => true],
                    ['key' => 'ovr_number', 'type' => 'text', 'label' => 'OVR / Citation Number', 'required' => true, 'sort_order' => 5],
                    ['key' => 'photo_before', 'type' => 'photo', 'label' => 'Photo Before', 'required' => false, 'sort_order' => 6],
                    ['key' => 'photo_after', 'type' => 'photo', 'label' => 'Photo After', 'required' => false, 'sort_order' => 7],
                    ['key' => 'photo_ovr', 'type' => 'photo', 'label' => 'OVR Photo', 'required' => false, 'sort_order' => 8],
                ],
            ],
            [
                'name' => 'Violation w/o OVR',
                'slug' => 'vio-no-ovr',
                'description' => 'Traffic violation without Official Violation Receipt',
                'icon' => 'AlertTriangle',
                'incident_category_id' => $trafficEnforcement->id,
                'sort_order' => 2,
                'is_active' => true,
                'allowed_roles' => ['admin', 'operator', 'enforcer'],
                'doc_number_module' => 'violation',
                'doc_number_suffix' => '',
                'field_schema' => [
                    $violationTypeField,
                    $vehicleTypeField,
                    $plateNumberField,
                    ['key' => 'action_taken', 'type' => 'textarea', 'label' => 'Action Taken', 'required' => true, 'sort_order' => 4],
                    ['key' => 'outcome', 'type' => 'select', 'label' => 'Outcome', 'required' => true, 'sort_order' => 5, 'options' => ['Resolved', 'Unresolved', 'Pending']],
                    ['key' => 'photo_before', 'type' => 'photo', 'label' => 'Photo Before', 'required' => false, 'sort_order' => 6],
                    ['key' => 'photo_after', 'type' => 'photo', 'label' => 'Photo After', 'required' => false, 'sort_order' => 7],
                ],
            ],
            [
                'name' => 'Vehicular Accident',
                'slug' => 'accident',
                'description' => 'Vehicular accident incident report',
                'icon' => 'Car',
                'incident_category_id' => $trafficEnforcement->id,
                'sort_order' => 3,
                'is_active' => true,
                'allowed_roles' => ['admin', 'operator'],
                'doc_number_module' => 'accident',
                'doc_number_suffix' => '-MA',
                'field_schema' => [
                    ['key' => 'party_type', 'type' => 'select', 'label' => 'Party Type', 'required' => true, 'sort_order' => 1, 'options' => ['Individual', 'Pedestrian', 'Passenger']],
                    ['key' => 'vehicles_involved', 'type' => 'text', 'label' => 'Vehicles Involved', 'required' => true, 'sort_order' => 2],
                    ['key' => 'ovr_number', 'type' => 'text', 'label' => 'OVR Number', 'required' => false, 'sort_order' => 3],
                    ['key' => 'photo_scene', 'type' => 'photo', 'label' => 'Scene Photo', 'required' => false, 'sort_order' => 4],
                    ['key' => 'photo_ovr', 'type' => 'photo', 'label' => 'OVR Photo', 'required' => false, 'sort_order' => 5],
                ],
            ],
            [
                'name' => 'Apprehension',
                'slug' => 'apprehension',
                'description' => 'Traffic apprehension with confiscation',
                'icon' => 'ShieldAlert',
                'incident_category_id' => $trafficEnforcement->id,
                'sort_order' => 4,
                'is_active' => true,
                'allowed_roles' => ['admin', 'operator', 'enforcer'],
                'doc_number_module' => 'apprehension',
                'doc_number_suffix' => '-R',
                'field_schema' => [
                    $violationTypeField,
                    $vehicleTypeField,
                    array_merge($plateNumberField, ['required' => true]),
                    ['key' => 'ctpmo_name', 'type' => 'combobox', 'label' => 'CTPMO / Apprehending Officer', 'required' => true, 'sort_order' => 4, 'options' => [], 'allow_custom' => true],
                    ['key' => 'ovr_number', 'type' => 'text', 'label' => 'NV-Series OVR Number', 'required' => true, 'sort_order' => 5],
                    ['key' => 'photo_scene', 'type' => 'photo', 'label' => 'Scene Photo', 'required' => false, 'sort_order' => 6],
                    ['key' => 'photo_ovr', 'type' => 'photo', 'label' => 'OVR Photo', 'required' => false, 'sort_order' => 7],
                ],
            ],
            [
                'name' => 'CCTV Footage Request',
                'slug' => 'request',
                'description' => 'Request for CCTV footage review',
                'icon' => 'FileSearch',
                'incident_category_id' => $services->id,
                'sort_order' => 1,
                'is_active' => true,
                'allowed_roles' => ['admin', 'operator'],
                'doc_number_module' => 'cctv_request',
                'doc_number_suffix' => '',
                'field_schema' => [
                    ['key' => 'case_type', 'type' => 'select', 'label' => 'Case Type', 'required' => true, 'sort_order' => 1, 'options' => [
                        'Theft', 'Robbery / Hold-up', 'Physical Injury',
                        'Vehicular Accident', 'Hit and Run', 'Missing / Lost Item',
                        'Missing Person', 'Missing Animal', 'Damage to Property',
                        'Malicious Mischief', 'Estafa', 'Carnapping', 'Scandal',
                        'Stabbing Incident', 'Road Rage', 'Criminal Case',
                        'Illegal Parking / Obstruction', 'Traffic Violation', 'Other',
                    ]],
                    ['key' => 'case_type_other', 'type' => 'text', 'label' => 'Case Type (Other)', 'required' => false, 'sort_order' => 2],
                    ['key' => 'requesting_party', 'type' => 'text', 'label' => 'Received By (MO)', 'required' => false, 'sort_order' => 3],
                    ['key' => 'result', 'type' => 'select', 'label' => 'Result', 'required' => false, 'sort_order' => 4, 'options' => ['POSITIVE', 'NEGATIVE', 'PENDING']],
                    ['key' => 'status', 'type' => 'select', 'label' => 'Status', 'required' => false, 'sort_order' => 5, 'options' => ['open', 'for_approval', 'approved', 'closed']],
                    ['key' => 'csp_number', 'type' => 'text', 'label' => 'CSP Number', 'required' => false, 'sort_order' => 6],
                    ['key' => 'approved_by', 'type' => 'text', 'label' => 'Approved By', 'required' => false, 'sort_order' => 7],
                    ['key' => 'approved_at', 'type' => 'date', 'label' => 'Approved At', 'required' => false, 'sort_order' => 8],
                    ['key' => 'photo_scene', 'type' => 'photo', 'label' => 'Scene Photo', 'required' => false, 'sort_order' => 9],
                ],
            ],
            [
                'name' => 'Waste Disposal',
                'slug' => 'waste',
                'description' => 'Illegal waste disposal incident',
                'icon' => 'Trash2',
                'incident_category_id' => $environmental->id,
                'sort_order' => 1,
                'is_active' => true,
                'allowed_roles' => ['admin', 'operator'],
                'doc_number_module' => 'waste_disposal',
                'doc_number_suffix' => '',
                'field_schema' => [
                    ['key' => 'action_taken', 'type' => 'textarea', 'label' => 'Action Taken', 'required' => true, 'sort_order' => 1],
                    ['key' => 'cenro_notes', 'type' => 'textarea', 'label' => 'CENRO Notes', 'required' => false, 'sort_order' => 2],
                    ['key' => 'cleanup_at', 'type' => 'date', 'label' => 'Cleanup Date/Time', 'required' => false, 'sort_order' => 3],
                    ['key' => 'photo_before', 'type' => 'photo', 'label' => 'Photo Before', 'required' => true, 'sort_order' => 4],
                    ['key' => 'photo_after', 'type' => 'photo', 'label' => 'Photo After', 'required' => true, 'sort_order' => 5],
                ],
            ],
            [
                'name' => 'Electrical Incident',
                'slug' => 'electrical',
                'description' => 'Electrical hazard or incident report',
                'icon' => 'Zap',
                'incident_category_id' => $environmental->id,
                'sort_order' => 2,
                'is_active' => true,
                'allowed_roles' => ['admin', 'operator'],
                'doc_number_module' => 'electrical',
                'doc_number_suffix' => '-E',
                'field_schema' => [
                    ['key' => 'action_taken', 'type' => 'textarea', 'label' => 'Action Taken / Response', 'required' => true, 'sort_order' => 1],
                    ['key' => 'photo_scene', 'type' => 'photo', 'label' => 'Incident Photo', 'required' => false, 'sort_order' => 2],
                ],
            ],
        ];

        foreach ($types as $typeData) {
            IncidentType::query()->firstOrCreate(
                ['slug' => $typeData['slug']],
                $typeData,
            );
        }
    }
}
