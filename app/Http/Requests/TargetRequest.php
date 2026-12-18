<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TargetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'team_id'=>'required|exists:teams,id',
            'name'=>'required|string|max:255',
            'type'=>'required"in:api,ssl,uptime',
            'url'=>'required|url',
            'method'=>'required|in:GET,POST,PUT,DELETE',
            'interval_seconds'=>'required|integer|min:10'
        ];
    }
}
