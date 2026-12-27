<?php

namespace App\Http\Middleware;

use App\Support\ContactDetails;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $contact = ContactDetails::current();

        $footerContactData = [
            ...$contact,
            'email' => $contact['email'] ?? 'info@empireoholidays.com',
            'business_hours' => $contact['business_hours'] ?? 'Monday - Sunday: 9:00 AM - 8:00 PM',
            'address' => $contact['address'] ?? '',
        ];

        return [
            ...parent::share($request),
            'footerContact' => $footerContactData,
        ];
    }
}
