// EcoHost frontend entry — every library is bundled locally via Vite (no CDNs).
// Previously the layout/landing/terminal pages loaded Tailwind (Play CDN),
// Alpine.js, Lucide and xterm.js from external CDNs; those scripts are gone
// and the same libraries are imported here instead.
import Alpine from 'alpinejs';
import * as lucide from 'lucide';
import { Terminal } from '@xterm/xterm';
import { FitAddon } from '@xterm/addon-fit';
import { WebLinksAddon } from '@xterm/addon-web-links';
import '@xterm/xterm/css/xterm.css';

// Expose the globals the Blade views expect (previously provided by the CDN
// scripts). The terminal page uses `new Terminal(...)`,
// `new FitAddon.FitAddon()` and `new WebLinksAddon.WebLinksAddon()` — the
// UMD global shapes from the old jsdelivr builds — so the addons are exposed
// as namespace objects with the same shape.
window.Alpine = Alpine;
window.lucide = lucide;
window.Terminal = Terminal;
window.FitAddon = { FitAddon };
window.WebLinksAddon = { WebLinksAddon };

Alpine.start();
lucide.createIcons({ icons: lucide.icons });
