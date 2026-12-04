<?php

namespace App\Http\Controllers;

/**
 * Knowledge base. Articles live in a plain PHP array in this controller —
 * no database table — because they are product documentation, not
 * user-generated content. Every article describes what EcoHost actually
 * does today; nothing here promises a feature that does not exist yet.
 */
class KnowledgeBaseController extends Controller
{
    /**
     * Article body blocks: ['heading' => ...], ['p' => ...],
     * ['ul' => [...items]], ['note' => ...].
     *
     * @return array<string, array{title: string, category: string, excerpt: string, body: array<int, array<string, mixed>>}>
     */
    public static function articles(): array
    {
        return [
            'getting-started' => [
                'title' => 'Getting started with EcoHost',
                'category' => 'Getting started',
                'excerpt' => 'Create an account, verify your email, and put your first website live in minutes.',
                'body' => [
                    ['p' => 'EcoHost hosts websites from a ZIP upload or a GitHub repository, on a small cluster of compute nodes that you manage from one dashboard. There is no control panel to learn: you upload, EcoHost deploys, and you get a live URL.'],
                    ['heading' => '1. Create an account'],
                    ['p' => 'Register with your name, email address, and a 6-digit numeric password. You will receive a 6-digit verification code by email — enter it on the verification page before you can use the dashboard. If the email does not arrive, check spam, or request a new code from the verification page.'],
                    ['heading' => '2. Upload your website'],
                    ['p' => 'From the dashboard, choose Upload Website. Give the site a name, pick the project type (Static, Laravel, Node.js, Python, or PHP), and upload a ZIP of your project. Uploads are limited to 500 MB and 10,000 files.'],
                    ['heading' => '3. Deploy and visit it'],
                    ['p' => 'After the upload, press Deploy Site. EcoHost validates the ZIP, extracts it, and serves it from a cluster node. Your site gets a free subdomain address straight away, and you can attach your own custom domain later from the website detail page.'],
                    ['heading' => 'What you get on every plan'],
                    ['ul' => [
                        'Free automatic SSL on EcoHost subdomains and on verified custom domains.',
                        'A web terminal and deployment logs in the dashboard.',
                        'Automatic failover: if the node serving your site goes down, the cluster moves it.',
                    ]],
                ],
            ],
            'deploying-a-zip' => [
                'title' => 'Deploying a website from a ZIP file',
                'category' => 'Deploying',
                'excerpt' => 'How to package a ZIP EcoHost accepts, and what happens during deployment.',
                'body' => [
                    ['p' => 'The fastest way to put a site on EcoHost is a ZIP upload. EcoHost checks the archive before it deploys anything, so a bad upload fails safely instead of taking your live site down.'],
                    ['heading' => 'Packaging your ZIP'],
                    ['ul' => [
                        'Put your site files at the top level of the ZIP (an index.html, index.php, or your app entry point at the root), not inside an extra folder.',
                        'Maximum size is 500 MB, with at most 10,000 files inside the archive.',
                        'For static sites, script files (.php, .py, .sh and similar) are rejected — pick the matching project type (PHP, Python, and so on) if your site needs them.',
                        'Very highly compressed archives are rejected as a safety measure (a compression ratio above 100:1 is treated as a zip bomb).',
                    ]],
                    ['heading' => 'What deployment does'],
                    ['p' => 'EcoHost validates the ZIP, extracts it to the assigned node, records a checksum for the deployment, and serves the result. The Deployments page shows the log for every deployment, and a previous deployment can be rolled back from there if a new one misbehaves.'],
                    ['heading' => 'Updating a live site'],
                    ['p' => 'Upload a new ZIP for the same website and deploy again. The new version replaces the old one; the previous deployment stays available for rollback.'],
                    ['note' => 'If a deployment fails, open the deployment log first — it names the exact step that failed — and include that text if you open a support ticket.'],
                ],
            ],
            'runtimes' => [
                'title' => 'Which runtimes can I host?',
                'category' => 'Deploying',
                'excerpt' => 'Static sites, Laravel, Node.js, Python, and PHP — what each project type supports.',
                'body' => [
                    ['p' => 'EcoHost is not a static-only host. One upload form covers five project types, and the cluster runs each one on a node that supports it.'],
                    ['heading' => 'Available project types'],
                    ['ul' => [
                        'Static — plain HTML, CSS, and JavaScript. No server-side code runs.',
                        'Laravel — PHP 8.4 Laravel applications, deployed from a ZIP or a GitHub branch.',
                        'Node.js — JavaScript applications with a start command.',
                        'Python — Python applications with a start command.',
                        'PHP — plain PHP 8.4 scripts and applications.',
                    ]],
                    ['heading' => 'Choosing the right type'],
                    ['p' => 'Pick the type that matches your code. A static upload that contains .php files will be rejected, because static sites never execute code — choose PHP or Laravel instead. If you are unsure, start with Static for a plain website and switch project types by creating a new website entry for the same code.'],
                    ['note' => 'Runtime support depends on the cluster nodes: the admin nodes page lists which runtimes each node reports.'],
                ],
            ],
            'custom-domains' => [
                'title' => 'Custom domains & SSL',
                'category' => 'Domains & SSL',
                'excerpt' => 'Pointing your own domain at an EcoHost site, verifying it, and getting free SSL.',
                'body' => [
                    ['p' => 'Every EcoHost site works on a free EcoHost subdomain. You can also serve it from a domain you already own — for example, www.yourdomain.com.'],
                    ['heading' => 'Attaching a domain you own'],
                    ['ul' => [
                        'Open the website in your dashboard and add the domain under Custom Domain & SSL.',
                        'EcoHost gives you a TXT verification value. Add a DNS TXT record at _ecohost-challenge.yourdomain.com with that value, then press Verify.',
                        'Once verified, point your domain\'s DNS at EcoHost as instructed on the same page.',
                    ]],
                    ['heading' => 'SSL certificates'],
                    ['p' => 'A free SSL certificate is issued automatically once your domain is verified, so visitors reach your site over HTTPS. If the certificate has not appeared, check that the domain is still verified and that DNS has finished propagating — this can take some time after a DNS change.'],
                    ['heading' => 'Domain registration — coming soon'],
                    ['p' => 'EcoHost does not sell or register domain names yet, and domain transfers are not available. You need to buy your domain from a domain registrar first, then attach it here. Domain registration on EcoHost is planned and will be announced when it is ready.'],
                ],
            ],
            'ssl' => [
                'title' => 'How SSL works on EcoHost',
                'category' => 'Domains & SSL',
                'excerpt' => 'Free HTTPS on EcoHost subdomains and verified custom domains — and what to do when the padlock does not appear.',
                'body' => [
                    ['p' => 'All EcoHost subdomains are served over HTTPS with a free certificate. Verified custom domains get a free certificate too, issued automatically after verification.'],
                    ['heading' => 'When HTTPS does not appear'],
                    ['ul' => [
                        'Wait for DNS to propagate after a change — this is the most common cause, and it is outside EcoHost\'s control.',
                        'Confirm the domain still shows as verified on the website detail page.',
                        'Check that you are visiting the https:// address, and that no old redirect or browser cache is sending you to the http:// version.',
                    ]],
                    ['heading' => 'Mixed content'],
                    ['p' => 'If the padlock shows a warning, your page is probably loading an image, script, or stylesheet over plain http://. Change those links to https:// (or to relative paths) and the warning goes away.'],
                ],
            ],
            'billing-manual-payment' => [
                'title' => 'Plans, billing & manual payment',
                'category' => 'Billing',
                'excerpt' => 'What plans cost, how renewal prices work, and how to pay while automated checkout is being built.',
                'body' => [
                    ['p' => 'EcoHost plans are listed on the pricing section of the homepage. Each plan card shows the monthly price and, where it applies, the renewal price — the price you pay when the plan renews is shown next to the plan, not hidden.'],
                    ['heading' => 'Paying for a plan'],
                    ['p' => 'EcoHost does not have automated card or UPI checkout yet. To buy a plan or renew one, open a support ticket from the Contact page and tell us which plan you want and for how long. The support team will confirm the total and the payment steps by email. Do not send payment details through the ticket form itself — you will only ever be asked for payment through the method the support team confirms by email.'],
                    ['heading' => 'Money-back guarantee'],
                    ['p' => 'Every paid plan comes with a 7-day money-back guarantee. If the plan does not work for you within the first 7 days, open a support ticket and ask for a refund.'],
                    ['heading' => 'Upgrades'],
                    ['p' => 'You can move between plans as your site grows. Open a support ticket to change plan — upgrades take effect without downtime, and the price difference is confirmed by the support team before anything is charged.'],
                ],
            ],
            'failover-terminal' => [
                'title' => 'Failover, the cluster & the web terminal',
                'category' => 'Cluster & terminal',
                'excerpt' => 'How EcoHost keeps sites up when a node fails, and how to use the built-in terminal.',
                'body' => [
                    ['p' => 'EcoHost runs your sites on a cluster of compute nodes instead of a single server. The dashboard, the terminal, and the admin nodes page all read from the same live cluster data.'],
                    ['heading' => 'Failover'],
                    ['p' => 'Each node sends a heartbeat to the master. If a node stops reporting, the cluster marks it unhealthy and moves its sites and jobs to a healthy node. The admin nodes page shows every node\'s status and the failover history, and the public status page shows the same live state for everyone to see.'],
                    ['heading' => 'The web terminal'],
                    ['p' => 'The Terminal page in your dashboard gives you a shell on the cluster without installing anything. It has three modes: Normal Shell (one node), Distributed (a command fanned out across nodes), and Hybrid Runtime. You can switch nodes, rename sessions, and run the same commands you would run over SSH.'],
                    ['heading' => 'Seeing the live state'],
                    ['p' => 'The public status page (/status) shows each node, its status, and how fresh its last heartbeat is. If a node is degraded or unreachable, the status page says so — it never claims everything is fine when it is not.'],
                ],
            ],
        ];
    }

    /**
     * Knowledge base index, grouped by category.
     */
    public function index()
    {
        $articles = self::articles();

        $grouped = [];
        foreach ($articles as $slug => $article) {
            $grouped[$article['category']][$slug] = $article;
        }

        return view('support.kb', [
            'grouped' => $grouped,
            'count' => count($articles),
        ]);
    }

    /**
     * One article, by slug. Unknown slugs are a 404.
     */
    public function show(string $slug)
    {
        $articles = self::articles();

        if (!isset($articles[$slug])) {
            abort(404, 'That help article does not exist.');
        }

        $article = $articles[$slug];

        $related = collect($articles)
            ->filter(fn ($a, $s) => $s !== $slug && $a['category'] === $article['category'])
            ->take(4)
            ->all();

        return view('support.kb-article', [
            'slug' => $slug,
            'article' => $article,
            'related' => $related,
        ]);
    }
}
