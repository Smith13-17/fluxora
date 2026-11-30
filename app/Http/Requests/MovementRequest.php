<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['entrada', 'salida', 'traslado'])],
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'from_warehouse_id' => ['nullable', 'required_if:type,salida,traslado', 'exists:warehouses,id'],
            'to_warehouse_id' => ['nullable', 'required_if:type,entrada,traslado', 'exists:warehouses,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'from_warehouse_id.required_if' => 'Selecciona la bodega de origen.',
            'to_warehouse_id.required_if' => 'Selecciona la bodega de destino.',
        ];
    }
}
