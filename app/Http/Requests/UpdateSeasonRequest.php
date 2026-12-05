<?php

namespace App\Http\Requests;

use App\SeasonStatus;
use Illuminate\Validation\Rule;

class UpdateSeasonRequest extends StoreSeasonRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status' => ['required', Rule::enum(SeasonStatus::class)],
        ];
    }
}
