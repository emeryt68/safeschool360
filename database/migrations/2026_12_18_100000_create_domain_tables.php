<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Model danych SafeSchool360 (rozdz. 11 specyfikacji).
 * Czas w bazie: UTC. Obiekty publiczne identyfikowane ULID.
 */
return new class extends Migration
{
    public function up(): void
    {
        // --- Konta: zaproszenia (F-03) ---
        Schema::create('invitations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });

        // --- Budynek i mapy (F-06..F-08) ---
        Schema::create('buildings', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('address')->nullable();
            $t->timestamps();
        });

        Schema::create('floors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('building_id')->constrained();
            $t->string('name');
            $t->smallInteger('level');
            $t->timestamps();
            $t->unique(['building_id', 'level']);
        });

        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('floor_id')->constrained();
            $t->string('code', 32);
            $t->string('name');
            $t->string('search_name')->index(); // nazwa bez polskich znaków (F-06)
            $t->string('type', 32); // classroom|lab|office|sanitary|corridor|stairs|technical|sport|other
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['floor_id', 'code']);
        });

        Schema::create('map_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('floor_id')->constrained();
            $t->unsignedInteger('version');
            $t->string('path');
            $t->string('checksum', 64);
            $t->string('state', 16)->default('draft'); // draft|published|archived|rejected
            $t->foreignId('uploaded_by')->nullable()->constrained('users');
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->timestamp('approved_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['floor_id', 'version']);
            $t->index(['floor_id', 'state']);
        });

        Schema::create('map_objects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('map_version_id')->constrained()->cascadeOnDelete();
            $t->foreignId('location_id')->constrained();
            $t->string('svg_id', 64);
            $t->unique(['map_version_id', 'svg_id']);
        });

        // --- Kategorie i kierowanie (F-09, F-20) ---
        Schema::create('routing_groups', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 32)->unique();
            $t->string('name');
            $t->boolean('confidential')->default(false);
            $t->boolean('photos_allowed')->default(false);
            $t->boolean('active')->default(true);
            $t->foreignId('routing_group_id')->nullable()->constrained();
            $t->unsignedSmallInteger('retention_days')->nullable(); // F-24, ustala szkoła z IOD
            $t->timestamps();
        });

        Schema::create('routing_group_user', function (Blueprint $t) {
            $t->foreignId('routing_group_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['routing_group_id', 'user_id']);
        });

        // Zakres nadany: koordynacja kategorii (dyrekcja / koordynator) – F-01, F-21
        Schema::create('category_grants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('granted_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->unique(['category_id', 'user_id']);
        });

        // --- Zgłoszenia (F-09..F-12) ---
        Schema::create('incidents', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('number', 20)->unique();
            $t->foreignId('author_id')->constrained('users');
            $t->foreignId('location_id')->constrained();
            $t->foreignId('category_id')->constrained();
            $t->boolean('confidential');
            $t->unsignedTinyInteger('priority')->default(2);
            $t->string('status', 16)->default('new');
            $t->text('description');
            $t->foreignId('assignee_id')->nullable()->constrained('users');
            $t->unsignedInteger('version')->default(1);
            $t->string('idempotency_key', 64);
            $t->string('payload_hash', 64);
            $t->json('location_snapshot'); // historia lokalizacji (rozdz. 11)
            $t->timestamp('closed_at')->nullable();
            $t->boolean('legal_hold')->default(false);
            $t->timestamps();

            $t->unique(['author_id', 'idempotency_key']);
            $t->index(['author_id', 'created_at']);
            $t->index(['assignee_id', 'status']);
            $t->index(['category_id', 'status']);
            $t->index(['location_id', 'status']);
        });

        Schema::create('incident_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->string('type', 24); // created|status|priority|assignment|comment
            $t->string('old_value')->nullable();
            $t->string('new_value')->nullable();
            $t->text('reason')->nullable();
            $t->timestamp('created_at');
            $t->index(['incident_id', 'created_at']);
        });

        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $t->foreignId('author_id')->constrained('users');
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $t->foreignId('uploaded_by')->constrained('users');
            $t->string('storage_key');
            $t->string('mime', 64);
            $t->unsignedInteger('size');
            $t->string('scan_status', 16)->default('pending'); // pending|clean|infected|failed
            $t->string('checksum', 64);
            $t->timestamps();
        });

        // --- Powiadomienia (F-13..F-15) ---
        Schema::create('inbox_notifications', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->ulid('event_id');
            $t->string('type', 32);
            $t->foreignId('incident_id')->nullable()->constrained()->cascadeOnDelete();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'event_id']); // deduplikacja F-15
            $t->index(['user_id', 'read_at']);
        });

        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('endpoint', 500);
            $t->string('endpoint_hash', 64)->unique();
            $t->string('p256dh');
            $t->string('auth');
            $t->string('device_label')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });

        Schema::create('outbox', function (Blueprint $t) {
            $t->id();
            $t->ulid('event_id')->unique();
            $t->string('type', 48);
            $t->json('payload'); // minimalny: identyfikatory, bez treści
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('available_at')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->timestamp('failed_at')->nullable();
            $t->string('last_error')->nullable();
            $t->timestamps();
            $t->index(['processed_at', 'available_at']);
        });

        // --- Procedury (F-16..F-18) ---
        Schema::create('procedures', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('title');
            $t->string('category', 48);
            $t->string('visibility', 16)->default('all'); // all|management
            $t->timestamps();
        });

        Schema::create('procedure_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('procedure_id')->constrained();
            $t->unsignedInteger('version');
            $t->longText('content'); // HTML po sanitacji
            $t->string('source'); // źródło dokumentu
            $t->string('pdf_path')->nullable();
            $t->string('state', 16)->default('draft'); // draft|published|superseded|withdrawn
            $t->date('effective_from')->nullable();
            $t->date('review_at')->nullable();
            $t->boolean('offline_allowed')->default(false);
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->timestamp('published_at')->nullable();
            $t->timestamp('withdrawn_at')->nullable();
            $t->text('withdraw_reason')->nullable();
            $t->timestamps();
            $t->unique(['procedure_id', 'version']);
        });

        // --- Audyt (F-22) ---
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->string('action', 64)->index();
            $t->string('object_type', 48)->nullable();
            $t->string('object_id', 64)->nullable()->index();
            $t->string('result', 16)->default('ok');
            $t->json('meta')->nullable(); // bez treści, haseł, tokenów
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'procedure_versions', 'procedures', 'outbox', 'push_subscriptions',
            'inbox_notifications', 'attachments', 'comments', 'incident_events', 'incidents',
            'category_grants', 'routing_group_user', 'categories', 'routing_groups', 'map_objects',
            'map_versions', 'locations', 'floors', 'buildings', 'invitations'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
