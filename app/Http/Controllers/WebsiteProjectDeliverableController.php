<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WebsiteProject;
use App\Models\WebsiteProjectFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebsiteProjectDeliverableController extends Controller
{
    public function __invoke(Request $request, string $reference, int $file): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $project = WebsiteProject::query()
            ->where('reference', $reference)
            ->where('user_id', $user->getKey())
            ->firstOrFail();
        $deliverable = WebsiteProjectFile::query()
            ->where('website_project_id', $project->getKey())
            ->whereKey($file)
            ->where('kind', 'deliverable')
            ->where('visibility', 'customer')
            ->firstOrFail();
        $disk = Storage::disk($deliverable->disk);

        abort_unless($disk->exists($deliverable->path), 404);

        return $disk->download($deliverable->path, $deliverable->original_name, [
            'Content-Type' => $deliverable->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
