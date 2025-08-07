import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { 
    PencilSquareIcon, 
    VideoCameraIcon, 
    PaintBrushIcon,
    DocumentTextIcon,
    ArrowRightIcon 
} from '@heroicons/react/24/outline';

export default function FormSelector({ auth }) {
    const formTypes = [
        {
            id: 'general',
            title: 'General Support Request',
            description: 'Submit a general support ticket for technical issues, questions, or other requests',
            icon: DocumentTextIcon,
            route: 'tickets.create',
            color: 'blue',
            features: [
                'Technical support',
                'General inquiries',
                'Account issues',
                'System problems'
            ]
        },
        {
            id: 'design',
            title: 'Design Request',
            description: 'Request design services for posters, banners, logos, and other visual materials',
            icon: PaintBrushIcon,
            route: 'tickets.design-request',
            color: 'purple',
            features: [
                'Posters & Flyers',
                'Banners & Signage',
                'Logo Design',
                'Social Media Graphics',
                'Certificates & Invitations',
                'Brand Guidelines Compliance'
            ]
        },
        {
            id: 'video-photo',
            title: 'Video & Photography Request',
            description: 'Request video production, photography coverage, or livestreaming services for events',
            icon: VideoCameraIcon,
            route: 'tickets.video-photo-request',
            color: 'green',
            features: [
                'Event Photography',
                'Video Production',
                'Live Streaming',
                'Equipment Rental',
                'Audiovisual Support',
                'Professional Coverage'
            ]
        }
    ];

    const getColorClasses = (color) => {
        const colors = {
            blue: {
                bg: 'bg-blue-50',
                border: 'border-blue-200',
                icon: 'text-blue-600',
                button: 'bg-blue-600 hover:bg-blue-700',
                text: 'text-blue-900'
            },
            purple: {
                bg: 'bg-purple-50',
                border: 'border-purple-200',
                icon: 'text-purple-600',
                button: 'bg-purple-600 hover:bg-purple-700',
                text: 'text-purple-900'
            },
            green: {
                bg: 'bg-green-50',
                border: 'border-green-200',
                icon: 'text-green-600',
                button: 'bg-green-600 hover:bg-green-700',
                text: 'text-green-900'
            }
        };
        return colors[color];
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={<h2 className="font-semibold text-xl text-gray-800 leading-tight">Create New Request</h2>}
        >
            <Head title="Create New Request" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 bg-white border-b border-gray-200">
                            <div className="mb-8">
                                <h1 className="text-3xl font-bold text-gray-900 mb-4">Choose Request Type</h1>
                                <p className="text-lg text-gray-600">
                                    Select the type of request you'd like to submit. Each form is tailored to capture the specific information needed for your request.
                                </p>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                                {formTypes.map((formType) => {
                                    const IconComponent = formType.icon;
                                    const colorClasses = getColorClasses(formType.color);
                                    
                                    return (
                                        <div
                                            key={formType.id}
                                            className={`${colorClasses.bg} ${colorClasses.border} border-2 rounded-lg p-6 transition-all duration-200 hover:shadow-lg hover:scale-105`}
                                        >
                                            <div className="flex items-center mb-4">
                                                <div className={`${colorClasses.icon} p-3 rounded-lg bg-white shadow-sm`}>
                                                    <IconComponent className="h-8 w-8" />
                                                </div>
                                                <div className="ml-4">
                                                    <h3 className={`text-xl font-semibold ${colorClasses.text}`}>
                                                        {formType.title}
                                                    </h3>
                                                </div>
                                            </div>

                                            <p className="text-gray-700 mb-4 text-sm leading-relaxed">
                                                {formType.description}
                                            </p>

                                            <div className="mb-6">
                                                <h4 className={`text-sm font-medium ${colorClasses.text} mb-2`}>
                                                    What you can request:
                                                </h4>
                                                <ul className="text-sm text-gray-600 space-y-1">
                                                    {formType.features.map((feature, index) => (
                                                        <li key={index} className="flex items-center">
                                                            <div className={`w-1.5 h-1.5 ${colorClasses.icon.replace('text-', 'bg-')} rounded-full mr-2`}></div>
                                                            {feature}
                                                        </li>
                                                    ))}
                                                </ul>
                                            </div>

                                            <Link
                                                href={route(formType.route)}
                                                className={`${colorClasses.button} text-white px-4 py-2 rounded-md font-medium transition-colors duration-200 flex items-center justify-center group w-full`}
                                            >
                                                Start Request
                                                <ArrowRightIcon className="ml-2 h-4 w-4 group-hover:translate-x-1 transition-transform duration-200" />
                                            </Link>
                                        </div>
                                    );
                                })}
                            </div>

                            <div className="mt-12 bg-gray-50 rounded-lg p-6">
                                <h3 className="text-lg font-semibold text-gray-900 mb-4">Need Help Choosing?</h3>
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
                                    <div>
                                        <h4 className="font-medium text-gray-900 mb-2">General Support</h4>
                                        <p className="text-gray-600">
                                            For technical issues, account problems, system bugs, or general questions that don't fit into specific categories.
                                        </p>
                                    </div>
                                    <div>
                                        <h4 className="font-medium text-gray-900 mb-2">Design Services</h4>
                                        <p className="text-gray-600">
                                            For visual materials like posters, banners, logos, social media graphics, certificates, or any design work following university brand guidelines.
                                        </p>
                                    </div>
                                    <div>
                                        <h4 className="font-medium text-gray-900 mb-2">Video & Photography</h4>
                                        <p className="text-gray-600">
                                            For event coverage, video production, live streaming, equipment rental, or audiovisual support for university events.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div className="mt-8 bg-blue-50 border-l-4 border-blue-400 p-4">
                                <div className="flex">
                                    <div className="flex-shrink-0">
                                        <PencilSquareIcon className="h-5 w-5 text-blue-400" />
                                    </div>
                                    <div className="ml-3">
                                        <h3 className="text-sm font-medium text-blue-800">Important Reminders</h3>
                                        <div className="mt-2 text-sm text-blue-700">
                                            <ul className="list-disc list-inside space-y-1">
                                                <li>All requests are subject to approval and availability</li>
                                                <li>Design and video requests should be submitted at least one week in advance</li>
                                                <li>A maximum of three (3) revisions are allowed per request</li>
                                                <li>Rush requests may incur additional processing time</li>
                                                <li>You'll receive email notifications about your request status</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
