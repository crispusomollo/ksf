<?php

namespace Database\Seeders;

use App\Models\Education\Program;
use Illuminate\Database\Seeder;

class EducationSeeder extends Seeder
{
    public function run(): void
    {
        $schoolPrograms = [
            ['code' => 'PP1-PP2', 'name' => 'Pre-Primary (PP1 & PP2)', 'term_fee_amount' => 14500.00],
            ['code' => 'PRI-1-6', 'name' => 'Primary School (Grade 1–6)', 'term_fee_amount' => 18500.00],
            ['code' => 'JSS-7-9', 'name' => 'Junior Secondary (Grade 7–9)', 'term_fee_amount' => 24000.00],
        ];

        foreach ($schoolPrograms as $p) {
            Program::on('school_pgsql')->updateOrCreate(['code' => $p['code']], $p);
        }

        $institutePrograms = [
            ['code' => 'TVET-ICT', 'name' => 'Diploma in ICT & Software Engineering', 'term_fee_amount' => 32000.00],
            ['code' => 'TVET-ELEC', 'name' => 'Certificate in Electrical & Solar Tech', 'term_fee_amount' => 28000.00],
            ['code' => 'TVET-BUS', 'name' => 'Diploma in Accounting & Cooperative Mgmt', 'term_fee_amount' => 26000.00],
        ];

        foreach ($institutePrograms as $p) {
            Program::on('institute_pgsql')->updateOrCreate(['code' => $p['code']], $p);
        }
    }
}

