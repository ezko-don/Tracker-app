import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PaperClipIcon, XMarkIcon } from '@heroicons/react/24/outline';

export default function Create({ auth, categories }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        subject: '',
        body: '',
        priority: 'NORMAL',
        category: '',
        ticket_type: 'GENERAL',
        attachments: []
    });

    const [dragActive, setDragActive] = useState(false);

    const handleSubmit = (e) => {
        e.preventDefault();
        
        const formData = new FormData();
        Object.keys(data).forEach(key => {
            if (key === 'attachments') {
                data.attachments.forEach((file, index) => {
                    formData.append(`attachments[${index}]`, file);
                });
            } else {
                formData.append(key, data[key]);
            }
        });

        post(route('tickets.store'), {
            data: formData,
            forceFormData: true,
            onSuccess: () => reset(),
        });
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
            handleFiles(e.dataTransfer.files);
        }
    };

    const handleFileInput = (e) => {
        if (e.target.files) {
            handleFiles(e.target.files);
        }
    };

    const handleFiles = (files) => {
        const newFiles = Array.from(files);
        const validFiles = newFiles.filter(file => {
            // Basic file validation
            const maxSize = 10 * 1024 * 1024; // 10MB
            const allowedTypes = [
                'image/jpeg', 'image/png', 'image/gif', 'image/webp',
                'application/pdf', 'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'text/plain', 'text/csv'
            ];
            
            if (file.size > maxSize) {
                alert(`File ${file.name} is too large. Maximum size is 10MB.`);
                return false;
            }
            
            if (!allowedTypes.includes(file.type)) {
                alert(`File ${file.name} has an unsupported format.`);
                return false;
            }
            
            return true;
        });

        setData('attachments', [...data.attachments, ...validFiles]);
    };

    const removeFile = (index) => {
        const newFiles = data.attachments.filter((_, i) => i !== index);
        setData('attachments', newFiles);
    };

    const formatFileSize = (bytes) => {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <h2 className="font-semibold text-xl text-gray-800 leading-tight">
                    Create New Ticket
                </h2>
            }
        >
            <Head title="Create Ticket" />

            <div className="py-12">
                <div className="max-w-4xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 bg-white border-b border-gray-200">
                            <form onSubmit={handleSubmit} className="space-y-6">
                                {/* Ticket Type */}
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-2">
                                        Ticket Type
                                    </label>
                                    <div className="flex space-x-4">
                                        <label className="flex items-center">
                                            <input
                                                type="radio"
                                                value="GENERAL"
                                                checked={data.ticket_type === 'GENERAL'}
                                                onChange={(e) => setData('ticket_type', e.target.value)}
                                                className="mr-2"
                                            />
                                            General Support
                                        </label>
                                        <label className="flex items-center">
                                            <input
                                                type="radio"
                                                value="MEDIA"
                                                checked={data.ticket_type === 'MEDIA'}
                                                onChange={(e) => setData('ticket_type', e.target.value)}
                                                className="mr-2"
                                            />
                                            Media Request
                                        </label>
                                        <label className="flex items-center">
                                            <input
                                                type="radio"
                                                value="DESIGN"
                                                checked={data.ticket_type === 'DESIGN'}
                                                onChange={(e) => setData('ticket_type', e.target.value)}
                                                className="mr-2"
                                            />
                                            Design Request
                                        </label>
                                    </div>
                                    {errors.ticket_type && (
                                        <p className="mt-1 text-sm text-red-600">{errors.ticket_type}</p>
                                    )}
                                </div>

                                {/* Subject */}
                                <div>
                                    <label htmlFor="subject" className="block text-sm font-medium text-gray-700 mb-2">
                                        Subject *
                                    </label>
                                    <input
                                        type="text"
                                        id="subject"
                                        value={data.subject}
                                        onChange={(e) => setData('subject', e.target.value)}
                                        className="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        placeholder="Brief description of your request"
                                        required
                                    />
                                    {errors.subject && (
                                        <p className="mt-1 text-sm text-red-600">{errors.subject}</p>
                                    )}
                                </div>

                                {/* Priority and Category */}
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label htmlFor="priority" className="block text-sm font-medium text-gray-700 mb-2">
                                            Priority
                                        </label>
                                        <select
                                            id="priority"
                                            value={data.priority}
                                            onChange={(e) => setData('priority', e.target.value)}
                                            className="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="LOW">Low</option>
                                            <option value="NORMAL">Normal</option>
                                            <option value="HIGH">High</option>
                                            <option value="URGENT">Urgent</option>
                                        </select>
                                        {errors.priority && (
                                            <p className="mt-1 text-sm text-red-600">{errors.priority}</p>
                                        )}
                                    </div>

                                    <div>
                                        <label htmlFor="category" className="block text-sm font-medium text-gray-700 mb-2">
                                            Category
                                        </label>
                                        <select
                                            id="category"
                                            value={data.category}
                                            onChange={(e) => setData('category', e.target.value)}
                                            className="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="">Select a category</option>
                                            <option value="TECHNICAL">Technical Support</option>
                                            <option value="BILLING">Billing</option>
                                            <option value="GENERAL">General Inquiry</option>
                                            <option value="FEATURE_REQUEST">Feature Request</option>
                                            <option value="BUG_REPORT">Bug Report</option>
                                        </select>
                                        {errors.category && (
                                            <p className="mt-1 text-sm text-red-600">{errors.category}</p>
                                        )}
                                    </div>
                                </div>

                                {/* Description */}
                                <div>
                                    <label htmlFor="body" className="block text-sm font-medium text-gray-700 mb-2">
                                        Description *
                                    </label>
                                    <textarea
                                        id="body"
                                        rows={6}
                                        value={data.body}
                                        onChange={(e) => setData('body', e.target.value)}
                                        className="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        placeholder="Please provide detailed information about your request..."
                                        required
                                    />
                                    {errors.body && (
                                        <p className="mt-1 text-sm text-red-600">{errors.body}</p>
                                    )}
                                </div>

                                {/* File Upload */}
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-2">
                                        Attachments
                                    </label>
                                    
                                    {/* Drop Zone */}
                                    <div
                                        className={`relative border-2 border-dashed rounded-lg p-6 text-center ${
                                            dragActive 
                                                ? 'border-indigo-500 bg-indigo-50' 
                                                : 'border-gray-300 hover:border-gray-400'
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
                                                    multiple
                                                    className="sr-only"
                                                    onChange={handleFileInput}
                                                />
                                            </label>
                                            <p className="mt-1 text-xs text-gray-500">
                                                PNG, JPG, PDF, DOC up to 10MB each
                                            </p>
                                        </div>
                                    </div>

                                    {/* File List */}
                                    {data.attachments.length > 0 && (
                                        <div className="mt-4 space-y-2">
                                            {data.attachments.map((file, index) => (
                                                <div
                                                    key={index}
                                                    className="flex items-center justify-between p-3 bg-gray-50 rounded-md"
                                                >
                                                    <div className="flex items-center">
                                                        <PaperClipIcon className="h-5 w-5 text-gray-400 mr-2" />
                                                        <div>
                                                            <p className="text-sm font-medium text-gray-900">
                                                                {file.name}
                                                            </p>
                                                            <p className="text-xs text-gray-500">
                                                                {formatFileSize(file.size)}
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => removeFile(index)}
                                                        className="text-red-500 hover:text-red-700"
                                                    >
                                                        <XMarkIcon className="h-5 w-5" />
                                                    </button>
                                                </div>
                                            ))}
                                        </div>
                                    )}

                                    {errors.attachments && (
                                        <p className="mt-1 text-sm text-red-600">{errors.attachments}</p>
                                    )}
                                </div>

                                {/* Submit Buttons */}
                                <div className="flex items-center justify-end space-x-4 pt-6 border-t border-gray-200">
                                    <button
                                        type="button"
                                        onClick={() => window.history.back()}
                                        className="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                                    >
                                        Cancel
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        {processing ? 'Creating...' : 'Create Ticket'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {/* Help Text */}
                    <div className="mt-6 bg-blue-50 border border-blue-200 rounded-md p-4">
                        <div className="flex">
                            <div className="ml-3">
                                <h3 className="text-sm font-medium text-blue-800">
                                    Tips for creating effective tickets:
                                </h3>
                                <div className="mt-2 text-sm text-blue-700">
                                    <ul className="list-disc pl-5 space-y-1">
                                        <li>Use a clear, descriptive subject line</li>
                                        <li>Provide detailed steps to reproduce any issues</li>
                                        <li>Include relevant screenshots or documents</li>
                                        <li>Specify your expected outcome</li>
                                        <li>Choose the appropriate priority level</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
