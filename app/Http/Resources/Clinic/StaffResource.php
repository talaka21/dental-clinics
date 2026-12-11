<?php

namespace App\Http\Resources\Clinic;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StaffResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->user_id,
            'email' => $this->email,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => trim($this->first_name . ' ' . $this->last_name),
            'status' => $this->status, // active | inactive
            'joined_at' => $this->joined_at,
            'role' => [
                'id' => $this->role_id,
                'name' => $this->role_name,
            ],
            'branches' => $this->branches ?? [],
        ];
    }
}
