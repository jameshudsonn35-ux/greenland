<?php

namespace App\Livewire\Websites;

use App\Models\User;
use App\Models\WebsiteProject;
use App\Models\WebsiteProjectFile;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Websites\WebsiteQuotationPaymentService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Website project'])]
class ProjectShow extends Component
{
    public string $reference;

    public function mount(string $reference): void
    {
        $this->reference = $reference;
    }

    public function payForQuotation(WebsiteQuotationPaymentService $payments): mixed
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        try {
            $project = $payments->pay($user, $this->reference);
        } catch (CheckoutException $exception) {
            $this->addError('quotation', $exception->getMessage());

            return null;
        }

        return redirect()->route('websites.project', ['reference' => $project->reference]);
    }

    public function render(): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $project = WebsiteProject::query()
            ->where('reference', $this->reference)
            ->where('user_id', $user->getKey())
            ->with(['orderItem.order.hold', 'acceptedQuotation', 'quotations'])
            ->firstOrFail();
        $deliverables = WebsiteProjectFile::query()
            ->where('website_project_id', $project->getKey())
            ->where('kind', 'deliverable')
            ->where('visibility', 'customer')
            ->with('deliverable')
            ->latest('id')
            ->get();

        return view('livewire.websites.project-show', [
            'project' => $project,
            'deliverables' => $deliverables,
        ]);
    }
}
