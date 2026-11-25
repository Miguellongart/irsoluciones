<?php

namespace App\Http\Requests\Api\V1;

use App\Support\ServiceRequestIntake;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Las mismas reglas que el formulario web, más los servicios y rubros elegidos.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...ServiceRequestIntake::rules(),
            'services' => ['array', 'max:30'],
            'services.*' => ['integer', 'exists:services,id'],
            'categories' => ['array', 'max:31'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ServiceRequestIntake::messages();
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (blank($this->input('services')) && blank($this->input('categories'))) {
                    $validator->errors()->add('services', 'Elegí al menos un servicio.');
                }
            },
        ];
    }
}
