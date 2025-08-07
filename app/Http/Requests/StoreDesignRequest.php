<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDesignRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            // Base ticket fields
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
            'priority' => 'sometimes|in:LOW,NORMAL,HIGH,URGENT',
            'category' => 'nullable|string|max:100',
            'attachments' => 'nullable|array|max:10',
            'attachments.*' => 'file|max:30720|mimes:jpg,jpeg,png,gif,svg,pdf,zip,psd,ai,mp4,mov,wav,mp3,txt,doc,docx',
            
            // Design-specific fields
            'deliverable_type' => 'required|in:Logo,Flyer,Banner,Infographic,UI Mock-up,Slide-deck,Other',
            'size_format' => 'nullable|string|max:100',
            'style_guide' => 'nullable|file|max:30720|mimes:pdf,zip,psd,ai',
            'color_palette' => 'nullable|array',
            'color_palette.*' => 'string|regex:/^#[0-9A-Fa-f]{6}$/',
            'copy_text' => 'nullable|string|max:5000',
            'stock_license_needed' => 'boolean',
            'deadline' => 'required|date|after:today',
            'priority_override' => 'required|in:STANDARD,RUSH',
            'additional_notes' => 'nullable|string|max:2000',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'deliverable_type.required' => 'Please select the type of design deliverable.',
            'deliverable_type.in' => 'Please select a valid deliverable type.',
            'deadline.required' => 'Please specify a deadline for your design request.',
            'deadline.after' => 'Deadline must be in the future.',
            'priority_override.required' => 'Please select standard or rush priority.',
            'color_palette.*.regex' => 'Color palette values must be valid hex colors (e.g., #FF0000).',
            'style_guide.mimes' => 'Style guide must be a PDF, ZIP, PSD, or AI file.',
            'copy_text.max' => 'Copy text cannot exceed 5,000 characters.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'ticket_type' => 'DESIGN',
            'priority' => $this->priority ?? 'NORMAL',
            'stock_license_needed' => $this->boolean('stock_license_needed'),
            'priority_override' => $this->priority_override ?? 'STANDARD',
        ]);
    }

    /**
     * Get the validated data formatted for the service.
     */
    public function getTicketData(): array
    {
        $validated = $this->validated();
        
        return [
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'priority' => $validated['priority'],
            'category' => $validated['category'] ?? null,
            'ticket_type' => 'DESIGN',
            'attachments' => $validated['attachments'] ?? [],
            'design_data' => [
                'ticket_id' => null, // Will be set by service
                'deliverable_type' => $validated['deliverable_type'],
                'size_format' => $validated['size_format'] ?? null,
                'style_guide_path' => null, // Will be set after file upload
                'color_palette_json' => $validated['color_palette'] ?? null,
                'copy_text' => $validated['copy_text'] ?? null,
                'stock_license_needed' => $validated['stock_license_needed'],
                'deadline' => $validated['deadline'],
                'priority_override' => $validated['priority_override'],
            ],
        ];
    }

    /**
     * Handle style guide file upload separately.
     */
    public function hasStyleGuide(): bool
    {
        return $this->hasFile('style_guide');
    }

    /**
     * Get the style guide file.
     */
    public function getStyleGuideFile(): ?\Illuminate\Http\UploadedFile
    {
        return $this->file('style_guide');
    }
}
