import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PaperClipIcon, XMarkIcon, ExclamationTriangleIcon, VideoCameraIcon } from '@heroicons/react/24/outline';

export default function VideoPhotoRequestForm({ auth }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        subject: '', body: '', priority: 'NORMAL', category: 'MEDIA', ticket_type: 'MEDIA',
        full_name: '', department: '', email: '', phone: '',
        event_name: '', event_date: '', event_time: '', event_venue: '', event_type: '',
        event_description: '', expected_attendance: '', venue_type: '',
        photography_needed: false, videography_needed: false, livestream_needed: false,
        equipment_rental: false, audiovisual_support: false,
        key_moments: '', special_equipment: '', delivery_format: '', usage_purpose: '',
        deadline: '', special_instructions: '',
        policy_acknowledged: false, cancellation_notice: false, freelancer_acceptable: false,
        attachments: []
    });

    const [dragActive, setDragActive] = useState(false);

    const departments = [
        'Career Development Services', 'Corporate and Legal Affairs', 'Dean of Students Office / Student Affairs',
        'iBiz@iLabAfrica', 'Office of Faculty Affairs', 'Office of Graduate Studies (OGS)',
        'Partnership Office', 'Research Services', 'Student Council', 'Strathmore Administration Office',
        'Strathmore People and Culture (PnC)', 'Strathmore Finance Office', 'Strathmore Admissions Office',
        'Strathmore University Foundation', 'Strathmore University Medical Centre (SUMC)', 'Strathmore Financial Aid'
    ];

    const eventTypes = ['Conference/Symposium', 'Graduation Ceremony', 'Academic Lecture', 'Workshop/Training', 'Cultural Event', 'Sports Event', 'Awards Ceremony', 'Corporate Event', 'Student Activity', 'Other'];
    const venueTypes = ['Main Auditorium', 'Microsoft Auditorium', 'TransCentury Auditorium', 'Classroom', 'Outdoor Space', 'Other'];

    const handleSubmit = (e) => {
        e.preventDefault();
        const subject = `Video/Photo Request: ${data.event_name} - ${data.event_date}`;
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

        post(route('tickets.store'), { data: formData, forceFormData: true, onSuccess: () => reset() });
    };

    const handleFileUpload = (files) => {
        const newFiles = Array.from(files).filter(file => {
            const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'video/mp4'];
            return validTypes.includes(file.type) && file.size <= 50 * 1024 * 1024;
        });
        setData('attachments', [...data.attachments, ...newFiles]);
    };

    const removeFile = (index) => setData('attachments', data.attachments.filter((_, i) => i !== index));

    const handleDrag = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setDragActive(e.type === "dragenter" || e.type === "dragover");
    };

    const handleDrop = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setDragActive(false);
        if (e.dataTransfer.files?.[0]) handleFileUpload(e.dataTransfer.files);
    };

    return (
        <AuthenticatedLayout user={auth.user} header={<h2 className="font-semibold text-xl text-gray-800 leading-tight">Video & Photography Request</h2>}>
            <Head title="Video & Photography Request" />
            <div className="py-12">
                <div className="max-w-4xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 bg-white border-b border-gray-200">
                            <div className="mb-6">
                                <h1 className="text-2xl font-bold text-gray-900 mb-4 flex items-center">
                                    <VideoCameraIcon className="h-8 w-8 mr-3 text-blue-600" />
                                    VIDEO AND PHOTOGRAPHY PRODUCTION REQUEST
                                </h1>
                                <p className="text-sm text-gray-600 mb-4">"*" indicates required fields</p>
                                
                                <div className="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
                                    <div className="flex">
                                        <ExclamationTriangleIcon className="h-5 w-5 text-yellow-400 flex-shrink-0" />
                                        <div className="ml-3">
                                            <h3 className="text-sm font-medium text-yellow-800">Important Notice</h3>
                                            <div className="mt-2 text-sm text-yellow-700">
                                                <p className="mb-2">For events in university auditoriums, contact audiovisuals@strathmore.edu for technical support.</p>
                                                <ul className="list-disc list-inside space-y-1">
                                                    <li>Provide 24 hours notice for cancellations/postponements</li>
                                                    <li>Requests confirmed 5 business days prior to event</li>
                                                    <li>Coverage limited to noteworthy campus events</li>
                                                    <li>Internal activities may not qualify for coverage</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <form onSubmit={handleSubmit} className="space-y-6">
                                {/* Contact Information */}
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                                        <input type="text" value={data.full_name} onChange={(e) => setData('full_name', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required />
                                        {errors.full_name && <p className="mt-1 text-sm text-red-600">{errors.full_name}</p>}
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-2">Department *</label>
                                        <select value={data.department} onChange={(e) => setData('department', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                            <option value="">Select Department</option>
                                            {departments.map((dept) => <option key={dept} value={dept}>{dept}</option>)}
                                        </select>
                                        {errors.department && <p className="mt-1 text-sm text-red-600">{errors.department}</p>}
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                                        <input type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required />
                                        {errors.email && <p className="mt-1 text-sm text-red-600">{errors.email}</p>}
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                                        <input type="tel" value={data.phone} onChange={(e) => setData('phone', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                                    </div>
                                </div>

                                {/* Event Information */}
                                <div className="border-t pt-6">
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Event Information</h3>
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">Event Name *</label>
                                            <input type="text" value={data.event_name} onChange={(e) => setData('event_name', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required />
                                            {errors.event_name && <p className="mt-1 text-sm text-red-600">{errors.event_name}</p>}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">Event Type *</label>
                                            <select value={data.event_type} onChange={(e) => setData('event_type', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                                <option value="">Select Event Type</option>
                                                {eventTypes.map((type) => <option key={type} value={type}>{type}</option>)}
                                            </select>
                                            {errors.event_type && <p className="mt-1 text-sm text-red-600">{errors.event_type}</p>}
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mt-4">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">Event Date *</label>
                                            <input type="date" value={data.event_date} onChange={(e) => setData('event_date', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required />
                                            {errors.event_date && <p className="mt-1 text-sm text-red-600">{errors.event_date}</p>}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">Event Time *</label>
                                            <input type="time" value={data.event_time} onChange={(e) => setData('event_time', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required />
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">Expected Attendance</label>
                                            <input type="number" value={data.expected_attendance} onChange={(e) => setData('expected_attendance', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" min="1" />
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">Venue *</label>
                                            <select value={data.venue_type} onChange={(e) => setData('venue_type', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                                <option value="">Select Venue</option>
                                                {venueTypes.map((venue) => <option key={venue} value={venue}>{venue}</option>)}
                                            </select>
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">Event Venue Details</label>
                                            <input type="text" value={data.event_venue} onChange={(e) => setData('event_venue', e.target.value)} placeholder="Specific room/location" className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                                        </div>
                                    </div>

                                    <div className="mt-4">
                                        <label className="block text-sm font-medium text-gray-700 mb-2">Event Description *</label>
                                        <textarea value={data.event_description} onChange={(e) => setData('event_description', e.target.value)} rows={3} placeholder="Describe the event, its purpose, and significance" className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required />
                                        {errors.event_description && <p className="mt-1 text-sm text-red-600">{errors.event_description}</p>}
                                    </div>
                                </div>

                                {/* Coverage Requirements */}
                                <div className="border-t pt-6">
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Coverage Requirements</h3>
                                    <div className="space-y-4">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-3">Services Needed *</label>
                                            <div className="grid grid-cols-2 md:grid-cols-3 gap-3">
                                                <label className="flex items-center">
                                                    <input type="checkbox" checked={data.photography_needed} onChange={(e) => setData('photography_needed', e.target.checked)} className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" />
                                                    <span className="ml-2 text-sm text-gray-700">Photography</span>
                                                </label>
                                                <label className="flex items-center">
                                                    <input type="checkbox" checked={data.videography_needed} onChange={(e) => setData('videography_needed', e.target.checked)} className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" />
                                                    <span className="ml-2 text-sm text-gray-700">Videography</span>
                                                </label>
                                                <label className="flex items-center">
                                                    <input type="checkbox" checked={data.livestream_needed} onChange={(e) => setData('livestream_needed', e.target.checked)} className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" />
                                                    <span className="ml-2 text-sm text-gray-700">Live Streaming</span>
                                                </label>
                                                <label className="flex items-center">
                                                    <input type="checkbox" checked={data.equipment_rental} onChange={(e) => setData('equipment_rental', e.target.checked)} className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" />
                                                    <span className="ml-2 text-sm text-gray-700">Equipment Rental</span>
                                                </label>
                                                <label className="flex items-center">
                                                    <input type="checkbox" checked={data.audiovisual_support} onChange={(e) => setData('audiovisual_support', e.target.checked)} className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" />
                                                    <span className="ml-2 text-sm text-gray-700">AV Support</span>
                                                </label>
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div>
                                                <label className="block text-sm font-medium text-gray-700 mb-2">Delivery Format</label>
                                                <select value={data.delivery_format} onChange={(e) => setData('delivery_format', e.target.value)} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                    <option value="">Select Format</option>
                                                    <option value="digital">Digital Files Only</option>
                                                    <option value="cloud">Cloud Storage Link</option>
                                                    <option value="usb">USB Drive</option>
                                                    <option value="dvd">DVD/Physical Media</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label className="block text-sm font-medium text-gray-700 mb-2">Usage Purpose</label>
                                                <input type="text" value={data.usage_purpose} onChange={(e) => setData('usage_purpose', e.target.value)} placeholder="e.g., Website, Social Media, Archive" className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {/* Additional Information */}
                                <div className="border-t pt-6">
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Additional Information</h3>
                                    <div className="space-y-4">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">Key Moments to Capture</label>
                                            <textarea value={data.key_moments} onChange={(e) => setData('key_moments', e.target.value)} rows={3} placeholder="Describe specific moments, speakers, or activities to focus on" className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                                        </div>
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div>
                                                <label className="block text-sm font-medium text-gray-700 mb-2">Special Equipment Needed</label>
                                                <input type="text" value={data.special_equipment} onChange={(e) => setData('special_equipment', e.target.value)} placeholder="e.g., Drone, Special lighting" className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                                            </div>
                                            <div>
                                                <label className="block text-sm font-medium text-gray-700 mb-2">Deadline for Delivery</label>
                                                <input type="date" value={data.deadline} onChange={(e) => setData('deadline', e.target.value)} min={new Date().toISOString().split('T')[0]} className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                                            </div>
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-2">Special Instructions</label>
                                            <textarea value={data.special_instructions} onChange={(e) => setData('special_instructions', e.target.value)} rows={3} placeholder="Any special requirements, restrictions, or additional information" className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                                        </div>
                                    </div>
                                </div>

                                {/* Policy Acknowledgments */}
                                <div className="border-t pt-6">
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Acknowledgments</h3>
                                    <div className="space-y-3">
                                        <label className="flex items-start">
                                            <input type="checkbox" checked={data.policy_acknowledged} onChange={(e) => setData('policy_acknowledged', e.target.checked)} className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded mt-1" />
                                            <span className="ml-2 text-sm text-gray-700">I acknowledge the Photography and Videography Policy and understand that coverage decisions are made by the Communications Office</span>
                                        </label>
                                        <label className="flex items-start">
                                            <input type="checkbox" checked={data.cancellation_notice} onChange={(e) => setData('cancellation_notice', e.target.checked)} className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded mt-1" />
                                            <span className="ml-2 text-sm text-gray-700">I will provide at least 24 hours notice for any cancellations or postponements</span>
                                        </label>
                                        <label className="flex items-start">
                                            <input type="checkbox" checked={data.freelancer_acceptable} onChange={(e) => setData('freelancer_acceptable', e.target.checked)} className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded mt-1" />
                                            <span className="ml-2 text-sm text-gray-700">If university coverage is not available, I am willing to consider freelance photographers at special SU rates</span>
                                        </label>
                                    </div>
                                </div>

                                {/* File Upload */}
                                <div className="border-t pt-6">
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Supporting Documents</h3>
                                    <div className={`border-2 border-dashed rounded-lg p-6 text-center ${dragActive ? 'border-blue-400 bg-blue-50' : 'border-gray-300'}`} onDragEnter={handleDrag} onDragLeave={handleDrag} onDragOver={handleDrag} onDrop={handleDrop}>
                                        <PaperClipIcon className="mx-auto h-12 w-12 text-gray-400" />
                                        <div className="mt-4">
                                            <label htmlFor="file-upload" className="cursor-pointer">
                                                <span className="mt-2 block text-sm font-medium text-gray-900">Drop files here or click to upload</span>
                                                <input id="file-upload" name="file-upload" type="file" className="sr-only" multiple accept="image/*,.pdf,.doc,.docx" onChange={(e) => handleFileUpload(e.target.files)} />
                                            </label>
                                            <p className="mt-1 text-xs text-gray-500">Event programs, floor plans, reference materials (PDF, DOC, Images up to 50MB each)</p>
                                        </div>
                                    </div>

                                    {data.attachments.length > 0 && (
                                        <div className="mt-4">
                                            <h4 className="text-sm font-medium text-gray-900 mb-2">Attached Files:</h4>
                                            <ul className="space-y-2">
                                                {data.attachments.map((file, index) => (
                                                    <li key={index} className="flex items-center justify-between bg-gray-50 px-3 py-2 rounded">
                                                        <span className="text-sm text-gray-700">{file.name}</span>
                                                        <button type="button" onClick={() => removeFile(index)} className="text-red-500 hover:text-red-700">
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
                                        <button type="submit" disabled={processing} className="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-50">
                                            {processing ? 'Submitting...' : 'Submit Coverage Request'}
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
