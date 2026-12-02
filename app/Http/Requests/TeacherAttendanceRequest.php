<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Absensi datang guru: koordinat GPS + foto JPEG dari kamera (data URL). */
class TeacherAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->canTeach();
    }

    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0'],
            'photo' => ['required', 'string', 'starts_with:data:image/jpeg;base64,', 'max:3500000'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.starts_with' => 'Foto harus diambil langsung dari kamera.',
            'photo.max' => 'Ukuran foto terlalu besar.',
        ];
    }
}
