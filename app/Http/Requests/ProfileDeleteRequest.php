<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfileDeleteRequest extends FormRequest
{
    protected $errorBag = 'userDeletion';

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['password' => ['required', 'current_password']];
    }
}
