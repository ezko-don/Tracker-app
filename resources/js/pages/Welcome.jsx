import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { 
    PaintBrushIcon, 
    VideoCameraIcon, 
    DocumentTextIcon,
    UserGroupIcon,
    ClockIcon,
    ShieldCheckIcon,
    ArrowRightIcon,
    CheckCircleIcon,
    AcademicCapIcon,
    BuildingOfficeIcon,
    EnvelopeIcon,
    PhoneIcon
} from '@heroicons/react/24/outline';

export default function Welcome({ auth, laravelVersion, phpVersion }) {
    const features = [
        {
            icon: PaintBrushIcon,
            title: 'Design Services',
            description: 'Professional design for posters, banners, logos, and marketing materials following university brand guidelines.',
            color: 'purple'
        },
        {
            icon: VideoCameraIcon,
            title: 'Video & Photography',
            description: 'Event coverage, video production, live streaming, and professional photography services.',
            color: 'green'
        },
        {
            icon: DocumentTextIcon,
            title: 'General Support',
            description: 'Technical support, account issues, system problems, and general inquiries.',
            color: 'blue'
        },
        {
            icon: UserGroupIcon,
            title: 'Role-Based Access',
            description: 'Secure access control with customer, agent, and admin roles for streamlined workflow.',
            color: 'indigo'
        },
        {
            icon: ClockIcon,
            title: 'SLA Management',
            description: 'Automated SLA enforcement with 4-hour first response time and escalation protocols.',
            color: 'orange'
        },
        {
            icon: ShieldCheckIcon,
            title: 'Secure & Reliable',
            description: 'Enterprise-grade security with file scanning, revision limits, and audit trails.',
            color: 'red'
        }
    ];

    const stats = [
        { label: 'Active Users', value: '2,500+' },
        { label: 'Requests Processed', value: '15,000+' },
        { label: 'Average Response Time', value: '< 2 hours' },
        { label: 'Customer Satisfaction', value: '98%' }
    ];

    const getColorClasses = (color) => {
        const colors = {
            purple: 'text-purple-600 bg-purple-100',
            green: 'text-green-600 bg-green-100',
            blue: 'text-blue-600 bg-blue-100',
            indigo: 'text-indigo-600 bg-indigo-100',
            orange: 'text-orange-600 bg-orange-100',
            red: 'text-red-600 bg-red-100'
        };
        return colors[color] || colors.blue;
    };

    return (
        <>
            <Head title="Strathmore University Request Tracker" />
            
            <div className="min-h-screen bg-gradient-to-br from-blue-50 via-white to-purple-50">
                {/* Navigation */}
                <nav className="bg-white/80 backdrop-blur-md border-b border-gray-200 sticky top-0 z-50">
                    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div className="flex justify-between items-center h-16">
                            <div className="flex items-center space-x-4">
                                <AcademicCapIcon className="h-8 w-8 text-blue-600" />
                                <div>
                                    <h1 className="text-xl font-bold text-gray-900">Strathmore University</h1>
                                    <p className="text-sm text-gray-600">Request Tracker System</p>
                                </div>
                            </div>
                            
                            <div className="flex items-center space-x-4">
                                {auth.user ? (
                                    <div className="flex items-center space-x-4">
                                        <span className="text-gray-700">Welcome, {auth.user.name}</span>
                                        <Link
                                            href={route('dashboard')}
                                            className="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors duration-200"
                                        >
                                            Dashboard
                                        </Link>
                                    </div>
                                ) : (
                                    <div className="flex items-center space-x-3">
                                        <Link
                                            href={route('login')}
                                            className="text-gray-700 hover:text-blue-600 font-medium transition-colors duration-200"
                                        >
                                            Log in
                                        </Link>
                                        <Link
                                            href={route('register')}
                                            className="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors duration-200"
                                        >
                                            Register
                                        </Link>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </nav>

                {/* Hero Section */}
                <section className="relative py-20 overflow-hidden">
                    <div className="absolute inset-0 bg-gradient-to-r from-blue-600/10 to-purple-600/10"></div>
                    <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div className="text-center">
                            <h1 className="text-5xl md:text-6xl font-bold text-gray-900 mb-6">
                                Streamline Your
                                <span className="text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-purple-600"> Requests</span>
                            </h1>
                            <p className="text-xl text-gray-600 mb-8 max-w-3xl mx-auto leading-relaxed">
                                The official request management system for Strathmore University. Submit design requests, 
                                video/photography services, and technical support tickets with ease.
                            </p>
                            
                            <div className="flex flex-col sm:flex-row gap-4 justify-center items-center">
                                {auth.user ? (
                                    <Link
                                        href={route('tickets.select-form')}
                                        className="bg-gradient-to-r from-blue-600 to-purple-600 text-white px-8 py-4 rounded-xl font-semibold text-lg hover:from-blue-700 hover:to-purple-700 transition-all duration-200 transform hover:scale-105 shadow-lg flex items-center"
                                    >
                                        Create New Request
                                        <ArrowRightIcon className="ml-2 h-5 w-5" />
                                    </Link>
                                ) : (
                                    <>
                                        <Link
                                            href={route('register')}
                                            className="bg-gradient-to-r from-blue-600 to-purple-600 text-white px-8 py-4 rounded-xl font-semibold text-lg hover:from-blue-700 hover:to-purple-700 transition-all duration-200 transform hover:scale-105 shadow-lg flex items-center"
                                        >
                                            Get Started
                                            <ArrowRightIcon className="ml-2 h-5 w-5" />
                                        </Link>
                                        <Link
                                            href={route('login')}
                                            className="border-2 border-gray-300 text-gray-700 px-8 py-4 rounded-xl font-semibold text-lg hover:border-blue-600 hover:text-blue-600 transition-all duration-200"
                                        >
                                            Sign In
                                        </Link>
                                    </>
                                )}
                            </div>
                        </div>
                    </div>
                </section>

                {/* Stats Section */}
                <section className="py-16 bg-white/50">
                    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div className="grid grid-cols-2 md:grid-cols-4 gap-8">
                            {stats.map((stat, index) => (
                                <div key={index} className="text-center">
                                    <div className="text-3xl md:text-4xl font-bold text-blue-600 mb-2">
                                        {stat.value}
                                    </div>
                                    <div className="text-gray-600 font-medium">
                                        {stat.label}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                {/* Features Section */}
                <section className="py-20">
                    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div className="text-center mb-16">
                            <h2 className="text-4xl font-bold text-gray-900 mb-4">
                                Everything You Need
                            </h2>
                            <p className="text-xl text-gray-600 max-w-2xl mx-auto">
                                Comprehensive request management tailored for university operations
                            </p>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                            {features.map((feature, index) => {
                                const IconComponent = feature.icon;
                                const colorClasses = getColorClasses(feature.color);
                                
                                return (
                                    <div
                                        key={index}
                                        className="bg-white rounded-2xl p-8 shadow-lg hover:shadow-xl transition-all duration-200 transform hover:-translate-y-1 border border-gray-100"
                                    >
                                        <div className={`w-16 h-16 rounded-2xl ${colorClasses} flex items-center justify-center mb-6`}>
                                            <IconComponent className="h-8 w-8" />
                                        </div>
                                        <h3 className="text-xl font-semibold text-gray-900 mb-4">
                                            {feature.title}
                                        </h3>
                                        <p className="text-gray-600 leading-relaxed">
                                            {feature.description}
                                        </p>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </section>

                {/* How It Works Section */}
                <section className="py-20 bg-gradient-to-r from-blue-50 to-purple-50">
                    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div className="text-center mb-16">
                            <h2 className="text-4xl font-bold text-gray-900 mb-4">
                                How It Works
                            </h2>
                            <p className="text-xl text-gray-600">
                                Simple, efficient, and transparent process
                            </p>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-4 gap-8">
                            {[
                                { step: '1', title: 'Submit Request', description: 'Choose your request type and fill out the specialized form' },
                                { step: '2', title: 'Review & Assign', description: 'Our team reviews and assigns your request to the right specialist' },
                                { step: '3', title: 'Track Progress', description: 'Monitor your request status and receive email updates' },
                                { step: '4', title: 'Get Results', description: 'Receive your completed work with up to 3 revisions included' }
                            ].map((item, index) => (
                                <div key={index} className="text-center">
                                    <div className="w-16 h-16 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-4">
                                        {item.step}
                                    </div>
                                    <h3 className="text-lg font-semibold text-gray-900 mb-2">
                                        {item.title}
                                    </h3>
                                    <p className="text-gray-600">
                                        {item.description}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                {/* CTA Section */}
                <section className="py-20 bg-gradient-to-r from-blue-600 to-purple-600">
                    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                        <h2 className="text-4xl font-bold text-white mb-6">
                            Ready to Get Started?
                        </h2>
                        <p className="text-xl text-blue-100 mb-8">
                            Join thousands of Strathmore University community members using our request system
                        </p>
                        
                        {auth.user ? (
                            <Link
                                href={route('tickets.select-form')}
                                className="bg-white text-blue-600 px-8 py-4 rounded-xl font-semibold text-lg hover:bg-gray-50 transition-all duration-200 transform hover:scale-105 shadow-lg inline-flex items-center"
                            >
                                Create Your First Request
                                <ArrowRightIcon className="ml-2 h-5 w-5" />
                            </Link>
                        ) : (
                            <Link
                                href={route('register')}
                                className="bg-white text-blue-600 px-8 py-4 rounded-xl font-semibold text-lg hover:bg-gray-50 transition-all duration-200 transform hover:scale-105 shadow-lg inline-flex items-center"
                            >
                                Create Your Account
                                <ArrowRightIcon className="ml-2 h-5 w-5" />
                            </Link>
                        )}
                    </div>
                </section>

                {/* Footer */}
                <footer className="bg-gray-900 text-white py-12">
                    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div className="grid grid-cols-1 md:grid-cols-4 gap-8">
                            <div className="col-span-2">
                                <div className="flex items-center space-x-3 mb-4">
                                    <AcademicCapIcon className="h-8 w-8 text-blue-400" />
                                    <div>
                                        <h3 className="text-lg font-bold">Strathmore University</h3>
                                        <p className="text-gray-400">Request Tracker System</p>
                                    </div>
                                </div>
                                <p className="text-gray-400 mb-4">
                                    Streamlining university operations through efficient request management 
                                    and professional service delivery.
                                </p>
                                <div className="flex space-x-4">
                                    <div className="flex items-center space-x-2 text-gray-400">
                                        <EnvelopeIcon className="h-4 w-4" />
                                        <span>support@strathmore.edu</span>
                                    </div>
                                    <div className="flex items-center space-x-2 text-gray-400">
                                        <PhoneIcon className="h-4 w-4" />
                                        <span>+254 703 034 000</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <h4 className="font-semibold mb-4">Services</h4>
                                <ul className="space-y-2 text-gray-400">
                                    <li>Design Services</li>
                                    <li>Video & Photography</li>
                                    <li>Technical Support</li>
                                    <li>General Inquiries</li>
                                </ul>
                            </div>
                            
                            <div>
                                <h4 className="font-semibold mb-4">Quick Links</h4>
                                <ul className="space-y-2 text-gray-400">
                                    {auth.user ? (
                                        <>
                                            <li><Link href={route('dashboard')} className="hover:text-white transition-colors">Dashboard</Link></li>
                                            <li><Link href={route('tickets.select-form')} className="hover:text-white transition-colors">New Request</Link></li>
                                        </>
                                    ) : (
                                        <>
                                            <li><Link href={route('login')} className="hover:text-white transition-colors">Login</Link></li>
                                            <li><Link href={route('register')} className="hover:text-white transition-colors">Register</Link></li>
                                        </>
                                    )}
                                    <li>Help Center</li>
                                    <li>Contact Us</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div className="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                            <p>&copy; 2025 Strathmore University. All rights reserved.</p>
                            <p className="mt-2 text-sm">
                                Built with Laravel {laravelVersion} & PHP {phpVersion}
                            </p>
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}
