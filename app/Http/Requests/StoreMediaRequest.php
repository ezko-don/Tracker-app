<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Carbon\Carbon;

class StoreMediaRequest extends FormRequest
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
            
            // Media-specific fields
            'campaign_name' => 'required|string|max:120',
            'assets' => 'required|array|min:1',
            'assets.*' => 'in:Video,Photo,GIF,Audio,Live-stream,Other',
            'platforms' => 'required|array|min:1',
            'platforms.*' => 'in:Instagram,TikTok,Facebook,YouTube,Website,Print,Other',
            'dimensions' => 'nullable|string|max:500',
            'aspect_ratio' => 'nullable|string|max:50',
            'duration' => 'nullable|integer|min:1|max:7200', // Max 2 hours
            'guidelines_url' => 'nullable|url|max:255',
            'deadline' => 'required|date|after:' . now()->addBusinessDays(3)->format('Y-m-d'),
            'budget' => 'nullable|numeric|min:0|max:999999.99',
            'additional_notes' => 'nullable|string|max:2000',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'campaign_name.required' => 'Please provide a campaign/project name.',
            'campaign_name.max' => 'Campaign name cannot exceed 120 characters.',
            'assets.required' => 'Please select at least one required asset type.',
            'platforms.required' => 'Please select at least one usage platform.',
            'deadline.required' => 'Please specify a deadline for your media request.',
            'deadline.after' => 'Deadline must be at least 3 business days from today.',
            'duration.max' => 'Duration cannot exceed 2 hours (7200 seconds).',
            'budget.numeric' => 'Budget must be a valid number.',
            'guidelines_url.url' => 'Brand guidelines must be a valid URL.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'ticket_type' => 'MEDIA',
            'priority' => $this->priority ?? 'NORMAL',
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
            'ticket_type' => 'MEDIA',
            'attachments' => $validated['attachments'] ?? [],
            'media_data' => [
                'ticket_id' => null, // Will be set by service
                'campaign_name' => $validated['campaign_name'],
                'assets_json' => $validated['assets'],
                'platforms_json' => $validated['platforms'],
                'dimensions' => $validated['dimensions'] ?? null,
                'aspect_ratio' => $validated['aspect_ratio'] ?? null,
                'duration' => $validated['duration'] ?? null,
                'guidelines_url' => $validated['guidelines_url'] ?? null,
                'deadline' => $validated['deadline'],
                'budget' => $validated['budget'] ?? null,
            ],
        ];
    }
}
