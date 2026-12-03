<?php

/*
|--------------------------------------------------------------------------
| EcoHost plans — single source of truth for product pages & checkout
|--------------------------------------------------------------------------
|
| Every price in this file traces to EcoHost's own landing page
| (resources/views/landing.blade.php) EXCEPT the Shared tiers
| Medium (Rs 69) and Pro (Rs 109) and their renewals (Rs 79 / Rs 129),
| which the implementation brief specifies from the shared-hosting
| specification (1 / 5 / 10 sites, 10 GB / 100 GB / 160 GB bandwidth,
| free SSL, weekly backups, website builder). Those figures do NOT
| appear on EcoHost's landing page today — they are the brief's
| specified shared prices, not landing prices. Do not add a price
| here that is not on the landing page or explicitly specified:
| products with no EcoHost price (Enterprise, Reseller, Dedicated)
| have NO plans entry and their pages show a "talk to sales" CTA
| instead of a price.
|
| Amounts are whole Indian rupees (INR). "price" is the monthly rate
| for a monthly term. "triennial_price" is the discounted monthly
| rate when the customer pays for 36 months up front; the upfront
| total is triennial_price x 36. "renewal_price" is the monthly rate
| the plan renews at after the first term.
|
*/

return [

    'products' => [

        'shared' => [
            'slug' => 'shared',
            'name' => 'Shared Hosting',
            'tagline' => 'Simple, fast hosting for personal sites, portfolios and blogs.',
            'description' => 'Your website shares EcoHost\'s Enterprise Gen4 NVMe platform with automatic SSL, weekly backups and the 1-click ZIP deployment engine. No server work, no setup fees — upload a ZIP or connect GitHub and you are live.',
            'hero_points' => [
                'Free automatic SSL on every site',
                '1-click ZIP deployment, live in seconds',
                'Weekly automated backups included',
            ],
            'plans' => ['shared-basic', 'shared-medium', 'shared-pro'],
            'faqs' => [
                [
                    'q' => 'What is shared hosting?',
                    'a' => 'Your website runs on EcoHost\'s shared NVMe platform alongside other small sites. You get your own files, email accounts and subdomains, while EcoHost handles the server, security and updates.',
                ],
                [
                    'q' => 'What happens when my first term ends?',
                    'a' => 'Your plan renews at the renewal price shown on the plan card (Basic Rs 49/mo, Medium Rs 79/mo, Pro Rs 129/mo). You can cancel anytime before renewal from My Services.',
                ],
                [
                    'q' => 'Do I get a free SSL certificate?',
                    'a' => 'Yes. Every website on every shared plan gets a free SSL certificate that is issued and renewed automatically. There is nothing to configure.',
                ],
                [
                    'q' => 'Can I upgrade to a bigger plan later?',
                    'a' => 'Yes. You can move between shared plans or step up to a Business plan from My Services. Upgrades do not take your site offline.',
                ],
                [
                    'q' => 'Is there a money-back guarantee?',
                    'a' => 'Yes — a 7-day money-back guarantee applies to all hosting purchases. Prices exclude applicable taxes.',
                ],
            ],
        ],

        'business' => [
            'slug' => 'business',
            'name' => 'Business Hosting',
            'tagline' => 'More room, daily backups and failover for growing businesses.',
            'description' => 'Business plans run on the same NVMe platform as Shared, with more storage, more sites, daily cloud backups, the anti-zip-bomb security sandbox and automated multi-node failover on Gold. Pay monthly, or pay triennially and save 20%.',
            'hero_points' => [
                'Daily automated cloud backups (Silver & Gold)',
                'Terminal & SSH console access',
                'Save 20% with triennial billing',
            ],
            'plans' => ['business-bronze', 'business-silver', 'business-gold'],
            'faqs' => [
                [
                    'q' => 'How does triennial billing work?',
                    'a' => 'You pay for 36 months up front at the discounted monthly rate shown (Bronze Rs 31/mo, Silver Rs 79/mo, Gold Rs 199/mo). The full upfront total is shown on the checkout page before you confirm.',
                ],
                [
                    'q' => 'What does my plan renew at?',
                    'a' => 'After the first term, Bronze renews at Rs 119/mo, Silver at Rs 199/mo and Gold at Rs 319/mo. The renewal price is shown on every plan card — there are no hidden increases.',
                ],
                [
                    'q' => 'What is the anti-zip-bomb security sandbox?',
                    'a' => 'Every ZIP you upload is scanned and validated before deployment: size, entry count and compression ratio are checked, so a malicious archive cannot take down your site or the cluster.',
                ],
                [
                    'q' => 'Can I upgrade between Bronze, Silver and Gold?',
                    'a' => 'Yes. Upgrades happen from My Services with zero downtime. You only pay the difference for the remaining term.',
                ],
                [
                    'q' => 'Is there a money-back guarantee?',
                    'a' => 'Yes — a 7-day money-back guarantee applies to all hosting purchases. Prices exclude applicable taxes.',
                ],
            ],
        ],

        'cloud' => [
            'slug' => 'cloud',
            'name' => 'Cloud Hosting',
            'tagline' => 'EcoHost\'s cloud platform: NVMe speed, failover and instant deploys.',
            'description' => 'Cloud hosting on EcoHost means your site runs on the distributed NVMe cluster with automatic failover between nodes, 1-click ZIP or GitHub deployment, free SSL and low-latency access for visitors across India. Start small on Cloud Starter, or take a dedicated slice with Cloud VPS.',
            'hero_points' => [
                'Distributed NVMe cluster with automatic failover',
                'Deploy a ZIP or sync GitHub in seconds',
                'Mumbai primary region, global reach',
            ],
            'plans' => ['cloud-starter', 'cloud-vps'],
            'faqs' => [
                [
                    'q' => 'What is the difference between Cloud Starter and Cloud VPS?',
                    'a' => 'Cloud Starter is shared cloud hosting on the NVMe cluster — the fastest way to get a site online. Cloud VPS is your own KVM virtual server with dedicated CPU slices and full root access.',
                ],
                [
                    'q' => 'Where are EcoHost\'s servers?',
                    'a' => 'The primary region is Mumbai, for the lowest latency to Indian visitors. Toronto, London, Paris and Singapore are available for global reach.',
                ],
                [
                    'q' => 'How do I deploy my website?',
                    'a' => 'Upload a website ZIP from your dashboard, or connect a GitHub repository and sync a branch. Static sites, Laravel, Node.js, Python and PHP (8.4) are all supported.',
                ],
                [
                    'q' => 'What happens if a node goes down?',
                    'a' => 'The cluster detects the failure and fails over automatically to a healthy node. Your site stays up while the failed node is recovered.',
                ],
                [
                    'q' => 'Is there a money-back guarantee?',
                    'a' => 'Yes — a 7-day money-back guarantee applies to all hosting purchases. Prices exclude applicable taxes.',
                ],
            ],
        ],

        'vps' => [
            'slug' => 'vps',
            'name' => 'VPS Hosting',
            'tagline' => 'Your own KVM virtual server in Mumbai, with root access.',
            'description' => 'A Cloud VPS is a KVM virtual server in Mumbai with dedicated CPU slices, full root access and low-latency access across India. You get the whole machine to yourself — install what you want, run what you want — while EcoHost keeps the hardware, network and failover running underneath.',
            'hero_points' => [
                'KVM virtual servers in Mumbai',
                'Dedicated CPU slices, full root access',
                'Sub-30ms latency across India',
            ],
            'plans' => ['vps-starter'],
            'faqs' => [
                [
                    'q' => 'What do I get with a VPS?',
                    'a' => 'A KVM virtual server with dedicated CPU slices, Enterprise NVMe storage and full root access, hosted in Mumbai. You choose the operating system and software stack.',
                ],
                [
                    'q' => 'Do I get root access?',
                    'a' => 'Yes — full root access over SSH and the web terminal in your EcoHost dashboard.',
                ],
                [
                    'q' => 'What if I need a bigger VPS later?',
                    'a' => 'Larger VPS sizes are arranged with our team — contact support and we will size a server for your workload. There is no downtime migration path to lose.',
                ],
                [
                    'q' => 'Is there a money-back guarantee?',
                    'a' => 'Yes — a 7-day money-back guarantee applies to all hosting purchases. Prices exclude applicable taxes.',
                ],
            ],
        ],

        'enterprise' => [
            'slug' => 'enterprise',
            'name' => 'Enterprise Hosting',
            'tagline' => 'Distributed infrastructure for high-traffic sites and teams.',
            'description' => 'Enterprise hosting is EcoHost\'s distributed platform for sites that cannot go down: multi-node clusters, automated failover, real-time deployment logs and priority handling. Every engagement is scoped with our team, so there is no fixed off-the-shelf price — talk to sales and we will size it for your traffic.',
            'hero_points' => [
                'Multi-node clusters with automated failover',
                'Real-time deployment logs and monitoring',
                'Scoped and sized for your traffic',
            ],
            // No plans: no Enterprise price exists anywhere in the project.
            'plans' => [],
            'faqs' => [
                [
                    'q' => 'Why is there no fixed price for Enterprise?',
                    'a' => 'Enterprise deployments are sized per customer — node count, storage, traffic and failover targets all vary. Contact support and we will put together a quote for your workload.',
                ],
                [
                    'q' => 'What does Enterprise include?',
                    'a' => 'Dedicated cluster capacity, automated multi-node failover, real-time deployment logs, priority handling and the full EcoHost deployment engine (ZIP, GitHub, Laravel, Node.js, Python and PHP).',
                ],
                [
                    'q' => 'Can I migrate an existing site to Enterprise?',
                    'a' => 'Yes. Migration is free — our team moves your site across and checks it end to end before traffic is switched over.',
                ],
            ],
        ],

        'reseller' => [
            'slug' => 'reseller',
            'name' => 'Reseller Hosting',
            'tagline' => 'Host your own clients on EcoHost\'s platform.',
            'description' => 'Reseller hosting lets you sell hosting to your own clients on EcoHost\'s NVMe platform, with your own plans, your own branding and one dashboard for every account. Reseller packages are set up with our team, so there is no fixed off-the-shelf price — talk to sales and we will build your package.',
            'hero_points' => [
                'Your own plans and your own branding',
                'One dashboard for every client account',
                'NVMe speed and free SSL for every site',
            ],
            // No plans: no Reseller price exists anywhere in the project.
            'plans' => [],
            'faqs' => [
                [
                    'q' => 'Why is there no fixed price for Reseller?',
                    'a' => 'Reseller packages depend on how many client accounts, how much storage and how much traffic you need. Contact support and we will build a package for your client base.',
                ],
                [
                    'q' => 'Can I use my own branding?',
                    'a' => 'Yes. Your clients see your brand, and you manage all of their accounts from your EcoHost dashboard.',
                ],
                [
                    'q' => 'Do my clients get SSL and backups?',
                    'a' => 'Yes — every site on the platform gets free automatic SSL and automated backups, including your clients\' sites.',
                ],
            ],
        ],

    ],

    'plans' => [

        'shared-basic' => [
            'slug' => 'shared-basic',
            'product' => 'shared',
            'name' => 'Basic',
            'tagline' => 'For a first personal site or portfolio.',
            'price' => 39,
            'renewal_price' => 49,
            'triennial_price' => null,
            'popular' => false,
            'features' => [
                '1 website hosted',
                '10 GB Enterprise NVMe storage',
                '50 GB bandwidth',
                'Free website builder',
                'Weekly automated backups',
                'Free SSL certificate',
                '3 email accounts',
                '3 subdomains',
                '3 FTP accounts',
                '3 databases',
            ],
        ],

        'shared-medium' => [
            'slug' => 'shared-medium',
            'product' => 'shared',
            'name' => 'Medium',
            'tagline' => 'For growing blogs and small business sites.',
            'price' => 69,
            'renewal_price' => 79,
            'triennial_price' => null,
            'popular' => true,
            'features' => [
                '5 websites hosted',
                'Enterprise NVMe storage',
                '100 GB bandwidth',
                'Free website builder',
                'Weekly automated backups',
                'Free SSL certificate',
                'Email, subdomains, FTP & databases included',
            ],
        ],

        'shared-pro' => [
            'slug' => 'shared-pro',
            'product' => 'shared',
            'name' => 'Pro',
            'tagline' => 'For busy sites that need more of everything.',
            'price' => 109,
            'renewal_price' => 129,
            'triennial_price' => null,
            'popular' => false,
            'features' => [
                '10 websites hosted',
                '40 GB Enterprise NVMe storage',
                '160 GB bandwidth',
                'Free website builder',
                'Weekly automated backups',
                'Free SSL certificate',
                'Email, subdomains, FTP & databases included',
            ],
        ],

        'business-bronze' => [
            'slug' => 'business-bronze',
            'product' => 'business',
            'name' => 'Business Bronze',
            'tagline' => 'Basic plan for small sites and personal portfolios.',
            'price' => 39,
            'renewal_price' => 119,
            'triennial_price' => 31,
            'popular' => false,
            'features' => [
                '1 website hosted',
                '100 GB Enterprise NVMe storage',
                '1-click ZIP deployment engine',
                'Weekly automated backups',
                'Free SSL certificate, always',
                'Unlimited bandwidth',
                '10 email accounts',
                'Unlimited subdomains',
                'Terminal console access',
            ],
        ],

        'business-silver' => [
            'slug' => 'business-silver',
            'product' => 'business',
            'name' => 'Business Silver',
            'tagline' => 'Standard plan for growing businesses and developers.',
            'price' => 99,
            'renewal_price' => 199,
            'triennial_price' => 79,
            'popular' => true,
            'features' => [
                '5 websites hosted',
                '150 GB Enterprise NVMe storage',
                'Instant 1-click ZIP deployment',
                'Daily automated cloud backups',
                'Free SSL certificate, always',
                'Unlimited bandwidth',
                '50 email accounts',
                'Unlimited subdomains',
                'Anti-zip-bomb security sandbox',
                'Terminal & SSH console access',
            ],
        ],

        'business-gold' => [
            'slug' => 'business-gold',
            'product' => 'business',
            'name' => 'Business Gold',
            'tagline' => 'Professional plan for agencies and high-traffic businesses.',
            'price' => 249,
            'renewal_price' => 319,
            'triennial_price' => 199,
            'popular' => false,
            'features' => [
                'Unlimited websites hosted',
                '200 GB Ultra Gen4 NVMe storage',
                'Daily automated cloud backups',
                'Free SSL certificate, always',
                'Unlimited bandwidth & 100 inboxes',
                'Automated multi-node failover',
                'Real-time deployment logs',
                'Priority VIP 24/7 phone & chat support',
            ],
        ],

        'cloud-starter' => [
            'slug' => 'cloud-starter',
            'product' => 'cloud',
            'name' => 'Cloud Starter',
            'tagline' => 'Shared cloud hosting on the NVMe cluster.',
            'price' => 39,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => false,
            'features' => [
                '1 website hosted',
                'Hosted on the distributed NVMe cloud',
                '1-click ZIP deployment engine',
                'Weekly automated backups',
                'Free SSL certificate, always',
                'Deploy from ZIP or GitHub',
            ],
        ],

        'cloud-vps' => [
            'slug' => 'cloud-vps',
            'product' => 'cloud',
            'name' => 'Cloud VPS',
            'tagline' => 'Your own KVM virtual server in Mumbai.',
            'price' => 399,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => true,
            'features' => [
                'KVM virtual server in Mumbai',
                'Dedicated CPU slices',
                'Full root access',
                'Sub-30ms latency across India',
                'Enterprise NVMe storage',
                'Free SSL certificate',
            ],
        ],

        'vps-starter' => [
            'slug' => 'vps-starter',
            'product' => 'vps',
            'name' => 'VPS Starter',
            'tagline' => 'Your own KVM virtual server in Mumbai.',
            'price' => 399,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => true,
            'features' => [
                'KVM virtual server in Mumbai',
                'Dedicated CPU slices',
                'Full root access',
                'Sub-30ms latency across India',
                'Enterprise NVMe storage',
                'Free SSL certificate',
            ],
        ],

    ],

];
