<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            // Off: Laravel would register /storage/{path} for this private disk, and
            // that URI belongs to the public media route (routes/web.php).
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            // Switchable disk: local (default) for filesystem storage,
            // s3 for object storage. Both drivers read 'root': local as the
            // directory, s3 as the key prefix. Object keys must not carry the
            // container's filesystem path, so s3 stores at the bucket root.
            'driver' => env('PUBLIC_DISK_DRIVER', 'local'),
            'root' => env('PUBLIC_DISK_DRIVER', 'local') === 's3' ? '' : storage_path('app/public'),
            'visibility' => 'public',
            // s3 driver keys (reuse the same AWS_* env as the dedicated 's3' disk).
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('PUBLIC_S3_BUCKET', env('AWS_BUCKET')),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            // Public base URL: local -> /storage ; s3 -> public bucket base URL.
            // Coalesce empty strings (phpdotenv returns '' for a present-but-blank
            // key, bypassing env() defaults) so a blank value still falls back.
            'url' => env('FILESYSTEM_PUBLIC_URL') ?: env('FILESYSTEM_URL') ?: '/storage',
            // Flysystem sends an ACL with every write, public-read for public files. Buckets
            // with ACLs disabled or public access blocked (the AWS default) reject that,
            // so send the one canned ACL they accept. Public reads come from the app or a
            // bucket policy, not from object ACLs.
            'options' => env('PUBLIC_DISK_DRIVER', 'local') === 's3' ? ['ACL' => 'bucket-owner-full-control'] : [],
            // Copies would otherwise read the source's ACL first (GetObjectAcl) to repeat it.
            'retain_visibility' => false,
            'throw' => false,
            // Without this a rejected upload leaves no trace in the log.
            'report' => true,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
