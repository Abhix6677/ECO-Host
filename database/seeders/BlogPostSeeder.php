<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use Illuminate\Database\Seeder;

class BlogPostSeeder extends Seeder
{
    /**
     * Seed the blog with its first post: an honest introduction to what
     * EcoHost is and how it works. No copied content, no invented
     * customers, numbers, or promises.
     */
    public function run(): void
    {
        BlogPost::updateOrCreate(
            ['slug' => 'what-is-ecohost'],
            [
                'title' => 'What is EcoHost? Hosting from a ZIP file, on a cluster you can see',
                'excerpt' => 'EcoHost is a small hosting platform with a simple idea: upload a ZIP of your website, and it is live on a cluster of compute nodes — with a terminal, failover, and free SSL included.',
                'body' => <<<'BODY'
EcoHost started from a simple frustration: putting a website online should not need a control panel manual. You have a website — a folder of files, a Laravel app, a Node.js service, a Python project, or plain PHP. EcoHost's answer is one upload: a ZIP file, or a GitHub repository, deployed to a cluster of compute nodes in seconds.

Here is how it works. You create an account and verify your email. From the dashboard you upload your project as a ZIP — up to 500 MB — and pick its type: Static, Laravel, Node.js, Python, or PHP 8.4. EcoHost validates the archive first, checking its size, its file count, and that nothing inside it escapes the site folder. Then it deploys it to a node and hands you a live subdomain address. If you own a domain, you can attach it from the website page, verify it with a DNS record, and get a free SSL certificate for it.

Under the dashboard is a real cluster, not a single server. Each compute node reports its health with a regular heartbeat. If a node stops answering, the cluster notices and moves its sites to a healthy node — that is the failover system, and you can watch it on the admin nodes page or the public status page. The same cluster powers the web terminal in your dashboard, where you can run commands on a node, fan a command out across nodes, or watch deployment logs as they happen.

EcoHost is early, and this blog will be honest about that. There is no automated checkout yet — plans are bought through a support ticket while that is being built — and domain registration is coming soon rather than available today. What exists today is real: ZIP deploys, GitHub sync, five runtimes, custom domains with free SSL, a live terminal, and failover across nodes. The status page shows the cluster as it actually is, including when a node is degraded.

If you want to try it, the free tier is the Deploy Engine: upload a ZIP, deploy, and see your site live on a subdomain. If something breaks or confuses you, the support page and the knowledge base are there for exactly that — and telling us what went wrong is how the product gets better.
BODY,
                'published_at' => now(),
            ]
        );
    }
}
