<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateParticipantRequest extends ParticipantFormRequest
{
    public function rules(): array
    {
        $rules = $this->participantRules();
        $rules['email'][] = Rule::unique('participants', 'email')->ignore($this->route('participant'));
        $rules['remove_photo'] = ['nullable', 'boolean'];

        return $rules;
    }
}
