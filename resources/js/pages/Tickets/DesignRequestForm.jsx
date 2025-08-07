import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PaperClipIcon, XMarkIcon, ExclamationTriangleIcon } from '@heroicons/react/24/outline';

export default function DesignRequestForm({ auth }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        // Basic ticket fields
        subject: '',
        body: '',
        priority: 'NORMAL',
        category: 'DESIGN',
        ticket_type: 'DESIGN',
        
        // Design-specific fields
        full_name: '',
        department: '',
        email: '',
        phone: '',
        event_name: '',
        event_date: '',
        event_time: '',
        event_venue: '',
        design_type: '',
        design_purpose: '',
        target_audience: '',
        key_message: '',
        preferred_colors: '',
        text_content: '',
        dimensions: '',
        quantity: '',
        deadline: '',
        additional_requirements: '',
        brand_guidelines: false,
        high_resolution: false,
        partner_logos: false,
        consent_forms: false,
        attachments: []
    });

    const [dragActive, setDragActive] = useState(false);

    const departments = [
        'Career Development Services',
        'Corporate and Legal Affairs',
        'Dean of Students Office / Student Affairs',
        'iBiz@iLabAfrica',
        'Office of Faculty Affairs',
        'Office of Graduate Studies (OGS)',
        'Partnership Office',
        'Research Services',
        'Student Council',
        'Strathmore Administration Office',
        'Strathmore People and Culture (PnC)',
        'Strathmore Finance Office',
        'Strathmore Admissions Office',
        'Strathmore University Foundation',
        'Strathmore University Medical Centre (SUMC)',
        'Strathmore Financial Aid'
    ];

    const designTypes = [
        'Poster/Flyer',
        'Banner',
        'Brochure',
        'Business Card',
        'Certificate',
        'Invitation',
        'Logo Design',
        'Social Media Graphics',
        'Presentation Template',
        'Newsletter',
        'Report Cover',
        'Other'
    ];

    const handleSubmit = (e) => {
        e.preventDefault();
        
        // Set subject based on design type and event name
        const subject = `Design Request: ${data.design_type} - ${data.event_name || 'Untitled'}`;
        
        const formData = new FormData();
        const submitData = { ...data, subject };
        
        Object.keys(submitData).forEach(key => {
            if (key === 'attachments') {
                submitData.attachments.forEach((file, index) => {
                    formData.append(`attachments[${index}]`, file);
                });
            } else {
                formData.append(key, submitData[key]);
            }
        });

        post(route('tickets.store'), {
            data: formData,
            forceFormData: true,
            onSuccess: () => reset(),
        });
    };

    const handleFileUpload = (files) => {
        const newFiles = Array.from(files).filter(file => {
            const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'image/svg+xml'];
            const maxSize = 10 * 1024 * 1024; // 10MB
            return validTypes.includes(file.type) && file.size <= maxSize;
        });
        
        setData('attachments', [...data.attachments, ...newFiles]);
    };

    const removeFile = (index) => {
        const newFiles = data.attachments.filter((_, i) => i !== index);
        setData('attachments', newFiles);
    };

    const handleDrag = (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (e.type === "dragenter" || e.type === "dragover") {
            setDragActive(true);
        } else if (e.type === "dragleave") {
            setDragActive(false);
        }
    };

    const handleDrop = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setDragActive(false);
        
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            handleFileUpload(e.dataTransfer.files);
        }
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={<h2 className="font-semibold text-xl text-gray-800 leading-tight">Design Request Form</h2>}
        >
            <Head title="Design Request Form" />

            <div className="py-12">
                <div className="max-w-4xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 bg-white border-b border-gray-200">
                            <div className="mb-6">
                                <h1 className="text-2xl font-bold text-gray-900 mb-4">DESIGN REQUEST FORM</h1>
                                <p className="text-sm text-gray-600 mb-4">"*" indicates required fields</p>
                                
                                <div className="bg-blue-50 border-l-4 border-blue-400 p-4 mb-6">
                                    <div className="flex">
                                        <div className="flex-shrink-0">
                                            <ExclamationTriangleIcon className="h-5 w-5 text-blue-400" />
                                        </div>
                                        <div className="ml-3">
                                            <h3 className="text-sm font-medium text-blue-800">Design Request Guidelines</h3>
                                            <div className="mt-2 text-sm text-blue-700">
                                                <ul className="list-disc list-inside space-y-1">
                                                    <li>All design requests should be made using this form</li>
                                                    <li>Requests should be made a week prior to when you expect to receive completed designs</li>
                                                    <li>A maximum of three (3) revisions are allowed per request</li>
                                                    <li>Attach high-resolution pictures and partner logos if applicable</li>
                                                    <li>Ensure consent forms are filled for image usage permissions</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <form onSubmit={handleSubmit} className="space-y-6">
                                {/* Personal Information */}
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-2">
                                            Full Name *
                                        </label>
                                        <input
                                            type="text"
                                            value={data.full_name}
                                            onChange={(e) => setData('full_name', e.target.value)}
                                            className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            required
                                        />
                                        {errors.full_name && <p className="mt-1 text-sm text-red-600">{errors.full_name}</p>}
                                    </div>

                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-2">
                                            Department *
                                        </label>
                                        <select
                                            value={data.department}
                                            onChange={(e) => setData('department', e.target.value)}
                                            className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            required
                                        >
                                            <option value="">Select Department</option>
                                            {departments.map((dept) => (
                                                <option key={dept} value={dept}>{dept}</option>
                                            ))}
                                        </select>
                                        {errors.department && <p className="mt-1 text-sm text-red-600">{errors.department}</p>}
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-2">
                                            Email Address *
                                        </label>
                                        <input
                                            type="email"
                                            value={data.email}
                                            onChange={(e) => setData('email', e.target.value)}
                                            className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            required
                                        />
                                        {errors.email && <p className="mt-1 text-sm text-red-600">{errors.email}</p>}
                                    </div>

                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-2">
                                            Phone Number
                                        </label>
                                        <input
                                            type="tel"
                                            value={data.phone}
                                            onChange={(e) => setData('phone', e.target.value)}
                                            className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        />
                                        {errors.phone && <p className="mt-1 text-sm text-red-600">{errors.phone}</p>}
                                    </div>
                                </div>

                                {/* Event Information */}
                                <div className="border-t pt-6">
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Event Information</h3>
                                    
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">
                                                Event Name *
                                            </label>
                                            <input
                                                type="text"
                                                value={data.event_name}
                                                onChange={(e) => setData('event_name', e.target.value)}
                                                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                required
                                            />
                                            {errors.event_name && <p className="mt-1 text-sm text-red-600">{errors.event_name}</p>}
                                        </div>

                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">
                                                Event Date *
                                            </label>
                                            <input
                                                type="date"
                                                value={data.event_date}
                                                onChange={(e) => setData('event_date', e.target.value)}
                                                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                required
                                            />
                                            {errors.event_date && <p className="mt-1 text-sm text-red-600">{errors.event_date}</p>}
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">
                                                Event Time
                                            </label>
                                            <input
                                                type="time"
                                                value={data.event_time}
                                                onChange={(e) => setData('event_time', e.target.value)}
                                                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            />
                                        </div>

                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">
                                                Event Venue
                                            </label>
                                            <input
                                                type="text"
                                                value={data.event_venue}
                                                onChange={(e) => setData('event_venue', e.target.value)}
                                                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            />
                                        </div>
                                    </div>
                                </div>

                                {/* Design Specifications */}
                                <div className="border-t pt-6">
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Design Specifications</h3>
                                    
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">
                                                Design Type *
                                            </label>
                                            <select
                                                value={data.design_type}
                                                onChange={(e) => setData('design_type', e.target.value)}
                                                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                required
                                            >
                                                <option value="">Select Design Type</option>
                                                {designTypes.map((type) => (
                                                    <option key={type} value={type}>{type}</option>
                                                ))}
                                            </select>
                                            {errors.design_type && <p className="mt-1 text-sm text-red-600">{errors.design_type}</p>}
                                        </div>

                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">
                                                Dimensions/Size
                                            </label>
                                            <input
                                                type="text"
                                                value={data.dimensions}
                                                onChange={(e) => setData('dimensions', e.target.value)}
                                                placeholder="e.g., A4, 1920x1080px, 3x2 feet"
                                                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            />
                                        </div>
                                    </div>

                                    <div className="mt-4">
                                        <label className="block text-sm font-medium text-gray-700 mb-2">
                                            Design Purpose *
                                        </label>
                                        <textarea
                                            value={data.design_purpose}
                                            onChange={(e) => setData('design_purpose', e.target.value)}
                                            rows={3}
                                            placeholder="Describe the purpose and context of this design"
                                            className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            required
                                        />
                                        {errors.design_purpose && <p className="mt-1 text-sm text-red-600">{errors.design_purpose}</p>}
                                    </div>

                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">
                                                Target Audience
                                            </label>
                                            <input
                                                type="text"
                                                value={data.target_audience}
                                                onChange={(e) => setData('target_audience', e.target.value)}
                                                placeholder="e.g., Students, Faculty, General Public"
                                                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            />
                                        </div>

                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">
                                                Quantity Needed
                                            </label>
                                            <input
                                                type="number"
                                                value={data.quantity}
                                                onChange={(e) => setData('quantity', e.target.value)}
                                                min="1"
                                                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            />
                                        </div>
                                    </div>

                                    <div className="mt-4">
                                        <label className="block text-sm font-medium text-gray-700 mb-2">
                                            Key Message/Content *
                                        </label>
                                        <textarea
                                            value={data.key_message}
                                            onChange={(e) => setData('key_message', e.target.value)}
                                            rows={3}
                                            placeholder="What is the main message or content to be included?"
                                            className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            required
                                        />
                                        {errors.key_message && <p className="mt-1 text-sm text-red-600">{errors.key_message}</p>}
                                    </div>

                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">
                                                Preferred Colors
                                            </label>
                                            <input
                                                type="text"
                                                value={data.preferred_colors}
                                                onChange={(e) => setData('preferred_colors', e.target.value)}
                                                placeholder="e.g., Blue and white, University colors"
                                                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            />
                                        </div>

                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">
                                                Deadline *
                                            </label>
                                            <input
                                                type="date"
                                                value={data.deadline}
                                                onChange={(e) => setData('deadline', e.target.value)}
                                                min={new Date().toISOString().split('T')[0]}
                                                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                required
                                            />
                                            {errors.deadline && <p className="mt-1 text-sm text-red-600">{errors.deadline}</p>}
                                        </div>
                                    </div>

                                    <div className="mt-4">
                                        <label className="block text-sm font-medium text-gray-700 mb-2">
                                            Additional Requirements
                                        </label>
                                        <textarea
                                            value={data.additional_requirements}
                                            onChange={(e) => setData('additional_requirements', e.target.value)}
                                            rows={3}
                                            placeholder="Any specific requirements, style preferences, or additional information"
                                            className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        />
                                    </div>
                                </div>

                                {/* Requirements Checklist */}
                                <div className="border-t pt-6">
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Requirements Checklist</h3>
                                    
                                    <div className="space-y-3">
                                        <label className="flex items-center">
                                            <input
                                                type="checkbox"
                                                checked={data.brand_guidelines}
                                                onChange={(e) => setData('brand_guidelines', e.target.checked)}
                                                className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                            />
                                            <span className="ml-2 text-sm text-gray-700">
                                                I will follow Strathmore University brand guidelines
                                            </span>
                                        </label>

                                        <label className="flex items-center">
                                            <input
                                                type="checkbox"
                                                checked={data.high_resolution}
                                                onChange={(e) => setData('high_resolution', e.target.checked)}
                                                className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                            />
                                            <span className="ml-2 text-sm text-gray-700">
                                                I have attached high-resolution images (if applicable)
                                            </span>
                                        </label>

                                        <label className="flex items-center">
                                            <input
                                                type="checkbox"
                                                checked={data.partner_logos}
                                                onChange={(e) => setData('partner_logos', e.target.checked)}
                                                className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                            />
                                            <span className="ml-2 text-sm text-gray-700">
                                                I have attached partner logos (if applicable)
                                            </span>
                                        </label>

                                        <label className="flex items-center">
                                            <input
                                                type="checkbox"
                                                checked={data.consent_forms}
                                                onChange={(e) => setData('consent_forms', e.target.checked)}
                                                className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                            />
                                            <span className="ml-2 text-sm text-gray-700">
                                                All image owners have filled consent forms for usage permission
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                {/* File Upload */}
                                <div className="border-t pt-6">
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">File Attachments</h3>
                                    
                                    <div
                                        className={`border-2 border-dashed rounded-lg p-6 text-center ${
                                            dragActive ? 'border-blue-400 bg-blue-50' : 'border-gray-300'
                                        }`}
                                        onDragEnter={handleDrag}
                                        onDragLeave={handleDrag}
                                        onDragOver={handleDrag}
                                        onDrop={handleDrop}
                                    >
                                        <PaperClipIcon className="mx-auto h-12 w-12 text-gray-400" />
                                        <div className="mt-4">
                                            <label htmlFor="file-upload" className="cursor-pointer">
                                                <span className="mt-2 block text-sm font-medium text-gray-900">
                                                    Drop files here or click to upload
                                                </span>
                                                <input
                                                    id="file-upload"
                                                    name="file-upload"
                                                    type="file"
                                                    className="sr-only"
                                                    multiple
                                                    accept="image/*,.pdf,.svg"
                                                    onChange={(e) => handleFileUpload(e.target.files)}
                                                />
                                            </label>
                                            <p className="mt-1 text-xs text-gray-500">
                                                PNG, JPG, GIF, PDF, SVG up to 10MB each
                                            </p>
                                        </div>
                                    </div>

                                    {data.attachments.length > 0 && (
                                        <div className="mt-4">
                                            <h4 className="text-sm font-medium text-gray-900 mb-2">Attached Files:</h4>
                                            <ul className="space-y-2">
                                                {data.attachments.map((file, index) => (
                                                    <li key={index} className="flex items-center justify-between bg-gray-50 px-3 py-2 rounded">
                                                        <span className="text-sm text-gray-700">{file.name}</span>
                                                        <button
                                                            type="button"
                                                            onClick={() => removeFile(index)}
                                                            className="text-red-500 hover:text-red-700"
                                                        >
                                                            <XMarkIcon className="h-4 w-4" />
                                                        </button>
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    )}
                                </div>

                                {/* Submit Button */}
                                <div className="border-t pt-6">
                                    <div className="flex justify-end">
                                        <button
                                            type="submit"
                                            disabled={processing}
                                            className="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-50"
                                        >
                                            {processing ? 'Submitting...' : 'Submit Design Request'}
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
