<?php

namespace App\Http\Requests;

class StoreParticipantRequest extends ParticipantFormRequest
{
    public function rules(): array
    {
        $rules = $this->participantRules();
        $rules['email'][] = 'unique:participants,email';

        return $rules;
    }
}
