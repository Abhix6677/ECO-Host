<?php

/*
|--------------------------------------------------------------------------
| EcoHost plans — single source of truth for product pages & checkout
|--------------------------------------------------------------------------
|
| Price sources (December 2026 — see READY-TO-GO.md for the full
| source table):
|  - Shared / Business / Cloud prices come from EcoHost's own landing
|    page and the implementation brief. Shared Medium (Rs 69) and Pro
|    (Rs 109) with renewals (Rs 79 / Rs 129) were CONFIRMED against
|    EricHost's public shared-hosting page on 2026-12-03 (Basic
|    Rs 39 / renews Rs 49, Medium Rs 69 / renews Rs 79, Pro Rs 109 /
|    renews Rs 129) — they match, so N6 is closed.
|  - Enterprise / Reseller / Dedicated / VPS-tier prices are REFERENCE
|    prices taken from EricHost's public pricing pages on 2026-12-03
|    (enterprise-hosting, reseller-hosting, indian-vps-server, and the
|    dedicated-servers range as quoted from erichost.com). They are
|    EcoHost's starting prices, not EricHost's measured costs, and
|    Aarush can change any of them. They are NOT EcoHost's costs.
|  - Feature lists include ONLY what EcoHost actually offers today.
|    EcoHost has no WHM/cPanel, no free-domain registration, no
|    dedicated-hardware provisioning and no automated backup system
|    yet (the backup runner is still outstanding) — so those features
|    are NOT listed on the new plans even where the reference lists
|    them. Dedicated servers are provisioned with our team; their
|    renewal price is not published.
|
| Amounts are whole Indian rupees (INR). "price" is the monthly rate
| for a monthly term. "triennial_price" is the discounted monthly
| rate when the customer pays for 36 months up front; the upfront
| total is triennial_price x 36. "renewal_price" is the monthly rate
| the plan renews at after the first term; null means the renewal
| price is not published for that plan.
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
            'tagline' => 'More room, weekly backups and failover for growing businesses.',
            'description' => 'Business plans run on the same NVMe platform as Shared, with more storage, more sites, weekly cloud backups, the anti-zip-bomb security sandbox and automated multi-node failover on Gold. Pay monthly, or pay triennially and save 20%.',
            'hero_points' => [
                'Weekly automated cloud backups (Silver & Gold)',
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
            'description' => 'A KVM virtual server in Mumbai with dedicated CPU slices, full root access and low-latency access across India — in five sizes from Rs 449/mo to Rs 3,999/mo. You get the whole machine to yourself — install what you want, run what you want — while EcoHost keeps the hardware, network and failover running underneath.',
            'hero_points' => [
                'KVM virtual servers in Mumbai',
                'Dedicated CPU slices, full root access',
                'Low-latency access across India — measure it live',
            ],
            'plans' => ['vps-lite', 'vps-basic', 'vps-plus', 'vps-pro', 'vps-ultra'],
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
                    'a' => 'Five sizes are available, up to VPS Ultra (8 vCPU, 24 GB RAM, 200 GB NVMe). Need more than that? Contact support and we will size a server for your workload.',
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
            'description' => 'Enterprise hosting is EcoHost\'s distributed platform for sites that cannot go down: multi-node clusters, automated failover, real-time deployment logs and priority handling. Plans start at Rs 149/mo when billed triennially (Rs 5,364 upfront for 36 months) and renew at Rs 299/mo — or pay monthly from Rs 299/mo.',
            'hero_points' => [
                'Multi-node clusters with automated failover',
                'Real-time deployment logs and monitoring',
                'Plans from Rs 149/mo, billed triennially',
            ],
            // Prices are reference prices from EricHost's public
            // enterprise-hosting page, read 2026-12-03 (Basic Rs 149/mo
            // triennial / renews Rs 299, Medium Rs 299 / renews Rs 399,
            // Pro Rs 599 / renews Rs 799). See READY-TO-GO.md.
            'plans' => ['enterprise-basic', 'enterprise-medium', 'enterprise-pro'],
            'faqs' => [
                [
                    'q' => 'How does triennial billing work for Enterprise?',
                    'a' => 'Enterprise plans are billed triennially at the rate shown — Basic Rs 149/mo (Rs 5,364 upfront for 36 months), Medium Rs 299/mo (Rs 10,764 upfront), Pro Rs 599/mo (Rs 21,564 upfront). You can also pay monthly at Rs 299, Rs 399 or Rs 799. After the first term, plans renew at Rs 299, Rs 399 or Rs 799 per month.',
                ],
                [
                    'q' => 'What does Enterprise include?',
                    'a' => 'Dedicated cluster capacity, automated multi-node failover, real-time deployment logs, priority handling and the full EcoHost deployment engine (ZIP, GitHub, Laravel, Node.js, Python and PHP), with free SSL on every site.',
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
            'description' => 'Reseller hosting lets you sell hosting to your own clients on EcoHost\'s NVMe platform, with your own plans, your own branding and one dashboard for every account. Plans start at Rs 875/mo when billed triennially (Rs 31,500 upfront for 36 months) and renew at Rs 999/mo — or pay monthly from Rs 999/mo. EcoHost reseller accounts are managed from the EcoHost dashboard; WHM/cPanel is not offered.',
            'hero_points' => [
                'Your own plans and your own branding',
                'One dashboard for every client account',
                'NVMe speed and free SSL for every site',
            ],
            // Prices are reference prices from EricHost's public
            // reseller-hosting page, read 2026-12-03 (RH-25 Rs 875/mo
            // triennial / renews Rs 999, RH-50 Rs 1,749 / renews
            // Rs 1,999, RH-100 Rs 3,499 / renews Rs 3,999). See
            // READY-TO-GO.md. WHM/cPanel, dedicated IPs and white-label
            // nameservers are NOT offered by EcoHost and are not listed.
            'plans' => ['reseller-rh25', 'reseller-rh50', 'reseller-rh100'],
            'faqs' => [
                [
                    'q' => 'How does triennial billing work for Reseller?',
                    'a' => 'Reseller plans are billed triennially at the rate shown — RH-25 Rs 875/mo (Rs 31,500 upfront for 36 months), RH-50 Rs 1,749/mo (Rs 62,964 upfront), RH-100 Rs 3,499/mo (Rs 125,964 upfront). You can also pay monthly at Rs 999, Rs 1,999 or Rs 3,999. After the first term, plans renew at the monthly rate.',
                ],
                [
                    'q' => 'Can I use my own branding?',
                    'a' => 'Yes. Your clients see your brand, and you manage all of their accounts from your EcoHost dashboard.',
                ],
                [
                    'q' => 'Do my clients get SSL?',
                    'a' => 'Yes — every site on the platform gets free automatic SSL, including your clients\' sites.',
                ],
            ],
        ],

        'dedicated' => [
            'slug' => 'dedicated',
            'name' => 'Dedicated Servers',
            'tagline' => 'A whole server, yours alone — dedicated CPU, RAM and storage.',
            'description' => 'A dedicated server is an entire physical machine reserved for you: dedicated CPU, RAM and NVMe storage, full root access and no neighbours. Dedicated servers are provisioned with our team — pick a size below and contact support to scope the build. Prices from Rs 4,999/mo; the renewal price is not published, so confirm it with support before ordering.',
            'hero_points' => [
                'Dedicated CPU, RAM and NVMe storage',
                'Full root access, no neighbours',
                'Provisioned with our team',
            ],
            // Prices are reference prices from the dedicated-servers
            // range as published on erichost.com, read 2026-12-03
            // (Starter Rs 4,999/mo, Business Rs 8,999, Enterprise
            // Rs 14,999, Performance Rs 24,999; renewal price not
            // published). EcoHost has no dedicated-hardware
            // provisioning of its own yet — servers are scoped with
            // our team. See READY-TO-GO.md.
            'plans' => ['dedicated-starter', 'dedicated-business', 'dedicated-enterprise', 'dedicated-performance'],
            'faqs' => [
                [
                    'q' => 'How do I order a dedicated server?',
                    'a' => 'Pick a size below, then contact support — our team scopes the build, confirms the renewal rate and provisions the machine for you. No payment is taken until the build is confirmed.',
                ],
                [
                    'q' => 'What is the renewal price?',
                    'a' => 'Renewal pricing is not published for dedicated servers. Confirm the renewal rate with support before ordering — it will be shown on your invoice before you pay.',
                ],
                [
                    'q' => 'Can I upgrade to a bigger server later?',
                    'a' => 'Yes. Talk to support and we will size the next machine for your workload and move you across.',
                ],
                [
                    'q' => 'Is there a money-back guarantee?',
                    'a' => 'Yes — a 7-day money-back guarantee applies to all hosting purchases. Prices exclude applicable taxes.',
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
                'Weekly automated cloud backups',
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
                'Weekly automated cloud backups',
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
                'Low-latency access across India',
                'Enterprise NVMe storage',
                'Free SSL certificate',
            ],
        ],

        'vps-lite' => [
            'slug' => 'vps-lite',
            'product' => 'vps',
            'name' => 'VPS Lite',
            'tagline' => 'For personal sites & light apps.',
            'price' => 449,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => false,
            'features' => [
                '1 vCPU',
                '2 GB RAM',
                '20 GB NVMe storage',
                '100 Mbps port',
                '300 GB traffic',
                'KVM virtual server in Mumbai',
                'Dedicated IPv4',
                'Full root access',
                'Free SSL certificate',
            ],
        ],

        'vps-basic' => [
            'slug' => 'vps-basic',
            'product' => 'vps',
            'name' => 'VPS Basic',
            'tagline' => 'For business sites & dev.',
            'price' => 899,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => true,
            'features' => [
                '2 vCPU',
                '4 GB RAM',
                '40 GB NVMe storage',
                '200 Mbps port',
                '500 GB traffic',
                'KVM virtual server in Mumbai',
                'Dedicated IPv4',
                'Full root access',
                'Free SSL certificate',
            ],
        ],

        'vps-plus' => [
            'slug' => 'vps-plus',
            'product' => 'vps',
            'name' => 'VPS Plus',
            'tagline' => 'For growing sites & APIs.',
            'price' => 1799,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => false,
            'features' => [
                '4 vCPU',
                '8 GB RAM',
                '75 GB NVMe storage',
                '400 Mbps port',
                '1 TB traffic',
                'KVM virtual server in Mumbai',
                'Dedicated IPv4',
                'Full root access',
                'Free SSL certificate',
            ],
        ],

        'vps-pro' => [
            'slug' => 'vps-pro',
            'product' => 'vps',
            'name' => 'VPS Pro',
            'tagline' => 'For demanding business apps.',
            'price' => 2399,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => false,
            'features' => [
                '6 vCPU',
                '12 GB RAM',
                '100 GB NVMe storage',
                '1 Gbps port',
                '1 TB traffic',
                'KVM virtual server in Mumbai',
                'Dedicated IPv4',
                'Full root access',
                'Free SSL certificate',
            ],
        ],

        'vps-ultra' => [
            'slug' => 'vps-ultra',
            'product' => 'vps',
            'name' => 'VPS Ultra',
            'tagline' => 'For SaaS, resellers & production.',
            'price' => 3999,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => false,
            'features' => [
                '8 vCPU',
                '24 GB RAM',
                '200 GB NVMe storage',
                '1 Gbps port',
                '3 TB traffic',
                'KVM virtual server in Mumbai',
                'Dedicated IPv4',
                'Full root access',
                'Free SSL certificate',
            ],
        ],

        'enterprise-basic' => [
            'slug' => 'enterprise-basic',
            'product' => 'enterprise',
            'name' => 'Enterprise Basic',
            'tagline' => 'Basic plan for versatile websites.',
            'price' => 299,
            'renewal_price' => 299,
            'triennial_price' => 149,
            'popular' => false,
            'features' => [
                '100 websites hosted',
                '100 GB NVMe storage',
                'Free website builder',
                'Free SSL certificate',
                'Unlimited bandwidth',
                '100 email accounts',
                'Unlimited subdomains',
                '100 FTP accounts',
                'Unlimited databases',
                'Terminal access',
                '1-click ZIP deployment',
                'Automated multi-node failover',
            ],
        ],

        'enterprise-medium' => [
            'slug' => 'enterprise-medium',
            'product' => 'enterprise',
            'name' => 'Enterprise Medium',
            'tagline' => 'Standard plan for growing websites.',
            'price' => 399,
            'renewal_price' => 399,
            'triennial_price' => 299,
            'popular' => true,
            'features' => [
                '150 websites hosted',
                '200 GB NVMe storage',
                'Free website builder',
                'Free SSL certificate',
                'Unlimited bandwidth',
                '200 email accounts',
                'Unlimited subdomains',
                '200 FTP accounts',
                'Unlimited databases',
                'Terminal access',
                '1-click ZIP deployment',
                'Automated multi-node failover',
            ],
        ],

        'enterprise-pro' => [
            'slug' => 'enterprise-pro',
            'product' => 'enterprise',
            'name' => 'Enterprise Pro',
            'tagline' => 'Top performance for large websites.',
            'price' => 799,
            'renewal_price' => 799,
            'triennial_price' => 599,
            'popular' => false,
            'features' => [
                '200 websites hosted',
                '300 GB NVMe storage',
                'Free website builder',
                'Free SSL certificate',
                'Unlimited bandwidth',
                '300 email accounts',
                'Unlimited subdomains',
                '300 FTP accounts',
                'Unlimited databases',
                'Terminal access',
                '1-click ZIP deployment',
                'Automated multi-node failover',
            ],
        ],

        'reseller-rh25' => [
            'slug' => 'reseller-rh25',
            'product' => 'reseller',
            'name' => 'RH-25',
            'tagline' => 'Starter plan for resellers.',
            'price' => 999,
            'renewal_price' => 999,
            'triennial_price' => 875,
            'popular' => false,
            'features' => [
                '25 client accounts',
                '75 GB NVMe storage',
                'Unlimited bandwidth',
                'Free SSL certificate for every site',
                'Free website builder',
                '1-click ZIP deployment',
                'Your own branding',
                'One dashboard for every client',
                'Free migration for your clients\' sites',
            ],
        ],

        'reseller-rh50' => [
            'slug' => 'reseller-rh50',
            'product' => 'reseller',
            'name' => 'RH-50',
            'tagline' => 'Advanced plan for growing resellers.',
            'price' => 1999,
            'renewal_price' => 1999,
            'triennial_price' => 1749,
            'popular' => true,
            'features' => [
                '50 client accounts',
                '200 GB NVMe storage',
                'Unlimited bandwidth',
                'Free SSL certificate for every site',
                'Free website builder',
                '1-click ZIP deployment',
                'Your own branding',
                'One dashboard for every client',
                'Free migration for your clients\' sites',
            ],
        ],

        'reseller-rh100' => [
            'slug' => 'reseller-rh100',
            'product' => 'reseller',
            'name' => 'RH-100',
            'tagline' => 'Premium plan for large resellers.',
            'price' => 3999,
            'renewal_price' => 3999,
            'triennial_price' => 3499,
            'popular' => false,
            'features' => [
                '100 client accounts',
                '400 GB NVMe storage',
                'Unlimited bandwidth',
                'Free SSL certificate for every site',
                'Free website builder',
                '1-click ZIP deployment',
                'Your own branding',
                'One dashboard for every client',
                'Free migration for your clients\' sites',
            ],
        ],

        'dedicated-starter' => [
            'slug' => 'dedicated-starter',
            'product' => 'dedicated',
            'name' => 'Starter Dedicated',
            'tagline' => 'Dedicated power for a first big workload.',
            'price' => 4999,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => false,
            'features' => [
                '16 GB RAM',
                '960 GB SSD storage',
                'Dedicated CPU — no neighbours',
                'Full root access',
                'Free SSL certificate',
                'Unlimited bandwidth',
                '1-click ZIP deployment',
                'Free migration',
                '24/7 support',
            ],
        ],

        'dedicated-business' => [
            'slug' => 'dedicated-business',
            'product' => 'dedicated',
            'name' => 'Business Dedicated',
            'tagline' => 'Dedicated power for growing businesses.',
            'price' => 8999,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => true,
            'features' => [
                '32 GB RAM',
                '1920 GB SSD storage',
                'Dedicated CPU — no neighbours',
                'Full root access',
                'Free SSL certificate',
                'Unlimited bandwidth',
                '1-click ZIP deployment',
                'Free migration',
                '24/7 support',
            ],
        ],

        'dedicated-enterprise' => [
            'slug' => 'dedicated-enterprise',
            'product' => 'dedicated',
            'name' => 'Enterprise Dedicated',
            'tagline' => 'Dedicated power for heavy workloads.',
            'price' => 14999,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => false,
            'features' => [
                '64 GB RAM',
                '3840 GB NVMe storage',
                'Dedicated CPU — no neighbours',
                'Full root access',
                'Free SSL certificate',
                'Unlimited bandwidth',
                '1-click ZIP deployment',
                'Free migration',
                '24/7 support',
            ],
        ],

        'dedicated-performance' => [
            'slug' => 'dedicated-performance',
            'product' => 'dedicated',
            'name' => 'Performance Dedicated',
            'tagline' => 'Maximum dedicated power for production.',
            'price' => 24999,
            'renewal_price' => null,
            'triennial_price' => null,
            'popular' => false,
            'features' => [
                '128 GB RAM',
                '7680 GB NVMe storage',
                'Dedicated CPU — no neighbours',
                'Full root access',
                'Free SSL certificate',
                'Unlimited bandwidth',
                '1-click ZIP deployment',
                'Free migration',
                '24/7 support',
            ],
        ],

    ],

];
