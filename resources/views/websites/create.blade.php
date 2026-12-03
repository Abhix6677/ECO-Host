@extends('layouts.app')

@section('title', 'Add New Website')

@section('content')
<div class="max-w-3xl mx-auto space-y-6" x-data="{
    sourceType: '{{ old('source_type', 'zip') }}',
    templateId: '{{ old('template_id', 'static-tailwind') }}',
    projectType: 'auto',
    phpVersion: '8.2',
    nodeVersion: '20',
    pythonVersion: '3.11',
    docroot: '',
    entryPoint: '',
    startCommand: '',
    autoDeploy: true,
    envVars: '',
    showAdvanced: false,
    isDragging: false,
    fileName: null,
    fileSize: null,
    isUploading: false,
    githubUrl: '',
    projectName: '{{ old('name') }}',

    selectTemplate(id, name, type) {
        this.templateId = id;
        if (!this.projectName || this.projectName.startsWith('Tailwind') || this.projectName.startsWith('Node') || this.projectName.startsWith('Python') || this.projectName.startsWith('PHP')) {
            this.projectName = name;
        }
        if (type) {
            this.projectType = type;
        }
    },

    handleFile(file) {
        if (file && file.name.endsWith('.zip')) {
            const maxBytes = 524288000; // 500 MB (matches ZipValidationService)
            if (file.size > maxBytes) {
                alert('File is too large! Maximum allowed ZIP size is 500 MB. Your file is ' + (file.size / 1048576).toFixed(1) + ' MB.');
                return;
            }
            this.fileName = file.name;
            this.fileSize = file.size >= 1048576
                ? (file.size / 1048576).toFixed(1) + ' MB'
                : (file.size / 1024).toFixed(1) + ' KB';
            document.getElementById('zip_file').files = this.createFileList(file);
            if (!this.projectName) {
                this.projectName = file.name.replace(/\.zip$/i, '');
            }
        }
    },
    createFileList(file) {
        const dt = new DataTransfer();
        dt.items.add(file);
        return dt.files;
    },
    parseGithubName() {
        if (this.githubUrl && !this.projectName) {
            const parts = this.githubUrl.trim().replace(/\.git$/i, '').split('/');
            if (parts.length >= 2) {
                const repo = parts[parts.length - 1] || parts[parts.length - 2];
                if (repo && repo !== 'github.com') {
                    this.projectName = repo.replace(/[-_]/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                }
            }
        }
    }
}">

    <!-- Page Header -->
    <div class="flex items-center space-x-3 sm:space-x-4">
        <a href="{{ route('websites.index') }}" class="p-2 sm:p-2.5 rounded-xl bg-white border border-[var(--eh-card-border)] text-slate-500 hover:text-[var(--eh-primary)] transition shadow-xs">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <div>
            <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">Upload New Website</h2>
            <p class="text-xs sm:text-sm font-medium text-[var(--eh-text-muted)] mt-0.5">Host Static, Vanilla PHP, or Full Laravel Applications with isolated worker runtimes</p>
        </div>
    </div>

    <!-- Validation Error Alert -->
    @if (isset($errors) && $errors->any())
        <div class="p-3 sm:p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 shadow-xs">
            <div class="flex items-start space-x-2.5">
                <i data-lucide="alert-triangle" class="w-4 h-4 mt-0.5 shrink-0 text-rose-600"></i>
                <div>
                    <p class="font-extrabold text-xs sm:text-sm mb-1">Please fix the following errors:</p>
                    <ul class="text-[11px] sm:text-xs list-disc list-inside space-y-0.5 font-medium">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if (session('error') || request('error') === 'post_too_large')
        <div x-data="{ show: true }" x-show="show" class="p-3 sm:p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 shadow-xs">
            <div class="flex items-start justify-between space-x-2.5">
                <div class="flex items-start space-x-2.5">
                    <i data-lucide="x-circle" class="w-4 h-4 mt-0.5 shrink-0 text-rose-600"></i>
                    <span class="text-xs sm:text-sm font-bold">{{ session('error') ?? '❌ Upload failed: The uploaded file is too large. Maximum allowed ZIP upload size is 500 MB.' }}</span>
                </div>
                <button @click="show = false" class="shrink-0 text-rose-600 hover:text-rose-800">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </button>
            </div>
        </div>
    @endif

    <!-- Source Type Tabs -->
    <div class="grid grid-cols-1 sm:grid-cols-3 p-1 bg-white border border-[var(--eh-card-border)] rounded-xl gap-1.5 shadow-xs">
        <button type="button" @click="sourceType = 'zip'"
                :class="sourceType === 'zip' ? 'bg-[var(--eh-primary)] text-white font-extrabold shadow-sm shadow-indigo-600/25' : 'text-slate-600 hover:text-[var(--eh-primary)] font-bold'"
                class="py-2 px-3 rounded-lg text-xs sm:text-sm transition flex items-center justify-center space-x-1.5">
            <i data-lucide="file-archive" class="w-3.5 h-3.5"></i>
            <span>Upload ZIP File</span>
        </button>

        <button type="button" @click="sourceType = 'github'"
                :class="sourceType === 'github' ? 'bg-[var(--eh-primary)] text-white font-extrabold shadow-sm shadow-indigo-600/25' : 'text-slate-600 hover:text-[var(--eh-primary)] font-bold'"
                class="py-2 px-3 rounded-lg text-xs sm:text-sm transition flex items-center justify-center space-x-1.5">
            <i data-lucide="github" class="w-3.5 h-3.5"></i>
            <span>Import from GitHub</span>
        </button>

        <button type="button" @click="sourceType = 'template'"
                :class="sourceType === 'template' ? 'bg-[var(--eh-primary)] text-white font-extrabold shadow-sm shadow-indigo-600/25' : 'text-slate-600 hover:text-[var(--eh-primary)] font-bold'"
                class="py-2 px-3 rounded-lg text-xs sm:text-sm transition flex items-center justify-center space-x-1.5">
            <i data-lucide="layout-template" class="w-3.5 h-3.5"></i>
            <span>Marketplace Presets</span>
        </button>
    </div>

    <!-- Upload / Import Card -->
    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 sm:p-6 shadow-xs">

        <form method="POST" action="{{ route('websites.store') }}" enctype="multipart/form-data"
              @submit="isUploading = true" class="space-y-4 sm:space-y-5">
            @csrf
            <input type="hidden" name="source_type" :value="sourceType">
            <input type="hidden" name="template_id" :value="sourceType === 'template' ? templateId : ''">

            <!-- Website Name -->
            <div>
                <label for="name" class="block text-[11px] sm:text-xs font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1.5">
                    Website Project Name
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="tag" class="w-4 h-4"></i>
                    </div>
                    <input type="text" name="name" id="name" x-model="projectName" required
                           placeholder="e.g., My Portfolio, Laravel SaaS API"
                           class="w-full pl-9 pr-3.5 py-2 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[var(--eh-ink)] placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[var(--eh-primary)] focus:ring-2 focus:ring-indigo-500/20 text-xs sm:text-sm font-semibold transition shadow-xs">
                </div>
            </div>

            <!-- Custom Website Domain -->
            <div>
                <label for="subdomain" class="block text-[11px] sm:text-xs font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1.5 flex items-center justify-between">
                    <span>Choose Custom Subdomain</span>
                    <span class="text-[10px] sm:text-[11px] text-[var(--eh-primary)] font-bold">Auto routed · e.g. mysite.lvh.me</span>
                </label>
                <div class="relative flex rounded-xl border border-slate-200 bg-slate-50 overflow-hidden focus-within:bg-white focus-within:border-[var(--eh-primary)] focus-within:ring-2 focus-within:ring-indigo-500/20 transition shadow-xs">
                    <div class="pl-3 flex items-center text-slate-400">
                        <i data-lucide="globe" class="w-4 h-4"></i>
                    </div>
                    <input type="text" name="subdomain" id="subdomain" value="{{ old('subdomain') }}"
                           placeholder="my-cool-site"
                           class="w-full pl-2.5 pr-2 py-2 sm:py-2.5 bg-transparent text-[var(--eh-ink)] placeholder-slate-400 focus:outline-none text-xs sm:text-sm font-mono font-bold">
                    <span class="pr-3 flex items-center text-[var(--eh-primary)] font-mono text-xs sm:text-sm font-bold shrink-0">
                        .lvh.me
                    </span>
                </div>
            </div>

            <!-- Project Runtime Environment Selector -->
            <div>
                <label class="block text-[11px] sm:text-xs font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1.5 flex items-center justify-between">
                    <span>Hosting Environment &amp; Runtime</span>
                    <span class="text-[10px] sm:text-[11px] text-[var(--eh-primary)] font-bold">🤖 AI-Powered Auto Detection</span>
                </label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 sm:gap-2.5">
                    <!-- Auto-detect -->
                    <label class="relative flex flex-col p-2.5 sm:p-3 rounded-xl border cursor-pointer transition select-none"
                           :class="projectType === 'auto' ? 'border-[var(--eh-primary)] bg-indigo-50/50 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'">
                        <input type="radio" name="project_type" value="auto" x-model="projectType" class="sr-only">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="w-6 h-6 rounded-lg bg-indigo-100 text-[var(--eh-primary)] flex items-center justify-center">
                                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                            </span>
                            <span x-show="projectType === 'auto'" class="w-1.5 h-1.5 rounded-full bg-[var(--eh-primary)]"></span>
                        </div>
                        <span class="font-extrabold text-xs text-[var(--eh-ink)]">Auto-Detect (AI)</span>
                        <span class="text-[9px] sm:text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">Deep inspection of files</span>
                    </label>

                    <!-- Laravel -->
                    <label class="relative flex flex-col p-2.5 sm:p-3 rounded-xl border cursor-pointer transition select-none"
                           :class="projectType === 'laravel' ? 'border-[var(--eh-primary)] bg-indigo-50/50 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'">
                        <input type="radio" name="project_type" value="laravel" x-model="projectType" class="sr-only">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="w-6 h-6 rounded-lg bg-red-100 text-red-600 flex items-center justify-center">
                                <i data-lucide="flame" class="w-3.5 h-3.5"></i>
                            </span>
                            <span x-show="projectType === 'laravel'" class="w-1.5 h-1.5 rounded-full bg-[var(--eh-primary)]"></span>
                        </div>
                        <span class="font-extrabold text-xs text-[var(--eh-ink)]">Laravel App</span>
                        <span class="text-[9px] sm:text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">Fullstack MVC &amp; Artisan</span>
                    </label>

                    <!-- Node.js -->
                    <label class="relative flex flex-col p-2.5 sm:p-3 rounded-xl border cursor-pointer transition select-none"
                           :class="projectType === 'nodejs' ? 'border-[var(--eh-primary)] bg-indigo-50/50 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'">
                        <input type="radio" name="project_type" value="nodejs" x-model="projectType" class="sr-only">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center">
                                <i data-lucide="box" class="w-3.5 h-3.5"></i>
                            </span>
                            <span x-show="projectType === 'nodejs'" class="w-1.5 h-1.5 rounded-full bg-[var(--eh-primary)]"></span>
                        </div>
                        <span class="font-extrabold text-xs text-[var(--eh-ink)]">Node.js App</span>
                        <span class="text-[9px] sm:text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">Express, Fastify, APIs</span>
                    </label>

                    <!-- Python -->
                    <label class="relative flex flex-col p-2.5 sm:p-3 rounded-xl border cursor-pointer transition select-none"
                           :class="projectType === 'python' ? 'border-[var(--eh-primary)] bg-indigo-50/50 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'">
                        <input type="radio" name="project_type" value="python" x-model="projectType" class="sr-only">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center">
                                <i data-lucide="terminal" class="w-3.5 h-3.5"></i>
                            </span>
                            <span x-show="projectType === 'python'" class="w-1.5 h-1.5 rounded-full bg-[var(--eh-primary)]"></span>
                        </div>
                        <span class="font-extrabold text-xs text-[var(--eh-ink)]">Python App</span>
                        <span class="text-[9px] sm:text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">Flask, FastAPI, Django</span>
                    </label>

                    <!-- Vanilla PHP -->
                    <label class="relative flex flex-col p-2.5 sm:p-3 rounded-xl border cursor-pointer transition select-none"
                           :class="projectType === 'php' ? 'border-[var(--eh-primary)] bg-indigo-50/50 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'">
                        <input type="radio" name="project_type" value="php" x-model="projectType" class="sr-only">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="w-6 h-6 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center font-bold text-[10px]">
                                PHP
                            </span>
                            <span x-show="projectType === 'php'" class="w-1.5 h-1.5 rounded-full bg-[var(--eh-primary)]"></span>
                        </div>
                        <span class="font-extrabold text-xs text-[var(--eh-ink)]">Vanilla PHP</span>
                        <span class="text-[9px] sm:text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">Scripts, forms &amp; APIs</span>
                    </label>

                    <!-- Static HTML -->
                    <label class="relative flex flex-col p-2.5 sm:p-3 rounded-xl border cursor-pointer transition select-none"
                           :class="projectType === 'static' ? 'border-[var(--eh-primary)] bg-indigo-50/50 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'">
                        <input type="radio" name="project_type" value="static" x-model="projectType" class="sr-only">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="w-6 h-6 rounded-lg bg-teal-100 text-teal-700 flex items-center justify-center">
                                <i data-lucide="file-code" class="w-3.5 h-3.5"></i>
                            </span>
                            <span x-show="projectType === 'static'" class="w-1.5 h-1.5 rounded-full bg-[var(--eh-primary)]"></span>
                        </div>
                        <span class="font-extrabold text-xs text-[var(--eh-ink)]">Static Site</span>
                        <span class="text-[9px] sm:text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">HTML, CSS, JS, Vite</span>
                    </label>
                </div>
            </div>

            <!-- Advanced Runtime Configuration (Docroot, Entry Point, Versions, Env Vars) -->
            <div class="border border-slate-200 rounded-xl p-3 sm:p-3.5 bg-slate-50/60 space-y-3">
                <button type="button" @click="showAdvanced = !showAdvanced"
                        class="w-full flex items-center justify-between text-xs font-extrabold text-[var(--eh-ink)] hover:text-[var(--eh-primary)] transition">
                    <span class="flex items-center space-x-2">
                        <i data-lucide="sliders" class="w-3.5 h-3.5 text-[var(--eh-primary)]"></i>
                        <span>Advanced Environment &amp; Server Settings (Docroot, Versions, Commands, .env)</span>
                    </span>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 transform transition-transform" :class="showAdvanced ? 'rotate-180' : ''"></i>
                </button>

                <div x-show="showAdvanced" x-collapse class="space-y-3 pt-2 border-t border-slate-200">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <!-- PHP Version -->
                        <div>
                            <label class="block text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1">
                                PHP Version
                            </label>
                            <select name="php_version" x-model="phpVersion"
                                    class="w-full px-2.5 py-1.5 sm:py-2 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-[var(--eh-ink)] focus:outline-none focus:border-[var(--eh-primary)]">
                                <option value="8.4">PHP 8.4 (Latest)</option>
                                <option value="8.3">PHP 8.3</option>
                                <option value="8.2" selected>PHP 8.2 (Recommended)</option>
                                <option value="8.1">PHP 8.1</option>
                            </select>
                        </div>

                        <!-- Node Version -->
                        <div>
                            <label class="block text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1">
                                Node.js Version
                            </label>
                            <select name="node_version" x-model="nodeVersion"
                                    class="w-full px-2.5 py-1.5 sm:py-2 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-[var(--eh-ink)] focus:outline-none focus:border-[var(--eh-primary)]">
                                <option value="22">Node.js 22 (LTS)</option>
                                <option value="20" selected>Node.js 20 (Recommended)</option>
                                <option value="18">Node.js 18</option>
                            </select>
                        </div>

                        <!-- Python Version -->
                        <div>
                            <label class="block text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1">
                                Python Version
                            </label>
                            <select name="python_version" x-model="pythonVersion"
                                    class="w-full px-2.5 py-1.5 sm:py-2 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-[var(--eh-ink)] focus:outline-none focus:border-[var(--eh-primary)]">
                                <option value="3.12">Python 3.12 (Latest)</option>
                                <option value="3.11" selected>Python 3.11 (Recommended)</option>
                                <option value="3.10">Python 3.10</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Document Root -->
                        <div>
                            <label class="block text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1">
                                Document Root (Public Directory)
                            </label>
                            <input type="text" name="docroot" x-model="docroot"
                                   placeholder="Leave empty for AI auto-detection (e.g. public)"
                                   class="w-full px-2.5 py-1.5 sm:py-2 bg-white border border-slate-200 rounded-lg text-xs font-mono font-medium text-[var(--eh-ink)] focus:outline-none focus:border-[var(--eh-primary)]">
                        </div>

                        <!-- Entry Point -->
                        <div>
                            <label class="block text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1">
                                Entry Point (Script File)
                            </label>
                            <input type="text" name="entry_point" x-model="entryPoint"
                                   placeholder="e.g. server.js, app.py, index.php"
                                   class="w-full px-2.5 py-1.5 sm:py-2 bg-white border border-slate-200 rounded-lg text-xs font-mono font-medium text-[var(--eh-ink)] focus:outline-none focus:border-[var(--eh-primary)]">
                        </div>
                    </div>

                    <!-- Custom Start Command -->
                    <div>
                        <label class="block text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1 flex items-center justify-between">
                            <span>Custom Start Command (Optional)</span>
                            <span class="text-[9px] sm:text-[10px] text-slate-400 normal-case">Defaults to AI-generated start command</span>
                        </label>
                        <input type="text" name="start_command" x-model="startCommand"
                               placeholder="e.g. node server.js, python3 app.py, gunicorn app:app"
                               class="w-full px-2.5 py-1.5 sm:py-2 bg-white border border-slate-200 rounded-lg text-xs font-mono font-medium text-[var(--eh-ink)] focus:outline-none focus:border-[var(--eh-primary)]">
                    </div>

                    <!-- Environment Variables (.env) -->
                    <div>
                        <label class="block text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1 flex items-center justify-between">
                            <span>Environment Variables (.env)</span>
                            <span class="text-[9px] sm:text-[10px] text-slate-400 normal-case">Injected securely on receiver node</span>
                        </label>
                        <textarea name="env_vars" x-model="envVars" rows="3"
                                  placeholder="APP_ENV=production&#10;APP_DEBUG=false&#10;PORT=8000&#10;DB_CONNECTION=sqlite"
                                  class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-[var(--eh-ink)] placeholder-slate-400 focus:outline-none focus:border-[var(--eh-primary)]"></textarea>
                    </div>
                </div>
            </div>

            <!-- TAB 1: ZIP File Upload -->
            <div x-show="sourceType === 'zip'" x-transition>
                <label class="block text-[11px] sm:text-xs font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1.5">
                    Website Archive (.ZIP)
                </label>

                <div
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="isDragging = false; handleFile($event.dataTransfer.files[0])"
                    @click="$refs.fileInput.click()"
                    :class="isDragging ? 'border-[var(--eh-primary)] bg-indigo-50/50' : 'border-slate-200 hover:border-indigo-300 hover:bg-slate-50/50'"
                    class="relative border-2 border-dashed rounded-xl p-5 sm:p-6 text-center cursor-pointer transition-all duration-200"
                >
                    <input
                        type="file"
                        name="zip_file"
                        id="zip_file"
                        accept=".zip"
                        class="hidden"
                        x-ref="fileInput"
                        @change="handleFile($event.target.files[0])"
                    >

                    <!-- Default State -->
                    <div x-show="!fileName" class="space-y-2">
                        <div class="w-12 h-12 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center mx-auto text-[var(--eh-primary)] shadow-xs">
                            <i data-lucide="upload-cloud" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <p class="text-[var(--eh-ink)] font-bold text-xs sm:text-sm">Drop your website.zip here</p>
                            <p class="text-[var(--eh-text-muted)] text-[11px] sm:text-xs mt-0.5">or <span class="text-[var(--eh-primary)] font-bold">click to browse</span></p>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-slate-400 pt-1 font-medium">Supports Static, PHP, Node.js, Python, and Laravel projects • Max 500 MB per archive</p>
                    </div>

                    <!-- File Selected State -->
                    <div x-show="fileName" class="space-y-2">
                        <div class="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center mx-auto text-emerald-600 shadow-xs">
                            <i data-lucide="file-archive" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <p class="text-emerald-700 font-extrabold text-xs sm:text-sm" x-text="fileName"></p>
                            <p class="text-[var(--eh-text-muted)] text-[11px] mt-0.5 font-medium" x-text="fileSize"></p>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-[var(--eh-primary)] font-bold">✓ ZIP selected — click to change file</p>
                    </div>
                </div>
            </div>

            <!-- TAB 2: GitHub Repository Link -->
            <div x-show="sourceType === 'github'" x-transition class="space-y-3">
                <label for="github_url" class="block text-[11px] sm:text-xs font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1">
                    Public GitHub Repository URL
                </label>

                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="github" class="w-4 h-4 text-[var(--eh-primary)]"></i>
                    </div>
                    <input type="url" name="github_url" id="github_url" x-model="githubUrl" @input="parseGithubName()"
                           placeholder="https://github.com/username/repository"
                           class="w-full pl-9 pr-3.5 py-2 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[var(--eh-ink)] placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[var(--eh-primary)] focus:ring-2 focus:ring-indigo-500/20 text-xs sm:text-sm font-mono transition shadow-xs">
                </div>

                <div class="p-3 rounded-xl bg-[var(--eh-surface)] border border-indigo-100 space-y-1.5 text-xs text-[var(--eh-text-muted)]">
                    <div class="flex items-center space-x-1.5 text-[var(--eh-primary)] font-extrabold text-xs">
                        <i data-lucide="git-branch" class="w-3.5 h-3.5"></i>
                        <span>Automatic Branch Detection &amp; Deployment</span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] leading-relaxed font-medium">
                        EcoHost will automatically clone and stream the <code class="text-emerald-700 font-mono font-bold bg-white px-1 py-0.5 rounded border border-emerald-200">main</code> (or <code class="text-emerald-700 font-mono font-bold bg-white px-1 py-0.5 rounded border border-emerald-200">master</code>) branch of your public GitHub repository, validate your code, and deploy to EcoHost Cloud 24/7 Engine!
                    </p>
                </div>
            </div>

            <!-- TAB 3: Marketplace Templates -->
            <div x-show="sourceType === 'template'" x-transition class="space-y-3">
                <div class="flex items-center justify-between">
                    <label class="block text-[11px] sm:text-xs font-extrabold text-[var(--eh-ink)] uppercase tracking-wider">
                        Choose Starter Application Template
                    </label>
                    <span class="text-[10px] sm:text-[11px] text-emerald-600 font-bold bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200 flex items-center space-x-1">
                        <i data-lucide="zap" class="w-3 h-3 text-emerald-600"></i>
                        <span>Zero Setup • Instant Scaffolding</span>
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($templates ?? [] as $t)
                        <div @click="selectTemplate('{{ $t['id'] }}', '{{ $t['name'] }}', '{{ $t['project_type'] }}')"
                             :class="templateId === '{{ $t['id'] }}' ? 'border-[var(--eh-primary)] ring-2 ring-indigo-500/20 bg-indigo-50/40' : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/50'"
                             class="relative border rounded-2xl p-4 cursor-pointer transition-all duration-200 flex flex-col justify-between space-y-3 shadow-xs">

                            <div class="flex items-start justify-between">
                                <div class="flex items-center space-x-2.5">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-base shadow-xs {{ $t['id'] === 'static-tailwind' ? 'bg-emerald-100 text-emerald-600' : ($t['id'] === 'nodejs-express' ? 'bg-amber-100 text-amber-600' : ($t['id'] === 'python-fastapi' ? 'bg-sky-100 text-sky-600' : 'bg-indigo-100 text-indigo-600')) }}">
                                        @if ($t['id'] === 'static-tailwind')
                                            🌐
                                        @elseif ($t['id'] === 'nodejs-express')
                                            ⚡
                                        @elseif ($t['id'] === 'python-fastapi')
                                            🐍
                                        @else
                                            🐘
                                        @endif
                                    </div>
                                    <div>
                                        <h4 class="font-extrabold text-xs sm:text-sm text-[var(--eh-ink)] leading-snug">{{ $t['name'] }}</h4>
                                        <span class="text-[10px] text-slate-500 font-mono font-medium">{{ $t['category'] }} &bull; {{ $t['framework'] }}</span>
                                    </div>
                                </div>
                                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 font-mono">
                                    {{ $t['badge'] }}
                                </span>
                            </div>

                            <p class="text-[11px] text-[var(--eh-text-muted)] line-clamp-2 leading-relaxed">
                                {{ $t['description'] }}
                            </p>

                            <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-[10px] font-mono text-slate-500">
                                <span>Entry: <code class="text-indigo-600 font-bold">{{ $t['entry_point'] }}</code></span>
                                <span x-show="templateId === '{{ $t['id'] }}'" class="text-[var(--eh-primary)] font-bold flex items-center space-x-1">
                                    <i data-lucide="check-circle" class="w-3 h-3 text-[var(--eh-primary)]"></i>
                                    <span>Selected</span>
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Dynamic Requirements Checklist -->
            <div class="p-3 sm:p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-[var(--eh-text-muted)] space-y-2">
                <p class="font-extrabold text-[var(--eh-ink)] text-xs sm:text-sm flex items-center space-x-1.5">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span x-text="projectType === 'laravel' ? 'Laravel Deployment Requirements' : (projectType === 'nodejs' ? 'Node.js Deployment Requirements' : (projectType === 'python' ? 'Python Deployment Requirements' : (projectType === 'php' ? 'PHP Deployment Requirements' : (projectType === 'static' ? 'Static Deployment Requirements' : 'AI Multi-Runtime Requirements'))))"></span>
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 sm:gap-2 mt-1.5 font-medium text-[11px] sm:text-xs">
                    <!-- Entrypoint Check -->
                    <div class="flex items-center space-x-1.5">
                        <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                        <span x-show="projectType === 'laravel'">Requires <code class="text-[var(--eh-primary)] font-bold">artisan</code>, <code class="text-[var(--eh-primary)] font-bold">composer.json</code>, or <code class="text-[var(--eh-primary)] font-bold">public/index.php</code></span>
                        <span x-show="projectType === 'nodejs'">Requires <code class="text-[var(--eh-primary)] font-bold">package.json</code> or <code class="text-[var(--eh-primary)] font-bold">server.js / index.js</code></span>
                        <span x-show="projectType === 'python'">Requires <code class="text-[var(--eh-primary)] font-bold">requirements.txt</code> or <code class="text-[var(--eh-primary)] font-bold">app.py / main.py</code></span>
                        <span x-show="projectType === 'php'">Requires <code class="text-[var(--eh-primary)] font-bold">index.php</code> or <code class="text-[var(--eh-primary)] font-bold">index.html</code></span>
                        <span x-show="projectType === 'static'">Requires <code class="text-[var(--eh-primary)] font-bold">index.html</code></span>
                        <span x-show="projectType === 'auto'">AI automatically inspects &amp; identifies entry point (<code class="text-[var(--eh-primary)] font-bold">artisan</code>, <code class="text-[var(--eh-primary)] font-bold">package.json</code>, <code class="text-[var(--eh-primary)] font-bold">app.py</code>, etc.)</span>
                    </div>

                    <!-- Allowed Files -->
                    <div class="flex items-center space-x-1.5">
                        <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                        <span x-show="projectType === 'static'">HTML, CSS, JS, images &amp; web assets</span>
                        <span x-show="projectType !== 'static'">.php, .js, .py, .json, .env, SQLite &amp; assets</span>
                    </div>

                    <!-- Prohibited Files -->
                    <div class="flex items-center space-x-1.5">
                        <i data-lucide="x" class="w-3.5 h-3.5 text-rose-600 shrink-0"></i>
                        <span>No unsafe OS binaries (.exe, .bat, .dll)</span>
                    </div>

                    <!-- Process Supervision -->
                    <div class="flex items-center space-x-1.5">
                        <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                        <span x-show="projectType === 'static'">Native high-speed static delivery</span>
                        <span x-show="projectType !== 'static'">Isolated ProcessSupervisor + Ingress Proxy</span>
                    </div>
                </div>
            </div>

            <!-- 1-Click AI Auto-Deploy Toggle -->
            <div class="p-3 sm:p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200/80 flex items-start space-x-2.5">
                <input type="checkbox" name="auto_deploy" id="auto_deploy" value="1" x-model="autoDeploy"
                       class="mt-1 w-3.5 h-3.5 text-[var(--eh-primary)] rounded border-slate-300 focus:ring-indigo-500">
                <label for="auto_deploy" class="text-xs font-bold text-[var(--eh-ink)] cursor-pointer">
                    <span class="flex items-center space-x-1.5 text-indigo-700 font-extrabold text-xs sm:text-sm mb-0.5">
                        <i data-lucide="zap" class="w-3.5 h-3.5 text-indigo-600"></i>
                        <span>1-Click AI Auto Deploy (Instant Live Access)</span>
                    </span>
                    <span class="text-slate-600 font-medium text-[11px] sm:text-xs">EcoHost AI inspects your code, boots the runtime server on active cloud nodes, generates your live URL and serves your application immediately upon upload.</span>
                </label>
            </div>

            <!-- Submit Button -->
            <button type="submit" id="upload-btn"
                    :disabled="isUploading"
                    class="w-full py-2.5 sm:py-3 px-4 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] disabled:opacity-75 text-white font-extrabold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/25 eh-glow-button transition-all duration-200 flex items-center justify-center space-x-2">
                <template x-if="!isUploading">
                    <span class="flex items-center space-x-2">
                        <i data-lucide="rocket" class="w-4 h-4"></i>
                        <span x-text="autoDeploy ? (sourceType === 'template' ? 'Scaffold, Configure &amp; Deploy Live in 1-Click' : (sourceType === 'github' ? 'Fetch, Analyze &amp; Deploy Live in 1-Click' : 'Upload, Analyze &amp; Deploy Live in 1-Click')) : (sourceType === 'template' ? 'Scaffold &amp; Save Project' : (sourceType === 'github' ? 'Fetch &amp; Import from GitHub' : 'Validate &amp; Save Project'))"></span>
                    </span>
                </template>
                <template x-if="isUploading">
                    <span class="flex items-center space-x-2">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="sourceType === 'template' ? 'Scaffolding &amp; Processing...' : (sourceType === 'github' ? 'Fetching &amp; Analyzing...' : 'Uploading &amp; Processing File...')"></span>
                    </span>
                </template>
            </button>
            <div x-show="isUploading" x-transition class="text-center pt-1">
                <p class="text-[11px] text-slate-500 font-medium animate-pulse flex items-center justify-center space-x-1.5">
                    <i data-lucide="info" class="w-3.5 h-3.5 text-[var(--eh-primary)]"></i>
                    <span>Processing archive — you will be redirected to My Websites immediately while deployment runs in the background!</span>
                </p>
            </div>
        </form>
    </div>
</div>
@endsection
