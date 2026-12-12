<?php

namespace App\Services\Websites;

use App\Enums\OrderStatus;
use App\Enums\WebsiteProjectEventActorType;
use App\Enums\WebsiteProjectFileKind;
use App\Enums\WebsiteProjectFileVisibility;
use App\Enums\WebsiteProjectKind;
use App\Enums\WebsiteProjectStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderStateTransition;
use App\Models\WebsiteProject;
use App\Models\WebsiteProjectDeliverable;
use App\Models\WebsiteProjectEvent;
use App\Models\WebsiteProjectFile;
use App\Services\Marketplace\Checkout\OrderStateMap;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class WebsiteDeliverableService
{
    /**
     * @param  array{title: string, description: ?string, file: string}  $data
     */
    public function deliver(Admin $admin, WebsiteProject $project, array $data): WebsiteProjectDeliverable
    {
        abort_unless(
            $admin->can('website-projects.deliver') && $admin->can('website-project-deliverables.upload'),
            403,
        );

        return DB::transaction(function () use ($admin, $project, $data): WebsiteProjectDeliverable {
            $project = WebsiteProject::query()->lockForUpdate()->findOrFail($project->getKey());
            abort_unless($project->kind === WebsiteProjectKind::Custom, 404);

            if (! in_array($project->status, [
                WebsiteProjectStatus::Paid,
                WebsiteProjectStatus::InDevelopment,
                WebsiteProjectStatus::InternalTesting,
                WebsiteProjectStatus::CustomerReview,
                WebsiteProjectStatus::RevisionRequested,
            ], true)) {
                throw ValidationException::withMessages([
                    'delivery' => __('Only a paid custom website project can receive a delivery.'),
                ]);
            }

            $orderItem = $project->orderItem()->lockForUpdate()->first();
            if ($orderItem === null) {
                throw ValidationException::withMessages([
                    'delivery' => __('The paid website order could not be found. Contact support before uploading a delivery.'),
                ]);
            }

            $order = Order::query()->lockForUpdate()->findOrFail($orderItem->order_id);
            if (($order->metadata['source'] ?? null) !== 'website_custom_quotation'
                || ! in_array($order->status, [
                    OrderStatus::Paid,
                    OrderStatus::InProgress,
                    OrderStatus::Delivered,
                    OrderStatus::AwaitingBuyerConfirmation,
                    OrderStatus::Completed,
                ], true)) {
                throw ValidationException::withMessages([
                    'delivery' => __('This order is not eligible for a website delivery.'),
                ]);
            }

            $path = (string) $data['file'];
            $expectedPrefix = 'website-projects/'.$project->reference.'/deliverables/';
            $disk = Storage::disk('local');

            if (! str_starts_with($path, $expectedPrefix) || str_contains($path, '..') || ! $disk->exists($path)) {
                throw ValidationException::withMessages([
                    'file' => __('The uploaded package could not be verified. Please upload it again.'),
                ]);
            }

            $mimeType = (string) $disk->mimeType($path);
            if (! in_array($mimeType, ['application/zip', 'application/x-zip-compressed', 'application/pdf'], true)) {
                throw ValidationException::withMessages([
                    'file' => __('Upload a ZIP package or PDF delivery document.'),
                ]);
            }

            $checksum = hash_file('sha256', $disk->path($path));
            if (! is_string($checksum)) {
                throw ValidationException::withMessages([
                    'file' => __('The uploaded package checksum could not be verified. Please upload it again.'),
                ]);
            }

            $now = now();
            $deliverable = WebsiteProjectDeliverable::query()->create([
                'website_project_id' => $project->getKey(),
                'created_by_admin_id' => $admin->getKey(),
                'title' => $data['title'],
                'description' => $data['description'] ?: null,
                'version' => ((int) WebsiteProjectDeliverable::query()
                    ->where('website_project_id', $project->getKey())
                    ->max('version')) + 1,
                'delivered_at' => $now,
            ]);

            WebsiteProjectFile::query()->create([
                'website_project_id' => $project->getKey(),
                'website_project_deliverable_id' => $deliverable->getKey(),
                'uploaded_by_admin_id' => $admin->getKey(),
                'kind' => WebsiteProjectFileKind::Deliverable,
                'visibility' => WebsiteProjectFileVisibility::Customer,
                'title' => $data['title'],
                'disk' => 'local',
                'path' => $path,
                'original_name' => basename($path),
                'mime_type' => $mimeType,
                'size_bytes' => (int) $disk->size($path),
                'checksum' => $checksum,
            ]);

            $previousOrderStatus = $order->status;
            $orderItem->forceFill(['status' => OrderStateMap::ITEM_DELIVERED])->save();
            if (in_array($previousOrderStatus, [OrderStatus::Paid, OrderStatus::InProgress], true)) {
                $order->forceFill([
                    'status' => OrderStatus::Delivered,
                    'fulfillment_state' => OrderStateMap::FULFILLMENT_COMPLETED,
                    'delivered_at' => $now,
                    'row_version' => $order->row_version + 1,
                ])->save();

                OrderStateTransition::query()->create([
                    'order_id' => $order->getKey(),
                    'from_state' => $previousOrderStatus->value,
                    'to_state' => OrderStatus::Delivered->value,
                    'actor_type' => 'admin',
                    'actor_id' => $admin->getKey(),
                    'reason_code' => 'website_project_delivered',
                    'metadata' => [
                        'website_project_reference' => $project->reference,
                        'deliverable_version' => $deliverable->version,
                    ],
                    'created_at' => $now,
                ]);
            }

            $project->forceFill([
                'status' => WebsiteProjectStatus::CustomerReview,
                'last_activity_at' => $now,
            ])->save();

            WebsiteProjectEvent::query()->create([
                'website_project_id' => $project->getKey(),
                'actor_admin_id' => $admin->getKey(),
                'actor_type' => WebsiteProjectEventActorType::Admin,
                'type' => 'custom_website_delivered',
                'message' => __('A website package is ready to download.'),
                'is_customer_visible' => true,
                'metadata' => ['deliverable_version' => $deliverable->version],
                'created_at' => $now,
            ]);

            return $deliverable;
        });
    }
}
