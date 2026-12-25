<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'user_name' => 'required|string|max:60',
            'email' => ['required', 'email', 'max:100', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($this->route('user'))],
            'role' => 'nullable|in:' . implode(',', User::roles()),
        ];
    }
}
