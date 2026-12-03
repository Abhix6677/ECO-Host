<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWebsiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Route already protected by `auth` middleware
    }

    public function rules(): array
    {
        return [
            'name'         => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9\s\-\_\.]+$/'],
            'subdomain'    => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9\-]+$/i', 'unique:websites,slug'],
            'project_type'   => ['nullable', 'string', 'in:auto,static,php,laravel,nodejs,python'],
            'docroot'        => ['nullable', 'string', 'max:100'],
            'entry_point'    => ['nullable', 'string', 'max:120'],
            'start_command'  => ['nullable', 'string', 'max:255'],
            'php_version'    => ['nullable', 'string', 'in:8.1,8.2,8.3,8.4'],
            'node_version'   => ['nullable', 'string', 'max:10'],
            'python_version' => ['nullable', 'string', 'max:10'],
            'auto_deploy'    => ['nullable', 'boolean'],
            'env_vars'       => ['nullable'],
            'source_type'  => ['nullable', 'string', 'in:zip,github,template'],
            'template_id'  => ['nullable', 'string', 'in:static-tailwind,nodejs-express,python-fastapi,php-micro'],
            'zip_file'    => [
                'required_without_all:github_url,template_id',
                'nullable',
                'file',
                'mimes:zip',        // Must be a zip file
                'max:524288',       // Max 512 MB (in kilobytes)
            ],
            'github_url'  => [
                'required_without_all:zip_file,template_id',
                'nullable',
                'url',
                'regex:/^https:\/\/github\.com\/[^\/]+\/[^\/]+/i',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'             => 'Please give your website project a name.',
            'name.regex'                => 'Website name may only contain letters, numbers, spaces, hyphens, underscores, and dots.',
            'name.max'                  => 'Website name cannot exceed 100 characters.',
            'subdomain.regex'           => 'Custom subdomain may only contain letters, numbers, and hyphens (e.g., aarush).',
            'subdomain.unique'          => 'The subdomain ":input.ecohost.local" is already taken. Please choose a different subdomain.',
            'zip_file.required_without_all' => 'Please select a website.zip file, enter a GitHub repository URL, or select a template preset.',
            'zip_file.mimes'                => 'Only .zip archives are accepted. Please package your site files into a ZIP first.',
            'zip_file.max'                  => 'ZIP file size must not exceed 512 MB.',
            'github_url.required_without_all' => 'Please select a website.zip file, enter a GitHub repository URL, or select a template preset.',
            'github_url.regex'              => 'GitHub URL format should be: https://github.com/username/repository',
            'template_id.in'                => 'Please select a valid app template preset from the EcoHost Marketplace catalog.',
        ];
    }
}
