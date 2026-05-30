<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGudangRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && in_array($this->user()->role, ['mandor', 'owner']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        if ($user && $user->role === 'mandor') {
            return [
                'nama' => ['required', 'string', 'max:255'],
                'kode' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('gudang')->ignore($this->route('gudang'))],
                'is_active' => ['boolean'],
            ];
        } elseif ($user && $user->role === 'owner') {
            return [
                'min_suhu' => ['nullable', 'numeric'],
                'max_suhu' => ['nullable', 'numeric'],
                'min_kelembaban' => ['nullable', 'numeric'],
                'max_kelembaban' => ['nullable', 'numeric'],
            ];
        }

        return [];
    }
}
