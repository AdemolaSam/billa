<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;

class PlanService
{
    public function createPlan(array $data): array
    {
        $result = DB::transaction(function () use ($data) {
            $this->user()->plan()->create([
                'name' => $data['name'],
                'amount' => $data['amount'],
                'included_units' => $data['included_units'],
                'overage_unit_amount' => $data['overage_unit_amount'],
                'active' => $data['active'],
            ]);
        });

        return PlanResource($result);
    }
}
