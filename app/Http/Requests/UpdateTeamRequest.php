<?php

namespace App\Http\Requests;

class UpdateTeamRequest extends StoreTeamRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('edit teams') ?? false;
    }
}
