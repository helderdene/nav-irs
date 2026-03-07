<?php

namespace Database\Seeders;

use App\Enums\Shift;
use App\Models\Operator;
use Illuminate\Database\Seeder;

class OperatorSeeder extends Seeder
{
    /**
     * 14 CCTV operators distributed across 4 teams.
     *
     * @var list<array{name: string, badge_number: string, team: string, shift: Shift}>
     */
    private const OPERATORS = [
        // Alpha Team (4 operators)
        ['name' => 'Juan Santos', 'badge_number' => 'CCTV-001', 'team' => 'Alpha', 'shift' => Shift::Morning],
        ['name' => 'Maria Garcia', 'badge_number' => 'CCTV-002', 'team' => 'Alpha', 'shift' => Shift::Afternoon],
        ['name' => 'Pedro Reyes', 'badge_number' => 'CCTV-003', 'team' => 'Alpha', 'shift' => Shift::Night],
        ['name' => 'Ana Cruz', 'badge_number' => 'CCTV-004', 'team' => 'Alpha', 'shift' => Shift::Morning],

        // Bravo Team (4 operators)
        ['name' => 'Roberto Mendoza', 'badge_number' => 'CCTV-005', 'team' => 'Bravo', 'shift' => Shift::Afternoon],
        ['name' => 'Elena Ramos', 'badge_number' => 'CCTV-006', 'team' => 'Bravo', 'shift' => Shift::Night],
        ['name' => 'Carlos Villanueva', 'badge_number' => 'CCTV-007', 'team' => 'Bravo', 'shift' => Shift::Morning],
        ['name' => 'Sofia Torres', 'badge_number' => 'CCTV-008', 'team' => 'Bravo', 'shift' => Shift::Afternoon],

        // Charlie Team (3 operators)
        ['name' => 'Miguel Dela Cruz', 'badge_number' => 'CCTV-009', 'team' => 'Charlie', 'shift' => Shift::Night],
        ['name' => 'Isabel Aquino', 'badge_number' => 'CCTV-010', 'team' => 'Charlie', 'shift' => Shift::Morning],
        ['name' => 'Rafael Bautista', 'badge_number' => 'CCTV-011', 'team' => 'Charlie', 'shift' => Shift::Afternoon],

        // Delta Team (3 operators)
        ['name' => 'Lucia Fernandez', 'badge_number' => 'CCTV-012', 'team' => 'Delta', 'shift' => Shift::Night],
        ['name' => 'Antonio Pascual', 'badge_number' => 'CCTV-013', 'team' => 'Delta', 'shift' => Shift::Morning],
        ['name' => 'Carmen Rivera', 'badge_number' => 'CCTV-014', 'team' => 'Delta', 'shift' => Shift::Afternoon],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::OPERATORS as $operator) {
            Operator::query()->firstOrCreate(
                ['badge_number' => $operator['badge_number']],
                [
                    'name' => $operator['name'],
                    'team' => $operator['team'],
                    'shift' => $operator['shift'],
                    'is_active' => true,
                ],
            );
        }
    }
}
