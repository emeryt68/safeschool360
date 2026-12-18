<?php

namespace App\Http\Requests;

use App\Enums\Priority;
use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Incident::class);
    }

    public static function rulesFor(): array
    {
        return [
            'location_id' => ['required', 'string', 'size:26'],
            'category_id' => ['required', 'integer'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
        ];
    }

    public function rules(): array
    {
        return self::rulesFor();
    }

    public static function messagesFor(): array
    {
        return [
            'location_id.required' => 'Wybierz lokalizację.',
            'category_id.required' => 'Wybierz kategorię.',
            'description.required' => 'Opisz zdarzenie.',
            'description.min' => 'Opis musi mieć co najmniej 10 znaków.',
            'description.max' => 'Opis może mieć najwyżej 2000 znaków.',
        ];
    }

    public function messages(): array
    {
        return self::messagesFor();
    }
}
