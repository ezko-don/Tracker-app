<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware/policies
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
            'priority' => 'sometimes|in:LOW,NORMAL,HIGH,URGENT',
            'category' => 'nullable|string|max:100',
            'ticket_type' => 'required|in:GENERAL,MEDIA,DESIGN',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:30720|mimes:jpg,jpeg,png,gif,svg,pdf,zip,psd,ai,mp4,mov,wav,mp3,txt,doc,docx',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'subject.required' => 'Please provide a subject for your ticket.',
            'body.required' => 'Please describe your request in detail.',
            'body.max' => 'The description cannot exceed 10,000 characters.',
            'attachments.max' => 'You can upload a maximum of 5 files.',
            'attachments.*.max' => 'Each file must be smaller than 30MB.',
            'attachments.*.mimes' => 'File type not supported. Allowed: jpg, png, gif, svg, pdf, zip, psd, ai, mp4, mov, wav, mp3, txt, doc, docx',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'ticket_type' => $this->ticket_type ?? 'GENERAL',
            'priority' => $this->priority ?? 'NORMAL',
        ]);
    }
}
