<?php

declare(strict_types=1);

/*
 * ---------------------------------------------------------------------------
 *  CareKar business content: edit this file to change what the website says.
 * ---------------------------------------------------------------------------
 *  Phone, email and address below are PLACEHOLDERS: replace them with the real
 *  business details before going live. The reviews are SAMPLE content: swap them
 *  for genuine customer reviews (with permission) before launch.
 */

return [
    'business' => [
        'name' => 'CareKar Auto Service',
        'short_name' => 'CareKar',
        'tagline' => 'Honest car repair & maintenance in Accra',
        'phone' => '+233 20 000 0000',          // placeholder
        'phone_href' => '+233200000000',        // digits only, used in tel: links
        'whatsapp' => '233200000000',           // digits only, used in wa.me links
        'email' => 'hello@carekar.example',     // placeholder
        'address' => [
            'street' => 'Taifa Main Road',
            'city' => 'Accra',
            'region' => 'Greater Accra',
            'country' => 'Ghana',
            'country_code' => 'GH',
        ],
        // Used for the OpenStreetMap embed and structured data (Taifa, Accra).
        'geo' => ['lat' => 5.6566, 'lng' => -0.2479],
        'founded' => 2010,
        'socials' => [
            'Facebook' => 'https://www.facebook.com/',
            'Instagram' => 'https://www.instagram.com/',
            'X' => 'https://x.com/',
        ],
    ],

    /*
     * Opening hours by ISO weekday (1 = Monday … 7 = Sunday). null = closed.
     * Booking slots are generated every `slot_minutes`, with the last slot starting
     * `last_slot_before_close` minutes before closing.
     */
    'hours' => [
        1 => ['08:00', '18:00'],
        2 => ['08:00', '18:00'],
        3 => ['08:00', '18:00'],
        4 => ['08:00', '18:00'],
        5 => ['08:00', '18:00'],
        6 => ['09:00', '14:00'],
        7 => null,
    ],
    'slot_minutes' => 60,
    'last_slot_before_close' => 120,

    // Closed every year on these dates (MM-DD): Ghana's fixed public holidays.
    'closed_yearly' => ['01-01', '01-07', '03-06', '05-01', '07-01', '08-04', '09-21', '12-25', '12-26'],
    // One-off closures (YYYY-MM-DD): moveable holidays such as Good Friday / Easter Monday / Eid.
    'closed_dates' => ['2027-03-26', '2027-03-29'],

    /*
     * Services offered. `slug` is stored with each booking, so do not rename slugs that
     * already have bookings; change `name` instead.
     */
    'services' => [
        [
            'slug' => 'full-service',
            'name' => 'Full Maintenance Service',
            'icon' => 'clipboard',
            'image' => 'lift',
            'duration' => '2–3 hours',
            'summary' => 'Manufacturer-schedule service that keeps your warranty valid and your car reliable.',
            'includes' => ['Engine oil & filter', 'Air & cabin filters', 'Brake, steering & suspension check', 'Fluid top-ups', '50-point inspection report'],
            'featured' => true,
        ],
        [
            'slug' => 'diagnostics',
            'name' => 'Computer Diagnostics',
            'icon' => 'activity',
            'image' => 'service-diagnostics',
            'duration' => '45–60 min',
            'summary' => 'Check-engine light on? We scan every module and explain the fault in plain language.',
            'includes' => ['OBD-II scan of all modules', 'Live sensor data review', 'Fault explanation & written quote', 'Code clearing after repair'],
            'featured' => true,
        ],
        [
            'slug' => 'oil-change',
            'name' => 'Oil & Filter Change',
            'icon' => 'droplet',
            'image' => 'service-oil',
            'duration' => '30–45 min',
            'summary' => 'The right grade of oil for your engine, a new filter and a quick safety check.',
            'includes' => ['Correct-spec engine oil', 'New oil filter', 'Fluid level top-ups', 'Tyre pressure check'],
            'featured' => true,
        ],
        [
            'slug' => 'brakes',
            'name' => 'Brake Repair',
            'icon' => 'disc',
            'image' => 'service-brakes',
            'duration' => '1–3 hours',
            'summary' => 'Squealing, grinding or a soft pedal? We inspect, measure and fix your brakes properly.',
            'includes' => ['Pad & disc inspection', 'Pad / disc / shoe replacement', 'Brake fluid flush', 'ABS warning diagnosis'],
            'featured' => true,
        ],
        [
            'slug' => 'tyres',
            'name' => 'Tyres & Wheel Alignment',
            'icon' => 'tyre',
            'image' => 'service-tyres',
            'duration' => '45–90 min',
            'summary' => 'Fitting, balancing and alignment so your car tracks straight and tyres last longer.',
            'includes' => ['Tyre fitting & balancing', 'Four-wheel alignment', 'Puncture repair', 'Rotation & pressure check'],
            'featured' => true,
        ],
        [
            'slug' => 'engine',
            'name' => 'Engine Repair & Tune-up',
            'icon' => 'cog',
            'image' => 'service-engine',
            'duration' => 'Quoted after inspection',
            'summary' => 'From spark plugs and timing belts to major engine work, done by experienced technicians.',
            'includes' => ['Spark plugs & ignition', 'Timing belt / chain', 'Gaskets & leaks', 'Engine mounts'],
            'featured' => false,
        ],
        [
            'slug' => 'suspension',
            'name' => 'Suspension & Steering',
            'icon' => 'arrows',
            'image' => 'service-suspension',
            'duration' => '2–4 hours',
            'summary' => 'Knocks over potholes or a wandering steering wheel? We restore ride and handling.',
            'includes' => ['Shock absorbers & struts', 'Bushings & ball joints', 'Tie-rod ends', 'Power-steering service'],
            'featured' => false,
        ],
        [
            'slug' => 'electrical',
            'name' => 'Battery & Electrical',
            'icon' => 'zap',
            'image' => 'service-electrical',
            'duration' => '30–90 min',
            'summary' => 'Hard starts, dim lights or dead battery: we test and fix the whole charging system.',
            'includes' => ['Battery test & replacement', 'Alternator & starter', 'Lights & wiring faults', 'Central locking & windows'],
            'featured' => true,
        ],
        [
            'slug' => 'air-conditioning',
            'name' => 'Air-Con & Cooling',
            'icon' => 'snowflake',
            'image' => 'service-ac',
            'duration' => '1–2 hours',
            'summary' => 'Stay cool in Accra traffic. A/C re-gas, leak tests and cooling-system repairs.',
            'includes' => ['A/C performance test', 'Re-gas & leak detection', 'Radiator & thermostat', 'Water pump & hoses'],
            'featured' => false,
        ],
        [
            'slug' => 'inspection',
            'name' => 'Pre-purchase & Roadworthy Check',
            'icon' => 'shield',
            'image' => 'service-inspection',
            'duration' => '60–90 min',
            'summary' => 'Buying a used car or due for DVLA roadworthy? Get a full report before you commit.',
            'includes' => ['100-point inspection', 'Accident & rust check', 'Road test', 'Written report with photos'],
            'featured' => false,
        ],
    ],

    /*
     * Maintenance planner: recommended intervals for a typical petrol car in hot, dusty
     * conditions. Always defer to the vehicle's owner's manual.
     */
    'maintenance' => [
        ['item' => 'Engine oil & filter', 'km' => 7500, 'months' => 6, 'service' => 'oil-change'],
        ['item' => 'Tyre rotation & pressure check', 'km' => 10000, 'months' => 6, 'service' => 'tyres'],
        ['item' => 'Brake pads & discs inspection', 'km' => 10000, 'months' => 12, 'service' => 'brakes'],
        ['item' => 'Air filter (sooner in Harmattan dust)', 'km' => 15000, 'months' => 12, 'service' => 'full-service'],
        ['item' => 'Cabin / A/C filter', 'km' => 15000, 'months' => 12, 'service' => 'air-conditioning'],
        ['item' => 'Battery health test', 'km' => 20000, 'months' => 12, 'service' => 'electrical'],
        ['item' => 'Wheel alignment', 'km' => 20000, 'months' => 12, 'service' => 'tyres'],
        ['item' => 'Brake fluid replacement', 'km' => 40000, 'months' => 24, 'service' => 'brakes'],
        ['item' => 'Coolant flush', 'km' => 40000, 'months' => 24, 'service' => 'air-conditioning'],
        ['item' => 'Spark plugs (standard)', 'km' => 40000, 'months' => 36, 'service' => 'engine'],
        ['item' => 'Transmission fluid', 'km' => 60000, 'months' => 48, 'service' => 'full-service'],
        ['item' => 'Timing belt (if fitted)', 'km' => 90000, 'months' => 60, 'service' => 'engine'],
    ],

    'stats' => [
        ['value' => '15+', 'label' => 'Years in business'],
        ['value' => '12', 'label' => 'Certified technicians'],
        ['value' => '9,000+', 'label' => 'Cars serviced'],
        ['value' => '12 mo', 'label' => 'Warranty on parts & labour'],
    ],

    'team' => [
        ['name' => 'Kwame Asante', 'role' => 'Workshop Manager', 'image' => 'team-1', 'bio' => '20 years on European and Japanese makes.'],
        ['name' => 'Yaw Boateng', 'role' => 'Master Technician', 'image' => 'team-2', 'bio' => 'Engine and transmission specialist.'],
        ['name' => 'Daniel Owusu', 'role' => 'Tyre & Alignment Lead', 'image' => 'team-3', 'bio' => 'Keeps every car tracking straight.'],
        ['name' => 'Abena Mensah', 'role' => 'Service Advisor', 'image' => 'team-4', 'bio' => 'Your first call for quotes and updates.'],
    ],

    // SAMPLE reviews: replace with genuine customer reviews before launch.
    'reviews' => [
        ['name' => 'Kofi A.', 'car' => 'Toyota Corolla', 'image' => 'review-1', 'rating' => 5, 'text' => 'Booked online, got a WhatsApp update when the car was ready, and the price matched the quote. Exactly what you want from a garage.'],
        ['name' => 'Ama S.', 'car' => 'Hyundai Elantra', 'image' => 'review-2', 'rating' => 5, 'text' => 'They found the A/C leak that two other shops missed. Clear explanation, no upselling.'],
        ['name' => 'Mr. Darko', 'car' => 'Nissan X-Trail', 'image' => 'review-3', 'rating' => 5, 'text' => 'I have serviced my cars here for years. Honest people and the work is always done right.'],
        ['name' => 'Eric T.', 'car' => 'Honda CR-V', 'image' => 'review-4', 'rating' => 4, 'text' => 'Pre-purchase inspection saved me from buying a car with hidden accident damage. Worth every cedi.'],
    ],

    'faqs' => [
        ['q' => 'Do I need an appointment?', 'a' => 'Walk-ins are welcome, but booking online guarantees your slot and usually means a shorter wait.'],
        ['q' => 'Will you call me before doing extra work?', 'a' => 'Always. We never carry out work beyond your booking without your approval of a written quote.'],
        ['q' => 'Do you use genuine parts?', 'a' => 'We fit genuine or OEM-equivalent parts and will tell you which before we start. All parts and labour carry a 12-month warranty.'],
        ['q' => 'How long will my car take?', 'a' => 'Most services are same-day. Each service shows a typical time; we will confirm a ready time when you drop off.'],
        ['q' => 'How do I pay?', 'a' => 'Mobile Money, card or cash when you collect your car.'],
        ['q' => 'Can I change or cancel my booking?', 'a' => 'Yes. Cancel from your account, or call / WhatsApp us and we will move it for you.'],
    ],
];
