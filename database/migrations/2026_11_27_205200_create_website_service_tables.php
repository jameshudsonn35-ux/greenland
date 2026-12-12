<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_service_packages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('created_by_admin_id')->constrained('admins')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('slug', 190)->unique();
            $table->string('short_description', 240);
            $table->text('description');
            $table->string('website_type', 40)->default('business');
            $table->displayMedia();
            $table->json('gallery')->nullable();
            $table->string('demo_url', 500)->nullable();
            $table->string('video_url', 500)->nullable();
            $table->unsignedBigInteger('price_minor');
            $table->string('currency_code', 10)->default('USD');
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('delivery_days')->default(7);
            $table->json('technology_stack')->nullable();
            $table->json('features')->nullable();
            $table->json('pages')->nullable();
            $table->json('deliverables')->nullable();
            $table->json('requirements')->nullable();
            $table->boolean('responsive')->default(true);
            $table->boolean('admin_dashboard')->default(false);
            $table->string('database_type', 40)->nullable();
            $table->boolean('source_code_included')->default(true);
            $table->boolean('documentation_included')->default(false);
            $table->boolean('installation_included')->default(false);
            $table->boolean('hosting_included')->default(false);
            $table->boolean('domain_included')->default(false);
            $table->unsignedSmallInteger('support_days')->default(0);
            $table->unsignedSmallInteger('revision_limit')->default(2);
            $table->string('license_type', 20)->default('multi_use');
            $table->text('license_notes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('purchases_count')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'category_id']);
            $table->index(['status', 'is_featured', 'sort_order']);
        });

        Schema::create('admin_service_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('created_by_admin_id')->constrained('admins')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('website_type', 40)->nullable();
            $table->text('brief')->nullable();
            $table->json('technology_stack')->nullable();
            $table->json('requirements_checklist')->nullable();
            $table->json('deliverables_checklist')->nullable();
            $table->json('qa_checklist')->nullable();
            $table->json('acceptance_criteria')->nullable();
            $table->unsignedSmallInteger('default_delivery_days')->default(7);
            $table->unsignedSmallInteger('default_revision_limit')->default(2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'category_id']);
        });

        Schema::create('website_projects', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 24)->unique();
            $table->string('kind', 20);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('website_service_package_id')->nullable()->constrained('website_service_packages')->restrictOnDelete();
            $table->foreignId('order_item_id')->nullable()->unique()->constrained('order_items')->restrictOnDelete();
            $table->foreignId('admin_service_template_id')->nullable()->constrained('admin_service_templates')->nullOnDelete();
            $table->foreignId('assigned_admin_id')->nullable()->constrained('admins')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('business_name', 120)->nullable();
            $table->string('website_type', 40)->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('expected_pages')->nullable();
            $table->json('reference_urls')->nullable();
            $table->string('preferred_colors', 120)->nullable();
            $table->unsignedBigInteger('budget_min_minor')->nullable();
            $table->unsignedBigInteger('budget_max_minor')->nullable();
            $table->string('currency_code', 10)->default('USD');
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->date('preferred_delivery_date')->nullable();
            $table->text('customer_notes')->nullable();
            $table->json('package_snapshot')->nullable();
            $table->json('admin_template_snapshot')->nullable();
            $table->string('status', 32)->default('submitted');
            $table->unsignedBigInteger('accepted_quotation_id')->nullable();
            $table->unsignedSmallInteger('revisions_used')->default(0);
            $table->unsignedSmallInteger('revision_limit')->default(2);
            $table->string('staging_url', 500)->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expected_delivery_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->string('idempotency_key', 64)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['user_id', 'status']);
            $table->index(['assigned_admin_id', 'status']);
            $table->index(['status', 'last_activity_at']);
            $table->index('kind');
        });

        Schema::create('website_quotations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 24)->unique();
            $table->foreignId('website_project_id')->constrained('website_projects')->restrictOnDelete();
            $table->foreignId('created_by_admin_id')->constrained('admins')->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('status', 24)->default('draft');
            $table->text('scope');
            $table->json('deliverables')->nullable();
            $table->json('feature_breakdown')->nullable();
            $table->unsignedBigInteger('development_minor');
            $table->unsignedBigInteger('additional_minor')->default(0);
            $table->unsignedBigInteger('discount_minor')->default(0);
            $table->unsignedBigInteger('total_minor');
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('delivery_days');
            $table->unsignedSmallInteger('revision_limit')->default(2);
            $table->text('support_terms')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('customer_note')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->unique(['website_project_id', 'version']);
            $table->index(['website_project_id', 'status']);
        });

        Schema::table('website_projects', function (Blueprint $table) {
            $table->foreign('accepted_quotation_id')
                ->references('id')
                ->on('website_quotations')
                ->restrictOnDelete();
        });

        Schema::create('website_project_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_project_id')->constrained('website_projects')->restrictOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->restrictOnDelete();
            $table->string('requirement_type', 40)->default('feature');
            $table->string('requirement_key', 80)->nullable();
            $table->string('title', 160);
            $table->text('details')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_in_scope')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['website_project_id', 'requirement_key']);
            $table->index(['website_project_id', 'is_in_scope', 'sort_order']);
        });

        Schema::create('website_project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_project_id')->constrained('website_projects')->restrictOnDelete();
            $table->foreignId('created_by_admin_id')->constrained('admins')->restrictOnDelete();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('status', 24)->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['website_project_id', 'sort_order']);
            $table->index(['website_project_id', 'status']);
        });

        Schema::create('website_project_deliverables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_project_id')->constrained('website_projects')->restrictOnDelete();
            $table->foreignId('website_project_milestone_id')->nullable()->constrained('website_project_milestones')->nullOnDelete();
            $table->foreignId('created_by_admin_id')->constrained('admins')->restrictOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('version')->default(1);
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['website_project_id', 'created_at']);
            $table->index('website_project_milestone_id');
        });

        Schema::create('website_project_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_project_id')->constrained('website_projects')->restrictOnDelete();
            $table->foreignId('website_project_milestone_id')->nullable()->constrained('website_project_milestones')->nullOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('handled_by_admin_id')->nullable()->constrained('admins')->restrictOnDelete();
            $table->unsignedSmallInteger('revision_number');
            $table->text('request');
            $table->text('admin_response')->nullable();
            $table->string('status', 24)->default('requested');
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->unique(['website_project_id', 'revision_number']);
            $table->index(['website_project_id', 'status']);
        });

        Schema::create('website_project_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_project_id')->constrained('website_projects')->restrictOnDelete();
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('sender_admin_id')->nullable()->constrained('admins')->restrictOnDelete();
            $table->string('sender_type', 16);
            $table->text('body');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();

            $table->index(['website_project_id', 'is_internal', 'id']);
        });

        Schema::create('website_project_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_project_id')->constrained('website_projects')->restrictOnDelete();
            $table->foreignId('website_project_message_id')->nullable()->constrained('website_project_messages')->nullOnDelete();
            $table->foreignId('website_project_deliverable_id')->nullable()->constrained('website_project_deliverables')->nullOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('uploaded_by_admin_id')->nullable()->constrained('admins')->restrictOnDelete();
            $table->string('kind', 24)->default('reference');
            $table->string('visibility', 24)->default('customer');
            $table->string('title', 160)->nullable();
            $table->string('disk', 32)->default('private');
            $table->string('path', 1024);
            $table->string('original_name', 190);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->char('checksum', 64);
            $table->timestamps();

            $table->index(['website_project_id', 'kind']);
        });

        Schema::create('website_project_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_project_id')->constrained('website_projects')->restrictOnDelete();
            $table->foreignId('managed_by_admin_id')->nullable()->constrained('admins')->restrictOnDelete();
            $table->string('domain', 253);
            $table->string('status', 24)->default('requested');
            $table->string('registrar', 100)->nullable();
            $table->json('name_servers')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('ssl_expires_at')->nullable();
            $table->timestamps();

            $table->unique(['website_project_id', 'domain']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('website_project_deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_project_id')->constrained('website_projects')->restrictOnDelete();
            $table->foreignId('deployed_by_admin_id')->nullable()->constrained('admins')->restrictOnDelete();
            $table->string('environment', 16)->default('production');
            $table->string('status', 24)->default('pending');
            $table->string('url', 500)->nullable();
            $table->string('hosting_provider', 100)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->string('provider_reference', 160)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('deployed_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->unique(['website_project_id', 'environment', 'version']);
            $table->index(['website_project_id', 'status']);
        });

        Schema::create('website_project_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_project_id')->constrained('website_projects')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_admin_id')->nullable()->constrained('admins')->restrictOnDelete();
            $table->string('actor_type', 16)->default('system');
            $table->string('type', 40);
            $table->string('message', 500);
            $table->boolean('is_customer_visible')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['website_project_id', 'id']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE website_quotations ADD CONSTRAINT chk_website_quote_total CHECK (total_minor > 0 AND discount_minor < development_minor + additional_minor AND total_minor = development_minor + additional_minor - discount_minor)'
            );
        }
    }

    public function down(): void
    {
        Schema::table('website_projects', function (Blueprint $table) {
            $table->dropForeign(['accepted_quotation_id']);
        });

        foreach ([
            'website_project_events',
            'website_project_deployments',
            'website_project_domains',
            'website_project_files',
            'website_project_messages',
            'website_project_revisions',
            'website_project_deliverables',
            'website_project_milestones',
            'website_project_requirements',
            'website_quotations',
            'website_projects',
            'admin_service_templates',
            'website_service_packages',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
